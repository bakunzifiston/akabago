<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Actions;

use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\EducationLevel;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Creates an education level (for example "nursery") as named by a verified document. Never seeded, never guessed. */
final class CreateEducationLevel
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param  array<string, mixed>  $input */
    public function handle(User $actor, array $input): EducationLevel
    {
        Gate::forUser($actor)->authorize('create', CurriculumFramework::class);

        $data = Validator::make($input, [
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/', Rule::unique('education_levels', 'code')],
            'sequence' => ['required', 'integer', 'between:0,1000'],
        ])->validate();

        $level = EducationLevel::query()->create([...$data, 'is_placeholder' => false]);
        $this->audit->record('education_level.created', $level, actorUserId: $actor->id, changes: ['code' => $level->code]);

        return $level;
    }
}
