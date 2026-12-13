<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Actions;

use App\Modules\Curriculum\Models\Competency;
use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\LearningArea;
use App\Modules\Curriculum\Models\LearningOutcome;
use App\Modules\Curriculum\Models\Skill;
use App\Modules\Curriculum\Models\Translation;
use App\Modules\Curriculum\Services\CurriculumCsvParser;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Loads a curriculum CSV into an EMPTY DRAFT framework, all or nothing.
 *
 * The file is parsed from memory and never stored on disk. Imported labels start as UNREVIEWED, so the
 * interface shows them as draft wording until a native speaker approves them.
 */
final class ImportFrameworkCsv
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    public function __construct(private readonly CurriculumCsvParser $parser, private readonly AuditLogger $audit) {}

    /** @return array{learning_area: int, competency: int, skill: int, outcome: int} counts imported */
    public function handle(User $actor, CurriculumFramework $framework, string $contents): array
    {
        Gate::forUser($actor)->authorize('update', $framework);

        if (! $framework->isDraft()) {
            throw ValidationException::withMessages(['file' => __('curriculum.errors.not_draft')]);
        }
        if (strlen($contents) > self::MAX_BYTES) {
            throw ValidationException::withMessages(['file' => __('curriculum.import.too_large')]);
        }
        if ($framework->skills()->exists() || $framework->learningAreas()->exists()) {
            throw ValidationException::withMessages(['file' => __('curriculum.import.not_empty')]);
        }

        $parsed = $this->parser->parse($contents);
        if ($parsed['errors'] !== []) {
            throw ValidationException::withMessages(['file' => array_slice($parsed['errors'], 0, 25)]);
        }

        return DB::transaction(function () use ($actor, $framework, $parsed): array {
            $ids = ['learning_area' => [], 'competency' => [], 'skill' => [], 'outcome' => []];
            $counts = ['learning_area' => 0, 'competency' => 0, 'skill' => 0, 'outcome' => 0];
            $byType = collect($parsed['rows'])->groupBy('type');
            $fid = $framework->id;

            $label = function (string $type, int $id, array $row) use ($parsed, $actor): void {
                foreach ($parsed['languages'] as $lang) {
                    if (($row['name_'.$lang] ?? '') !== '') {
                        Translation::query()->create(['translatable_type' => $type, 'translatable_id' => $id, 'locale' => $lang, 'field' => 'name', 'value' => $row['name_'.$lang], 'reviewed' => false, 'last_edited_by_user_id' => $actor->id]);
                    }
                }
            };
            $common = fn (array $row): array => [
                'official_code' => ($row['official_code'] ?? '') === '' ? null : $row['official_code'],
                'sequence' => ($row['sequence'] ?? '') === '' ? 0 : (int) $row['sequence'],
                'source_reference' => ($row['source_reference'] ?? '') === '' ? null : $row['source_reference'],
            ];

            foreach ($byType->get('learning_area', collect()) as $row) {
                $area = LearningArea::query()->create(['framework_id' => $fid, 'code' => $row['code'], 'domain' => $row['domain'], ...$common($row)]);
                $ids['learning_area'][$row['code']] = $area->id;
                $label('learning_area', $area->id, $row);
                $counts['learning_area']++;
            }
            foreach ($byType->get('learning_area', collect()) as $row) {
                if ($row['parent_code'] !== '') {
                    LearningArea::query()->whereKey($ids['learning_area'][$row['code']])->update(['parent_id' => $ids['learning_area'][$row['parent_code']]]);
                }
            }

            foreach ($byType->get('competency', collect()) as $row) {
                $competency = Competency::query()->create([
                    'framework_id' => $fid, 'code' => $row['code'], 'kind' => $row['kind'],
                    'learning_area_id' => $row['area_code'] === '' ? null : $ids['learning_area'][$row['area_code']], ...$common($row),
                ]);
                $ids['competency'][$row['code']] = $competency->id;
                $label('competency', $competency->id, $row);
                $counts['competency']++;
            }
            foreach ($byType->get('competency', collect()) as $row) {
                if ($row['parent_code'] !== '') {
                    Competency::query()->whereKey($ids['competency'][$row['code']])->update(['parent_id' => $ids['competency'][$row['parent_code']]]);
                }
            }

            foreach ($byType->get('skill', collect()) as $row) {
                $skill = Skill::query()->create(['framework_id' => $fid, 'competency_id' => $ids['competency'][$row['competency_code']], 'code' => $row['code'], ...$common($row)]);
                $ids['skill'][$row['code']] = $skill->id;
                $label('skill', $skill->id, $row);
                $counts['skill']++;
            }

            $grades = DB::table('grade_levels')->pluck('id', 'code');
            foreach ($byType->get('outcome', collect()) as $row) {
                $outcome = LearningOutcome::query()->create([
                    'framework_id' => $fid, 'learning_area_id' => $ids['learning_area'][$row['area_code']],
                    'grade_level_id' => $grades[$row['grade_level_code']], 'code' => $row['code'], 'outcome_type' => $row['outcome_type'], ...$common($row),
                ]);
                $ids['outcome'][$row['code']] = $outcome->id;
                $label('learning_outcome', $outcome->id, $row);
                $counts['outcome']++;

                foreach (array_filter(array_map('trim', explode(';', $row['skill_codes']))) as $skillCode) {
                    DB::table('outcome_skill')->insertOrIgnore(['framework_id' => $fid, 'learning_outcome_id' => $outcome->id, 'skill_id' => $ids['skill'][$skillCode]]);
                }
            }
            foreach ($byType->get('outcome', collect()) as $row) {
                if ($row['parent_code'] !== '') {
                    LearningOutcome::query()->whereKey($ids['outcome'][$row['code']])->update(['parent_id' => $ids['outcome'][$row['parent_code']]]);
                }
            }

            $this->audit->record('curriculum_framework.imported', $framework, actorUserId: $actor->id, changes: $counts);

            return $counts;
        });
    }
}
