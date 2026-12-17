<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\People\Enums\Relationship;
use App\Modules\People\Models\ConsentRecord;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\LearnerEnrollment;
use App\Modules\People\Models\ProvisionalEnrollment;
use App\Modules\People\Services\ConsentService;
use App\Modules\People\Services\InvitationResolver;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Models\SchoolClass;
use App\Modules\Schools\Models\SchoolMembership;
use App\Support\Audit\AuditLogger;
use App\Support\Notifications\Notifier;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * THE moment a child profile comes into existence.
 *
 * It happens only here, only for a signed-in adult who has just seen the privacy notice and ticked every
 * required consent, and everything is written in ONE transaction: the learner, the guardianship, the
 * consent records, the class enrolment, and the closing of the provisional enrolment. If any step fails,
 * nothing about the child is stored. The child's details come from the guardian, not from the school.
 */
final class ActivateLearner
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CurrentSchool $current,
        private readonly ConsentService $consent,
        private readonly InvitationResolver $invitations,
        private readonly Request $request,
        private readonly Notifier $notifier,
    ) {}

    /**
     * @param  array<string, mixed>  $input  display_name, birth_year, birth_month, relationship, consent_learner_profile, consent_school_enrolment
     */
    public function handle(User $guardian, string $token, array $input): Learner
    {
        $invitation = $this->invitations->findOpen($token)
            ?? throw ValidationException::withMessages(['invitation' => __('people.invitation.invalid')]);

        $notice = $this->consent->requireNotice(app()->getLocale());
        $purposes = $this->consent->requiredPurposes();

        $year = (int) now()->year;
        $data = Validator::make($input, [
            'display_name' => ['required', 'string', 'min:1', 'max:100'],
            'birth_year' => ['nullable', 'integer', 'between:'.($year - 12).','.$year, 'required_with:birth_month'],
            'birth_month' => ['nullable', 'integer', 'between:1,12', 'required_with:birth_year'],
            'relationship' => ['required', Rule::enum(Relationship::class)],
            // Every required consent must be ticked individually. Nothing is pre-selected or implied.
            'consent_learner_profile' => ['accepted'],
            'consent_school_enrolment' => ['accepted'],
        ])->validate();

        return $this->current->runAs($invitation->school_id, function () use ($guardian, $invitation, $data, $notice, $purposes): Learner {
            $activated = DB::transaction(function () use ($guardian, $invitation, $data, $notice, $purposes): Learner {
                // Re-read under a lock so two simultaneous clicks cannot create two children.
                $locked = ProvisionalEnrollment::query()->whereKey($invitation->id)->lockForUpdate()->firstOrFail();
                if (! $locked->isOpen()) {
                    throw ValidationException::withMessages(['invitation' => __('people.invitation.invalid')]);
                }

                $learner = Learner::query()->create([
                    'display_name' => trim($data['display_name']),
                    'birth_year' => $data['birth_year'] ?? null,
                    'birth_month' => $data['birth_month'] ?? null,
                    'status' => Learner::STATUS_ACTIVE,
                    'created_by_user_id' => $guardian->id,
                    'activated_from_provisional_id' => $locked->id,
                ]);

                Guardianship::query()->create([
                    'learner_id' => $learner->id,
                    'user_id' => $guardian->id,
                    'relationship' => $data['relationship'],
                    'is_primary' => true,
                    'can_view_progress' => true,
                    'can_manage_profile' => true,
                    'can_consent' => true,
                    'can_manage_caregivers' => true,
                    'status' => Guardianship::STATUS_ACTIVE,
                ]);

                foreach ($purposes as $purpose) {
                    ConsentRecord::query()->create([
                        'learner_id' => $learner->id,
                        'user_id' => $guardian->id,
                        'consent_purpose_id' => $purpose->id,
                        'policy_document_id' => $notice->id,
                        'basis' => 'guardian_consent',
                        'status' => ConsentRecord::STATUS_GRANTED,
                        'granted_at' => now(),
                        'ip_hash' => $this->request->ip() === null ? null : hash_hmac('sha256', (string) $this->request->ip(), (string) config('app.key')),
                    ]);
                }

                LearnerEnrollment::query()->create([
                    'school_class_id' => $locked->school_class_id,
                    'learner_id' => $learner->id,
                    'status' => LearnerEnrollment::STATUS_ACTIVE,
                    'source' => 'provisional_activation',
                    'enrolled_on' => now(config('akabago.display_timezone'))->toDateString(),
                ]);

                $locked->forceFill([
                    'status' => ProvisionalEnrollment::STATUS_ACTIVATED,
                    'activated_learner_id' => $learner->id,
                    'activated_at' => now(),
                    'closed_at' => now(),
                ]);
                $this->purgeContact($locked);

                $this->audit->record('learner.activated', $learner, actorUserId: $guardian->id, schoolId: $locked->school_id, learnerId: $learner->id, changes: ['policy_document_id' => $notice->id, 'school_class_id' => $locked->school_class_id]);

                return $learner;
            });

            $this->notifyAdmins($invitation);

            return $activated;
        });
    }

    /** Tells the school's administrators that a class has a new learner: the class name only, never the child's. */
    private function notifyAdmins(ProvisionalEnrollment $invitation): void
    {
        $class = SchoolClass::query()->find($invitation->school_class_id);
        $admins = User::query()->whereIn('id', SchoolMembership::query()->inForce()
            ->where('school_id', $invitation->school_id)->where('type', MembershipType::SchoolAdmin->value)->select('user_id'))->get();

        $this->notifier->send($admins, 'school.guardian_enrolled', ['class' => (string) $class?->public_id, 'name' => (string) $class?->name]);
    }

    /** Once the invitation has done its job the guardian's contact is erased from it. */
    private function purgeContact(ProvisionalEnrollment $record): void
    {
        $record->forceFill([
            'guardian_email' => '[removed]',
            'guardian_email_hash' => hash('sha256', $record->public_id),   // unique per row, no link back to the person
        ])->save();
    }
}
