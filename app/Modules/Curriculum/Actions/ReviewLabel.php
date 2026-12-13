<?php

declare(strict_types=1);

namespace App\Modules\Curriculum\Actions;

use App\Modules\Curriculum\Models\CurriculumFramework;
use App\Modules\Curriculum\Models\Translation;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Approves wording. The reviewer attests that a native speaker has checked it. Two-person rule: the person
 * who last wrote or changed a label can never approve it.
 */
final class ReviewLabel
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $reviewer, Translation $label): Translation
    {
        Gate::forUser($reviewer)->authorize('reviewWording', CurriculumFramework::class);

        abort_unless(in_array($label->translatable_type, Translation::TYPES, true), 404);

        if ($label->last_edited_by_user_id === $reviewer->id) {
            throw ValidationException::withMessages(['label' => __('curriculum.wording.own_edit')]);
        }
        if ($label->reviewed) {
            return $label;
        }

        $label->forceFill(['reviewed' => true, 'reviewed_by_user_id' => $reviewer->id, 'reviewed_at' => now()])->save();

        $this->audit->record('curriculum_label.reviewed', null, actorUserId: $reviewer->id, changes: ['translation_id' => $label->id, 'type' => $label->translatable_type, 'locale' => $label->locale]);

        return $label;
    }

    /**
     * Approves many labels, skipping any this person wrote. Returns how many were approved and how many skipped.
     *
     * @param  iterable<Translation>  $labels
     * @return array{approved: int, skipped: int}
     */
    public function handleMany(User $reviewer, iterable $labels): array
    {
        Gate::forUser($reviewer)->authorize('reviewWording', CurriculumFramework::class);

        $approved = 0;
        $skipped = 0;
        foreach ($labels as $label) {
            if ($label->reviewed) {
                continue;
            }
            if ($label->last_edited_by_user_id === $reviewer->id) {
                $skipped++;

                continue;
            }
            $this->handle($reviewer, $label);
            $approved++;
        }

        return ['approved' => $approved, 'skipped' => $skipped];
    }
}
