<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\People\Models\ProvisionalEnrollment;
use App\Modules\People\Notifications\GuardianEnrolmentInvitation;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolClass;
use App\Modules\Schools\Models\SchoolMembership;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * A teacher or school admin invites a guardian to enrol a child in a class.
 *
 * NO information about the child is accepted or stored here, by design (docs/phase0 D14). The only
 * inputs are the class and the guardian's email address.
 */
final class CreateProvisionalEnrollment
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // no 0/O, 1/I/L

    public function __construct(private readonly AuditLogger $audit, private readonly CurrentSchool $current) {}

    /** @return array{0: ProvisionalEnrollment, 1: string} the record and the one-time token (shown in the email only) */
    public function handle(User $actor, SchoolClass $class, string $guardianEmail): array
    {
        Gate::forUser($actor)->authorize('inviteGuardian', $class);

        $schoolId = $this->current->id() ?? throw ValidationException::withMessages(['school' => 'No active school.']);

        $data = Validator::make(['email' => $guardianEmail], ['email' => ['required', 'email:rfc', 'max:254']])->validate();
        $email = Str::lower(trim($data['email']));
        $emailHash = ProvisionalEnrollment::hashEmail($email);

        $duplicate = ProvisionalEnrollment::query()->open()
            ->where('school_class_id', $class->id)->where('guardian_email_hash', $emailHash)->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['email' => __('people.class.already_invited')]);
        }

        $days = min(30, max(1, (int) config('akabago.provisional_enrollment.expiry_days', 14)));
        $token = Str::random(48);

        $inviter = SchoolMembership::query()->inForce()->where('school_id', $schoolId)->where('user_id', $actor->id)
            ->whereIn('type', [MembershipType::SchoolAdmin->value, MembershipType::Teacher->value])->first();

        $provisional = DB::transaction(function () use ($actor, $class, $email, $emailHash, $token, $days, $inviter, $schoolId): ProvisionalEnrollment {
            $record = ProvisionalEnrollment::query()->create([
                'school_class_id' => $class->id,
                'reference_code' => $this->uniqueReferenceCode($schoolId),
                'guardian_email' => $email,
                'guardian_email_hash' => $emailHash,
                'token_hash' => ProvisionalEnrollment::hashToken($token),
                'status' => ProvisionalEnrollment::STATUS_INVITED,
                'invited_by_membership_id' => $inviter?->id,
                'expires_at' => now()->addDays($days),
            ]);

            $this->audit->record('provisional_enrollment.created', $record, actorUserId: $actor->id, schoolId: $schoolId, changes: ['school_class_id' => $class->id, 'reference_code' => $record->reference_code]);

            return $record;
        });

        $school = School::query()->findOrFail($schoolId);
        Notification::route('mail', $email)->notify(new GuardianEnrolmentInvitation(
            $school->name,
            $class->name,
            route('invitation.show', ['token' => $token]),
            $school->default_locale ?? app()->getLocale(),
            $days,
        ));

        return [$provisional, $token];
    }

    private function uniqueReferenceCode(int $schoolId): string
    {
        do {
            $code = collect(range(1, 8))->map(fn (): string => self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)])->implode('');
        } while (ProvisionalEnrollment::query()->where('reference_code', $code)->exists());

        return $code;
    }
}
