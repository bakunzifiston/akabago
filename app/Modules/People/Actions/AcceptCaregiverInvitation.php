<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\People\Models\CaregiverInvitation;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Modules\People\Models\NoticeAcknowledgement;
use App\Modules\People\Services\ConsentService;
use App\Support\Audit\AuditLogger;
use App\Support\Notifications\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The invited adult accepts. They get LIMITED access: they can see the profile and practice history, and use
 * learner mode. They cannot consent, withdraw, delete, correct, export or invite anyone, because those are
 * decisions of the child's guardian. The link alone is not enough: the signed-in account's address must be the
 * address the invitation was sent to, so a forwarded link cannot be used by someone else.
 */
final class AcceptCaregiverInvitation
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly Notifier $notifier,
        private readonly ConsentService $consent,
        private readonly Request $request,
    ) {}

    public static function find(string $token): ?CaregiverInvitation
    {
        if (strlen($token) < 32 || strlen($token) > 128) {
            return null;
        }

        $invitation = CaregiverInvitation::query()->where('token_hash', CaregiverInvitation::hashToken($token))->first();

        return $invitation !== null && $invitation->isOpen() ? $invitation : null;
    }

    public function handle(User $user, string $token, bool $acknowledgedNotice = false): Learner
    {
        $found = self::find($token) ?? throw ValidationException::withMessages(['invitation' => __('people.caregivers.invalid')]);

        // The adult must be TOLD how the child's information is processed before access starts: an account is not enough.
        $notice = $this->consent->requireNotice(app()->getLocale());
        if (! $acknowledgedNotice) {
            throw ValidationException::withMessages(['acknowledge' => __('people.caregivers.acknowledge_required')]);
        }

        if (! $user->isActive() || ! hash_equals($found->email_hash, CaregiverInvitation::hashEmail($user->email))) {
            throw ValidationException::withMessages(['invitation' => __('people.caregivers.wrong_account')]);
        }

        return DB::transaction(function () use ($user, $found, $notice): Learner {
            $invitation = CaregiverInvitation::query()->whereKey($found->id)->lockForUpdate()->firstOrFail();

            if (! $invitation->isOpen()) {
                throw ValidationException::withMessages(['invitation' => __('people.caregivers.invalid')]);
            }

            $learner = Learner::query()->findOrFail($invitation->learner_id);

            // No access is created while nobody with authority can answer for the child (primary guardian suspended or gone).
            $primaryActive = Guardianship::query()->where('learner_id', $learner->id)->where('is_primary', true)->where('status', Guardianship::STATUS_ACTIVE)
                ->whereIn('user_id', User::query()->where('status', User::STATUS_ACTIVE)->select('id'))->exists();
            if (! $primaryActive || $learner->status !== Learner::STATUS_ACTIVE) {
                throw ValidationException::withMessages(['invitation' => __('people.caregivers.unavailable_now')]);
            }
            $relationship = $invitation->relationship;
            $inviterId = $invitation->invited_by_user_id;

            $existing = Guardianship::query()->where('learner_id', $learner->id)->where('user_id', $user->id)->first();

            if ($existing === null || $existing->status !== Guardianship::STATUS_ACTIVE) {
                $attributes = [
                    'relationship' => $relationship, 'is_primary' => false, 'can_view_progress' => true, 'can_manage_profile' => false,
                    'can_consent' => false, 'can_manage_caregivers' => false, 'status' => Guardianship::STATUS_ACTIVE, 'revoked_at' => null,
                ];
                $existing === null
                    ? Guardianship::query()->create(['learner_id' => $learner->id, 'user_id' => $user->id] + $attributes)
                    : $existing->forceFill($attributes)->save();
            }

            NoticeAcknowledgement::query()->create([
                'user_id' => $user->id, 'learner_id' => $learner->id, 'policy_document_id' => $notice->id, 'context' => 'caregiver_access',
                'acknowledged_at' => now(), 'ip_hash' => $this->request->ip() === null ? null : hash_hmac('sha256', (string) $this->request->ip(), (string) config('app.key')),
            ]);

            $invitation->close(CaregiverInvitation::STATUS_ACCEPTED, $user->id);
            $this->audit->record('caregiver.accepted', $learner, actorUserId: $user->id, learnerId: $learner->id, changes: ['relationship' => $relationship->value]);

            $this->notifier->send(
                User::query()->whereIn('id', Guardianship::query()->where('learner_id', $learner->id)->where('status', Guardianship::STATUS_ACTIVE)->where('can_manage_caregivers', true)->select('user_id'))->orWhere('id', $inviterId)->get(),
                'guardian.caregiver_accepted',
                ['learner' => $learner->public_id, 'name' => $user->name],
            );

            return $learner;
        });
    }
}
