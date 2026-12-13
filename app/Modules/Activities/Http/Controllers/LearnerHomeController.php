<?php

declare(strict_types=1);

namespace App\Modules\Activities\Http\Controllers;

use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Models\ActivityVersion;
use App\Modules\Activities\Services\ActivityPlayData;
use App\Modules\Activities\Services\LearnerMode;
use App\Modules\People\Models\Learner;
use Illuminate\Contracts\View\View;

/** What a child sees first: the activities they can play, in the language the adult chose. */
final class LearnerHomeController
{
    public function __invoke(LearnerMode $mode, ActivityPlayData $play): View
    {
        $state = $mode->current();
        abort_if($state === null, 403);

        $versions = ActivityVersion::query()->whereIn('id', Activity::query()->whereNotNull('current_version_id')->select('current_version_id'))
            ->where('status', ActivityVersion::PUBLISHED)->with('translations')->get();

        $cards = [];
        foreach ($versions as $version) {
            $title = $version->translations->firstWhere('locale', $state['locale'])?->title;
            if ($title === null || ! $play->isPlayableIn($version, $state['locale'])) {
                continue;   // never offer something that cannot be played in this language
            }
            $cards[] = ['id' => Activity::query()->whereKey($version->activity_id)->value('public_id'), 'title' => $title];
        }

        return view('activities.learner-home', [
            'name' => Learner::query()->whereKey($state['learner_id'])->value('display_name'),
            'cards' => $cards,
        ]);
    }
}
