<?php

declare(strict_types=1);

namespace App\Modules\Schools\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Enums\TeacherRole;
use App\Modules\Schools\Models\ClassTeacherAssignment;
use App\Modules\Schools\Models\SchoolClass;
use App\Modules\Schools\Models\SchoolMembership;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class AssignTeacherToClass
{
    public function __construct(private readonly AuditLogger $audit, private readonly CurrentSchool $current) {}

    public function handle(User $actor, SchoolClass $class, int $membershipId, TeacherRole $role = TeacherRole::Main): ClassTeacherAssignment
    {
        Gate::forUser($actor)->authorize('assignTeacher', $class);

        $schoolId = $this->current->id() ?? throw ValidationException::withMessages(['school' => 'No active school.']);

        // Must be an in-force TEACHER membership at THIS school (a membership id from elsewhere is not found).
        $membership = SchoolMembership::query()->inForce()
            ->where('school_id', $schoolId)->where('type', MembershipType::Teacher->value)->find($membershipId)
            ?? throw ValidationException::withMessages(['teacher' => 'Choose a teacher who works at this school.']);

        return DB::transaction(function () use ($actor, $class, $membership, $role, $schoolId): ClassTeacherAssignment {
            $assignment = ClassTeacherAssignment::query()->create([
                'school_class_id' => $class->id,
                'school_membership_id' => $membership->id,
                'role' => $role->value,
                'starts_on' => now(config('akabago.display_timezone'))->toDateString(),
            ]);

            $this->audit->record('class_teacher.assigned', $assignment, actorUserId: $actor->id, schoolId: $schoolId, changes: ['school_class_id' => $class->id, 'role' => $role->value]);

            return $assignment;
        });
    }
}
