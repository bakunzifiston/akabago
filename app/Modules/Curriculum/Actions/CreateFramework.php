<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Actions;

use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Creates an EMPTY draft framework. Content arrives through the CSV import and goes live only through activation. */
final class CreateFramework
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @param  array<string, mixed>  $input */
    public function handle(User $actor, array $input): CurriculumFramework
    {
        Gate::forUser($actor)->authorize('create', CurriculumFramework::class);

        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'issuer' => ['required', 'string', 'max:255'],
            'version' => ['required', 'string', 'max:50', Rule::unique('curriculum_frameworks', 'version')->where('name', $input['name'] ?? '')],
            'jurisdiction' => ['required', Rule::in(CurriculumFramework::JURISDICTIONS)],
            'precedence' => ['required', Rule::in(CurriculumFramework::PRECEDENCES)],
            'education_level_id' => ['nullable', 'integer', Rule::exists('education_levels', 'id')],
            'source_document_id' => ['nullable', 'integer', Rule::exists('source_documents', 'id')],
        ])->validate();

        // Rwanda's national curriculum leads. International best practice and internal frameworks only ever
        // supplement it, so they can never be marked primary.
        if ($data['precedence'] === 'primary' && $data['jurisdiction'] !== 'national') {
            throw ValidationException::withMessages(['precedence' => __('curriculum.errors.only_national_primary')]);
        }

        $framework = CurriculumFramework::query()->create([...$data, 'status' => CurriculumFramework::STATUS_DRAFT, 'created_by_user_id' => $actor->id]);

        $this->audit->record('curriculum_framework.created', $framework, actorUserId: $actor->id, changes: ['name' => $framework->name, 'version' => $framework->version, 'precedence' => $framework->precedence]);

        return $framework;
    }
}
