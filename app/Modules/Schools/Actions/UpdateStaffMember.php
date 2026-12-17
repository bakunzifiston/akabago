<?php

declare(strict_types=1);

namespace App\Modules\Schools\Actions;

use App\Modules\Identity\Models\PlatformRoleAssignment;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\SchoolMembership;
use App\Modules\Schools\Services\MembershipResolver;
use App\Support\Audit\AuditLogger;
use App\Support\Contracts\KnowsGuardians;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Edits a staff member's details at the ACTIVE school: their name and their staff number.
 *
 * The email address is the person's sign-in and is NOT editable here. A person's NAME belongs to their whole
 * account, which may also be a platform role, a staff role at another school, or a parent. So a school
 * administrator may change a name only when this school is the person's ONLY connection to the platform;
 * otherwise only the staff number (which belongs to this school) can change, and platform staff handle the rest.
 */
final class UpdateStaffMember
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly CurrentSchool $current,
        private readonly MembershipResolver $memberships,
        private readonly KnowsGuardians $guardians,
    ) {}

    /** @return list<string> the fields that actually changed */
    public function handle(User $actor, int $membershipId, string $name, ?string $staffNumber): array
    {
        $schoolId = $this->current->id() ?? throw new AuthorizationException;

        if (! $this->memberships->canManage($actor, $schoolId)) {
            throw new AuthorizationException;
        }

        // Looked up INSIDE the active school: another school's membership id is "not found".
        $membership = SchoolMembership::query()->where('school_id', $schoolId)->findOrFail($membershipId);
        $person = User::query()->findOrFail($membership->user_id);

        // School administrators are managed by platform staff (or by themselves on their Account page).
        if ($membership->type->value === 'school_admin' && ! $actor->isPlatformStaff()) {
            throw new AuthorizationException;
        }

        $data = Validator::make(
            ['name' => trim($name), 'staff_number' => $staffNumber === null || trim($staffNumber) === '' ? null : trim($staffNumber)],
            ['name' => ['required', 'string', 'min:2', 'max:100'], 'staff_number' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9._\/-]+$/']],
            ['staff_number.regex' => (string) __('portal.staff.staff_number_format')],
        )->validate();

        $changed = [];

        if ($data['name'] !== $person->name) {
            if (! $actor->isPlatformStaff() && ! $this->onlyConnectedToThisSchool($person, $schoolId)) {
                throw ValidationException::withMessages(['name' => __('portal.staff.name_shared')]);
            }
            $changed[] = 'name';
        }

        if ($data['staff_number'] !== $membership->staff_number) {
            $changed[] = 'staff_number';
        }

        if ($changed === []) {
            return [];
        }

        DB::transaction(function () use ($actor, $person, $membership, $data, $schoolId, $changed): void {
            if (in_array('name', $changed, true)) {
                $person->forceFill(['name' => $data['name']])->save();
            }
            if (in_array('staff_number', $changed, true)) {
                $membership->forceFill(['staff_number' => $data['staff_number']])->save();
            }

            // Field names only: the log never holds a name or an address.
            $this->audit->record('school_membership.updated', $membership, actorUserId: $actor->id, schoolId: $schoolId, changes: ['fields' => $changed, 'user_id' => $person->id]);
        });

        return $changed;
    }

    private function onlyConnectedToThisSchool(User $person, int $schoolId): bool
    {
        return ! SchoolMembership::query()->where('user_id', $person->id)->where('school_id', '!=', $schoolId)->exists()
            && ! PlatformRoleAssignment::query()->where('user_id', $person->id)->exists()
            && ! $this->guardians->isGuardian($person->id);
    }
}
