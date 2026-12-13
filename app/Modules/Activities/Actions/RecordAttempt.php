<?php

declare(strict_types=1);

namespace App\Modules\Activities\Actions;

use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Models\ActivityAttempt;
use App\Modules\Activities\Models\ActivityAttemptResponse;
use App\Modules\Activities\Models\ActivityVersion;
use App\Modules\Activities\Services\ActivityPlayData;
use App\Modules\Activities\Services\LearnerMode;
use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Saves one play-through reported by the player.
 *
 * Nothing the browser says is trusted: WHO played comes from the adult's session, the language comes from the
 * session, "correct" is recomputed here from the item ids, and the items must belong to the activity. Sending the
 * same attempt twice (a retry after a poor connection) stores it once.
 */
final class RecordAttempt
{
    public function __construct(private readonly LearnerMode $mode) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{attempt: ActivityAttempt, created: bool}
     *
     * @throws ValidationException
     */
    public function handle(User $user, array $payload): array
    {
        $state = $this->mode->current();
        $learner = $state === null ? null : $this->activeLearner($user, $state['learner_id']);

        if ($state === null || $learner === null) {
            $this->mode->clear();
            throw ValidationException::withMessages(['learner' => (string) __('activities.errors.not_in_learner_mode')]);
        }

        $data = Validator::make($payload, [
            'client_uuid' => ['required', 'uuid'],
            'activity' => ['required', 'string', 'size:26'],
            'version' => ['required', 'integer', 'min:1'],
            'outcome' => ['required', Rule::in(['completed', 'abandoned'])],
            'duration_seconds' => ['required', 'integer', 'between:0,7200'],
            'responses' => ['present', 'array', 'max:'.ActivityPlayData::MAX_QUESTIONS],
            'responses.*.sequence' => ['required', 'integer', 'between:1,50', 'distinct'],
            'responses.*.target' => ['required', 'integer'],
            'responses.*.chosen' => ['required', 'integer'],
            'responses.*.tries' => ['required', 'integer', 'between:1,20'],
        ])->validate();

        // A retry of something already saved is a success and changes nothing. Another child's id is never revealed.
        $existing = ActivityAttempt::query()->where('client_uuid', $data['client_uuid'])->first();
        if ($existing !== null) {
            if ($existing->learner_id !== $learner->id) {
                throw ValidationException::withMessages(['client_uuid' => (string) __('activities.errors.rejected')]);
            }

            return ['attempt' => $existing, 'created' => false];
        }

        $activity = Activity::query()->where('public_id', $data['activity'])->first();
        $version = $activity === null ? null : ActivityVersion::query()->where('activity_id', $activity->id)->where('version_no', $data['version'])->first();

        // Only the version that is live. An older page still open after a new version was published must reload.
        if ($version === null || $version->status !== ActivityVersion::PUBLISHED || $activity?->current_version_id !== $version->id) {
            throw ValidationException::withMessages(['activity' => (string) __('activities.errors.out_of_date')]);
        }

        $allowed = $version->items()->pluck('content_item_id')->map(fn ($i): int => (int) $i)->all();
        foreach ($data['responses'] as $r) {
            if (! in_array((int) $r['target'], $allowed, true) || ! in_array((int) $r['chosen'], $allowed, true)) {
                throw ValidationException::withMessages(['responses' => (string) __('activities.errors.rejected')]);
            }
        }

        $total = count($data['responses']);
        $correct = count(array_filter($data['responses'], fn (array $r): bool => (int) $r['target'] === (int) $r['chosen']));

        return DB::transaction(function () use ($data, $learner, $version, $state, $total, $correct): array {
            $attempt = ActivityAttempt::query()->create([
                'client_uuid' => $data['client_uuid'], 'learner_id' => $learner->id, 'activity_version_id' => $version->id,
                'content_locale' => $state['locale'], 'occurred_at' => now(), 'duration_seconds' => $data['duration_seconds'],
                'outcome' => $data['outcome'], 'questions_total' => $total, 'questions_correct' => $correct,
            ]);

            foreach ($data['responses'] as $r) {
                ActivityAttemptResponse::query()->create([
                    'activity_attempt_id' => $attempt->id, 'sequence' => $r['sequence'], 'target_item_id' => $r['target'],
                    'chosen_item_id' => $r['chosen'], 'is_correct' => (int) $r['target'] === (int) $r['chosen'], 'tries' => $r['tries'],
                ]);
            }

            return ['attempt' => $attempt, 'created' => true];
        });
    }

    /** The child must still be an ACTIVE child of this adult. Withdrawn consent ends play immediately. */
    private function activeLearner(User $user, int $learnerId): ?Learner
    {
        return Learner::query()->whereKey($learnerId)->where('status', Learner::STATUS_ACTIVE)
            ->whereIn('learners.id', Guardianship::query()->where('user_id', $user->id)->where('status', Guardianship::STATUS_ACTIVE)->select('learner_id'))->first();
    }
}
