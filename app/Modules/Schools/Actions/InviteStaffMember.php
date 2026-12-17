<?php

declare(strict_types=1);

namespace App\Modules\Schools\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolMembership;
use App\Modules\Schools\Notifications\StaffInvitation;
use App\Modules\Schools\Services\MembershipResolver;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Adds a teacher (or, for platform staff only, a school administrator) to the ACTIVE school.
 *
 * Rules that protect people:
 *  - Only a school administrator of this school, or platform staff, may add staff. Teachers cannot.
 *  - Only platform staff may create a school administrator: a school cannot silently mint more of itself.
 *  - A school administrator can only invite a NEW address. An address that already has an account is refused,
 *    so a school can never attach an existing user (for example a parent) to its staff, and the "already
 *    exists" answer is only ever given to a signed-in, authorised administrator.
 *  - Platform staff may attach an existing account; that person is told by email and gets no link.
 *  - No password is typed or sent: a new person chooses their own through a one-time link, and must set up an
 *    authenticator app at first sign-in (staff two-factor).
 */
final class InviteStaffMember
{
    private const PER_HOUR = 30;

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CurrentSchool $current,
        private readonly MembershipResolver $memberships,
    ) {}

    public function handle(User $actor, string $name, string $email, MembershipType $type): SchoolMembership
    {
        $schoolId = $this->current->id() ?? throw ValidationException::withMessages(['email' => __('portal.staff.no_school')]);

        if (! $this->memberships->canManage($actor, $schoolId)) {
            throw new AuthorizationException;
        }

        if ($type === MembershipType::SchoolAdmin && ! $actor->isPlatformStaff()) {
            throw new AuthorizationException;
        }

        // Every invitation sends an email and reveals whether an address has an account, so they are limited.
        $key = 'staff-invite:'.$actor->id;
        if (RateLimiter::tooManyAttempts($key, self::PER_HOUR)) {
            throw ValidationException::withMessages(['email' => __('portal.staff.too_many')]);
        }
        RateLimiter::hit($key, 3600);

        $data = Validator::make(
            ['name' => $name, 'email' => Str::lower(trim($email)), 'type' => $type->value],
            [
                'name' => ['required', 'string', 'min:2', 'max:100'],
                'email' => ['required', 'email:rfc', 'max:190'],
                'type' => ['required', Rule::enum(MembershipType::class)],
            ],
        )->validate();

        $school = School::query()->findOrFail($schoolId);
        $existing = User::withTrashed()->where('email', $data['email'])->first();

        if ($existing !== null && ! $actor->isPlatformStaff()) {
            throw ValidationException::withMessages(['email' => __('portal.staff.already_has_account')]);
        }

        if ($existing?->trashed()) {
            throw ValidationException::withMessages(['email' => __('portal.staff.already_has_account')]);
        }

        [$membership, $user, $isNew] = DB::transaction(function () use ($actor, $data, $school, $type, $existing): array {
            $isNew = $existing === null;
            $user = $existing ?? User::query()->create([
                'name' => trim($data['name']),
                'email' => $data['email'],
                // Random and never shown: the person chooses their own through the one-time link.
                'password' => Str::random(64),
            ]);

            $membership = SchoolMembership::query()->firstOrCreate(
                ['school_id' => $school->id, 'user_id' => $user->id, 'type' => $type->value],
                ['status' => SchoolMembership::STATUS_ACTIVE, 'started_on' => now(config('akabago.display_timezone'))->toDateString()],
            );

            if ($membership->status === SchoolMembership::STATUS_ENDED) {
                $membership->forceFill(['status' => SchoolMembership::STATUS_ACTIVE, 'ended_on' => null])->save();
            }

            $this->audit->record('school_membership.created', $membership, actorUserId: $actor->id, schoolId: $school->id, changes: ['type' => $type->value, 'user_id' => $user->id, 'new_account' => $isNew]);

            return [$membership, $user, $isNew];
        });

        $url = $isNew ? route('password.reset', ['token' => Password::broker()->createToken($user), 'email' => $user->email]) : null;

        Notification::route('mail', $user->email)->notify(new StaffInvitation(
            $school->name,
            $type->value,
            $url,
            $school->default_locale ?? $user->preferredLocale() ?? app()->getLocale(),
            (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
        ));

        return $membership;
    }
}
