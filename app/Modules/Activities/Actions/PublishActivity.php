<?php

declare(strict_types=1);

namespace App\Modules\Activities\Actions;

use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Models\ActivityVersion;
use App\Modules\Activities\Services\ActivityPlayData;
use App\Modules\Curriculum\Models\Language;
use App\Modules\Identity\Models\User;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Makes an activity version available to children.
 *
 * It must be PLAYABLE: in at least one enabled content language, the activity has a title and enough items that
 * this type can actually use. And a second person publishes it: the author or last editor cannot.
 */
final class PublishActivity
{
    public function __construct(private readonly AuditLogger $audit, private readonly ActivityPlayData $play) {}

    public function publish(User $publisher, ActivityVersion $version): ActivityVersion
    {
        Gate::forUser($publisher)->authorize('manage', Activity::class);

        if ($version->status !== ActivityVersion::DRAFT) {
            throw ValidationException::withMessages(['version' => (string) __('activities.errors.not_draft')]);
        }
        if (in_array($publisher->id, array_filter([$version->created_by_user_id, $version->last_edited_by_user_id]), true)) {
            throw ValidationException::withMessages(['version' => (string) __('activities.errors.publisher_involved')]);
        }

        $titled = $version->translations()->pluck('locale')->all();
        $languages = Language::query()->where('is_content_language', true)->whereIn('code', $titled)->pluck('code')->all();
        $playable = array_values(array_filter($languages, fn (string $l): bool => $this->play->isPlayableIn($version, $l)));

        if ($playable === []) {
            throw ValidationException::withMessages(['version' => (string) __('activities.errors.not_playable')]);
        }

        DB::transaction(function () use ($publisher, $version): void {
            ActivityVersion::query()->where('activity_id', $version->activity_id)->where('status', ActivityVersion::PUBLISHED)->get()
                ->each(fn (ActivityVersion $old) => $old->forceFill(['status' => ActivityVersion::RETIRED])->save());

            $version->forceFill(['status' => ActivityVersion::PUBLISHED, 'published_by_user_id' => $publisher->id, 'published_at' => now()])->save();
            Activity::query()->whereKey($version->activity_id)->update(['current_version_id' => $version->id]);

            $this->audit->record('activity_version.published', $version, actorUserId: $publisher->id, changes: ['version_no' => $version->version_no]);
        });

        return $version;
    }

    public function retire(User $actor, ActivityVersion $version): ActivityVersion
    {
        Gate::forUser($actor)->authorize('manage', Activity::class);

        if ($version->status !== ActivityVersion::PUBLISHED) {
            throw ValidationException::withMessages(['version' => (string) __('activities.errors.not_published')]);
        }

        DB::transaction(function () use ($actor, $version): void {
            $version->forceFill(['status' => ActivityVersion::RETIRED])->save();
            Activity::query()->whereKey($version->activity_id)->update(['current_version_id' => null]);
            $this->audit->record('activity_version.retired', $version, actorUserId: $actor->id);
        });

        return $version;
    }
}
