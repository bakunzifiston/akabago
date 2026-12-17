<?php

declare(strict_types=1);

namespace App\Modules\People\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\People\Enums\Relationship;
use App\Modules\People\Models\CaregiverInvitation;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Modules\People\Notifications\CaregiverInvitationMail;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A guardian allowed to manage caregivers invites ONE other adult to help with ONE child.
 *
 * Limits: at most {@see CaregiverInvitation::MAX_ADULTS_PER_CHILD} adults per child (counting open invitations),
 * ten invitations per child per day, and an address that already has access cannot be invited again. The
 * invitation expires after seven days and the address is erased when it is closed.
 */
final class InviteCaregiver
{
    private const PER_DAY = 10;

    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $inviter, Learner $learner, string $email, string $relationship): CaregiverInvitation
    {
        Gate::forUser($inviter)->authorize('manageCaregivers', $learner);

        $data = Validator::make(
            ['email' => Str::lower(trim($email)), 'relationship' => $relationship],
            ['email' => ['required', 'email:rfc', 'max:190'], 'relationship' => ['required', Rule::enum(Relationship::class)]],
        )->validate();

        if (Str::lower($inviter->email) === $data['email']) {
            throw ValidationException::withMessages(['email' => __('people.caregivers.own_email')]);
        }

        $hash = CaregiverInvitation::hashEmail($data['email']);
        $token = Str::random(64);

        $invitation = DB::transaction(function () use ($inviter, $learner, $data, $hash, $token): CaregiverInvitation {
            // Serialise concurrent invitations for this child so the limits cannot be raced past.
            Learner::query()->whereKey($learner->id)->lockForUpdate()->firstOrFail();

            $adults = Guardianship::query()->where('learner_id', $learner->id)->where('status', Guardianship::STATUS_ACTIVE)->count();
            $open = CaregiverInvitation::query()->where('learner_id', $learner->id)->where('status', CaregiverInvitation::STATUS_INVITED)->where('expires_at', '>', now())->count();

            if ($adults + $open >= CaregiverInvitation::MAX_ADULTS_PER_CHILD) {
                throw ValidationException::withMessages(['email' => __('people.caregivers.limit', ['count' => CaregiverInvitation::MAX_ADULTS_PER_CHILD])]);
            }

            if (CaregiverInvitation::query()->where('learner_id', $learner->id)->where('created_at', '>', now()->subDay())->count() >= self::PER_DAY) {
                throw ValidationException::withMessages(['email' => __('people.caregivers.too_many_today')]);
            }

            $already = User::query()->where('email', $data['email'])->whereIn('id',
                Guardianship::query()->where('learner_id', $learner->id)->where('status', Guardianship::STATUS_ACTIVE)->select('user_id'))->exists();
            if ($already) {
                throw ValidationException::withMessages(['email' => __('people.caregivers.already_has_access')]);
            }

            // A new invitation to the same address replaces the older open one.
            CaregiverInvitation::query()->where('learner_id', $learner->id)->where('email_hash', $hash)
                ->where('status', CaregiverInvitation::STATUS_INVITED)->get()->each->close(CaregiverInvitation::STATUS_CANCELLED);

            $invitation = CaregiverInvitation::query()->create([
                'learner_id' => $learner->id, 'invited_by_user_id' => $inviter->id, 'email' => $data['email'], 'email_hash' => $hash,
                'token_hash' => CaregiverInvitation::hashToken($token), 'relationship' => $data['relationship'],
                'status' => CaregiverInvitation::STATUS_INVITED, 'expires_at' => now()->addDays(CaregiverInvitation::VALID_DAYS),
            ]);

            $this->audit->record('caregiver.invited', $invitation, actorUserId: $inviter->id, learnerId: $learner->id, changes: ['relationship' => $data['relationship']]);

            return $invitation;
        });

        Notification::route('mail', $data['email'])->notify(new CaregiverInvitationMail(
            $inviter->name, route('caregiver.show', ['token' => $token]), $inviter->preferredLocale() ?? app()->getLocale(), CaregiverInvitation::VALID_DAYS,
        ));

        return $invitation;
    }
}
