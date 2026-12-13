<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Actions;

use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Makes a framework live. This is the gate that keeps unverified curriculum out of the product:
 * it needs a REVIEWED source document and real content, and at most one primary framework can be active.
 */
final class ActivateFramework
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $actor, CurriculumFramework $framework): CurriculumFramework
    {
        Gate::forUser($actor)->authorize('activate', $framework);

        $problems = [];

        if (! $framework->isDraft()) {
            $problems[] = __('curriculum.errors.not_draft');
        }

        $source = $framework->sourceDocument;
        if ($source === null) {
            $problems[] = __('curriculum.errors.no_source');
        } elseif (! $source->isReviewed()) {
            $problems[] = __('curriculum.errors.source_not_reviewed');
        }

        if (! $framework->skills()->exists()) {
            $problems[] = __('curriculum.errors.no_skills');
        }

        // Every record needs at least one name, otherwise a learner or parent would see a bare internal code.
        foreach ([['skills', 'skill'], ['competencies', 'competency'], ['learning_areas', 'learning_area'], ['learning_outcomes', 'learning_outcome']] as [$table, $type]) {
            $unnamed = DB::table($table)->where('framework_id', $framework->id)->whereNotExists(function ($q) use ($table, $type): void {
                $q->selectRaw('1')->from('translations')->whereColumn('translations.translatable_id', "{$table}.id")->where('translations.translatable_type', $type);
            })->count();

            if ($unnamed > 0) {
                $problems[] = __('curriculum.errors.unnamed', ['count' => $unnamed, 'type' => $type]);
            }
        }

        if ($problems !== []) {
            throw ValidationException::withMessages(['framework' => $problems]);
        }

        try {
            $framework->forceFill([
                'status' => CurriculumFramework::STATUS_ACTIVE, 'activated_by_user_id' => $actor->id, 'activated_at' => now(),
            ])->save();
        } catch (QueryException $e) {
            // The database allows only one ACTIVE PRIMARY framework per education level.
            throw ValidationException::withMessages(['framework' => __('curriculum.errors.primary_exists')]);
        }

        $this->audit->record('curriculum_framework.activated', $framework, actorUserId: $actor->id, changes: ['source_document_id' => $framework->source_document_id]);

        return $framework;
    }
}
