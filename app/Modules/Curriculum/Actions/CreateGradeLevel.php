<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Actions;

use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\GradeLevel;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Creates a class level (a nursery year, a primary grade...) as named by a verified document.
 * The typical age range is optional and must come from that document too.
 */
final class CreateGradeLevel
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param  array<string, mixed>  $input */
    public function handle(User $actor, array $input): GradeLevel
    {
        Gate::forUser($actor)->authorize('create', CurriculumFramework::class);

        $data = Validator::make($input, [
            'education_level_id' => ['required', 'integer', Rule::exists('education_levels', 'id')],
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/', Rule::unique('grade_levels', 'code')],
            'name' => ['required', 'string', 'max:100'],
            'sequence' => ['required', 'integer', 'between:0,1000', Rule::unique('grade_levels', 'sequence')->where('education_level_id', $input['education_level_id'] ?? 0)],
            'typical_age_min_months' => ['nullable', 'integer', 'between:0,240'],
            'typical_age_max_months' => ['nullable', 'integer', 'between:0,240', 'gte:typical_age_min_months'],
        ])->validate();

        $grade = GradeLevel::query()->create([...$data, 'is_placeholder' => false]);
        $this->audit->record('grade_level.created', $grade, actorUserId: $actor->id, changes: ['code' => $grade->code]);

        return $grade;
    }
}
