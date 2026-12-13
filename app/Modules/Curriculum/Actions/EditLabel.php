<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Actions;

use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\Translation;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Corrects the wording of a label. Any edit WITHDRAWS an existing approval: changed words have not been
 * reviewed, and the editor becomes the "last editor", who may not approve it.
 */
final class EditLabel
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $actor, Translation $label, string $value): Translation
    {
        Gate::forUser($actor)->authorize('reviewWording', CurriculumFramework::class);

        abort_unless(in_array($label->translatable_type, Translation::TYPES, true), 404);

        $data = Validator::make(['value' => $value], ['value' => ['required', 'string', 'min:1', 'max:500']])->validate();
        $text = trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $data['value']));

        $label->forceFill([
            'value' => $text, 'reviewed' => false, 'reviewed_by_user_id' => null, 'reviewed_at' => null, 'last_edited_by_user_id' => $actor->id,
        ])->save();

        $this->audit->record('curriculum_label.edited', null, actorUserId: $actor->id, changes: ['translation_id' => $label->id, 'type' => $label->translatable_type, 'locale' => $label->locale]);

        return $label;
    }

    /** Adds wording in a language that has none yet for a record. Starts unreviewed, written by the actor. */
    public function add(User $actor, string $type, int $recordId, string $locale, string $value): Translation
    {
        Gate::forUser($actor)->authorize('reviewWording', CurriculumFramework::class);

        $data = Validator::make(
            ['type' => $type, 'locale' => $locale, 'value' => $value],
            [
                'type' => ['required', Rule::in(Translation::TYPES)],
                'locale' => ['required', Rule::exists('languages', 'code')->where(fn ($q) => $q->where('is_ui_language', true)->orWhere('is_content_language', true))],
                'value' => ['required', 'string', 'min:1', 'max:500'],
            ],
        )->validate();

        $table = ['learning_area' => 'learning_areas', 'competency' => 'competencies', 'skill' => 'skills', 'learning_outcome' => 'learning_outcomes'][$data['type']];
        abort_unless(DB::table($table)->where('id', $recordId)->exists(), 404);

        $label = Translation::query()->updateOrCreate(
            ['translatable_type' => $data['type'], 'translatable_id' => $recordId, 'locale' => $data['locale'], 'field' => 'name'],
            ['value' => trim($data['value']), 'reviewed' => false, 'reviewed_by_user_id' => null, 'reviewed_at' => null, 'last_edited_by_user_id' => $actor->id],
        );

        $this->audit->record('curriculum_label.added', null, actorUserId: $actor->id, changes: ['translation_id' => $label->id, 'type' => $data['type'], 'locale' => $data['locale']]);

        return $label;
    }
}
