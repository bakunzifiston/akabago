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
use App\Support\Notifications\Notifier;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class AssignTeacherToClass
{
    public function __construct(private readonly AuditLogger $audit, private readonly CurrentSchool $current, private readonly Notifier $notifier) {}

    public function handle(User $actor, SchoolClass $class, int $membershipId, TeacherRole $role = TeacherRole::Main): ClassTeacherAssignment
    {
        Gate::forUser($actor)->authorize('assignTeacher', $class);

        $schoolId = $this->current->id() ?? throw ValidationException::withMessages(['school' => 'No active school.']);

        // Must be an in-force TEACHER membership at THIS school (a membership id from elsewhere is not found).
        $membership = SchoolMembership::query()->inForce()
            ->where('school_id', $schoolId)->where('type', MembershipType::Teacher->value)->find($membershipId)
            ?? throw ValidationException::withMessages(['teacher' => 'Choose a teacher who works at this school.']);

        try {
            $assignment = $this->create($actor, $class, $membership, $role, $schoolId);
            $teacher = User::query()->find($membership->user_id);
            if ($teacher !== null && $teacher->id !== $actor->id) {
                $this->notifier->send([$teacher], 'class.teacher_assigned', ['class' => $class->public_id, 'name' => $class->name]);
            }

            return $assignment;
        } catch (UniqueConstraintViolationException) {
            // The same teacher, role and start day already exists: a double click or a repeat, not a server fault.
            throw ValidationException::withMessages(['teacher' => 'This teacher already has that role in this class.']);
        }
    }

    private function create(User $actor, SchoolClass $class, SchoolMembership $membership, TeacherRole $role, int $schoolId): ClassTeacherAssignment
    {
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
