<?php

declare(strict_types=1);

namespace App\Modules\Activities\Http\Controllers;

use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Models\ActivityVersion;
use App\Modules\Activities\Services\ActivityPlayData;
use App\Modules\Activities\Services\LearnerMode;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class PlayController
{
    public function __invoke(string $publicId, LearnerMode $mode, ActivityPlayData $play): View|RedirectResponse
    {
        $state = $mode->current();
        abort_if($state === null, 403);

        $activity = Activity::query()->where('public_id', $publicId)->whereNotNull('current_version_id')->firstOrFail();
        $version = ActivityVersion::query()->whereKey($activity->current_version_id)->where('status', ActivityVersion::PUBLISHED)->firstOrFail();
        $translation = $version->translations()->where('locale', $state['locale'])->first();
        $built = $play->build($version, $state['locale']);

        if ($translation === null || ! $built['playable']) {
            return redirect()->route('learn.home');
        }

        return view('activities.play', [
            'title' => $translation->title,
            'instructions' => $translation->instructions,
            'config' => [
                'activity' => $activity->public_id,
                'version' => $version->version_no,
                'questions' => $built['questions'],
                'attemptUrl' => route('learn.attempts'),
                'homeUrl' => route('learn.home'),
                'strings' => [
                    'listen' => __('activities.player.listen'), 'again' => __('activities.player.try_again'), 'great' => __('activities.player.great'),
                    'done' => __('activities.player.all_done'), 'doneText' => __('activities.player.done_text'), 'home' => __('activities.player.back'),
                    'question' => __('activities.player.question'), 'of' => __('activities.player.of'), 'audioMissing' => __('activities.player.audio_missing'),
                ],
            ],
        ]);
    }
}
