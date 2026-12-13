<?php

declare(strict_types=1);

namespace App\Modules\Schools\Actions;

use App\Modules\Curriculum\Models\GradeLevel;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\AcademicYear;
use App\Modules\Schools\Models\SchoolClass;
use App\Support\Audit\AuditLogger;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CreateSchoolClass
{
    public function __construct(private readonly AuditLogger $audit, private readonly CurrentSchool $current) {}

    /** @param  array<string, mixed>  $input  academic_year (id), grade_level (id), name, stream, capacity */
    public function handle(User $actor, array $input): SchoolClass
    {
        Gate::forUser($actor)->authorize('create', SchoolClass::class);

        $schoolId = $this->current->id() ?? throw ValidationException::withMessages(['school' => 'No active school.']);

        $data = Validator::make($input, [
            'academic_year' => ['required', 'integer'],
            'grade_level' => ['required', 'integer', Rule::exists('grade_levels', 'id')],
            'name' => ['required', 'string', 'max:100'],
            'stream' => ['nullable', 'string', 'max:50'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ])->validate();

        // These lookups are school-scoped: an id belonging to another school simply is not found.
        $year = AcademicYear::query()->find($data['academic_year'])
            ?? throw ValidationException::withMessages(['academic_year' => 'Choose one of this school\'s academic years.']);
        $grade = GradeLevel::query()->findOrFail($data['grade_level']);

        $duplicate = SchoolClass::query()
            ->where('academic_year_id', $year->id)->where('grade_level_id', $grade->id)->where('name', $data['name'])->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['name' => 'A class with this name already exists for that year and level.']);
        }

        return DB::transaction(function () use ($actor, $data, $year, $grade, $schoolId): SchoolClass {
            $class = SchoolClass::query()->create([
                'academic_year_id' => $year->id,
                'grade_level_id' => $grade->id,
                'name' => $data['name'],
                'stream' => $data['stream'] ?? null,
                'capacity' => $data['capacity'] ?? null,
                'status' => 'active',
            ]);

            $this->audit->record('school_class.created', $class, actorUserId: $actor->id, schoolId: $schoolId, changes: ['name' => $class->name]);

            return $class;
        });
    }
}
