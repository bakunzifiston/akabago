<?php

declare(strict_types=1);

namespace App\Modules\Activities\Services;

use App\Modules\Activities\Models\Activity;
use App\Modules\Activities\Models\ActivityVersion;
use App\Modules\Activities\Types\ActivityType;
use App\Modules\Activities\Types\ActivityTypeRegistry;
use App\Modules\Content\Models\ContentItem;
use App\Modules\Content\Models\ContentItemVersion;
use App\Modules\Content\Models\MediaAsset;

/**
 * Turns an activity version into what a child sees, in ONE language.
 *
 * Content is resolved at play time from each item's currently PUBLISHED version, strictly in the chosen language:
 * there is no silent fallback to another language, so a child never hears or reads a language nobody chose.
 */
final class ActivityPlayData
{
    public const MAX_QUESTIONS = 10;

    public function __construct(private readonly ActivityTypeRegistry $types) {}

    /**
     * What each item can currently offer in this language.
     *
     * @param  list<int>  $itemIds
     * @return array<int, array{id: int, title: ?string, image: ?array{url: string, alt: string}, audio: ?array{url: string}}>
     */
    public function itemData(array $itemIds, string $locale): array
    {
        $items = ContentItem::query()->whereIn('id', $itemIds)->whereNotNull('current_version_id')->get(['id', 'current_version_id']);

        $versions = ContentItemVersion::query()->whereIn('id', $items->pluck('current_version_id'))
            ->where('status', ContentItemVersion::PUBLISHED)->with(['translations', 'assets.asset'])->get()->keyBy('id');

        $out = [];
        foreach ($items as $item) {
            $version = $versions->get($item->current_version_id);
            if ($version === null) {
                continue;
            }

            $title = $version->translations->firstWhere('locale', $locale)?->title;
            $image = null;
            $audio = null;

            foreach ($version->assets as $a) {
                if (! $a->asset instanceof MediaAsset || ! $a->asset->isServable()) {
                    continue;
                }
                $slot = $a->role;   // the asset's slot on the item (image/audio), not a user role
                if ($slot === 'image' && $image === null) {
                    $image = ['url' => route('media.show', $a->asset->public_id), 'alt' => (string) $a->alt_text];
                }
                if ($slot === 'audio' && $a->locale === $locale && $audio === null) {
                    $audio = ['url' => route('media.show', $a->asset->public_id)];
                }
            }

            $out[$item->id] = ['id' => $item->id, 'title' => $title, 'image' => $image, 'audio' => $audio];
        }

        return $out;
    }

    /** @return list<int> the items of the version that this type can use in this language, in the activity's order */
    public function usableItemIds(ActivityVersion $version, string $locale): array
    {
        $type = $this->typeOf($version);
        $ids = $version->items()->pluck('content_item_id')->map(fn ($i): int => (int) $i)->all();
        $data = $this->itemData($ids, $locale);

        return array_values(array_filter($ids, fn (int $id): bool => isset($data[$id]) && $type->isUsable($data[$id])));
    }

    public function isPlayableIn(ActivityVersion $version, string $locale): bool
    {
        $needed = (int) ($version->config['options'] ?? 2);

        return count($this->usableItemIds($version, $locale)) >= $needed;
    }

    /**
     * @return array{playable: bool, questions: list<array{n: int, answer: int, prompt: array<string, mixed>, options: list<array<string, mixed>>}>}
     */
    public function build(ActivityVersion $version, string $locale): array
    {
        $type = $this->typeOf($version);
        $needed = (int) ($version->config['options'] ?? 2);
        $usable = $this->usableItemIds($version, $locale);

        if (count($usable) < $needed) {
            return ['playable' => false, 'questions' => []];
        }

        $data = $this->itemData($usable, $locale);
        $targets = $usable;
        if (count($targets) > self::MAX_QUESTIONS) {
            shuffle($targets);
            $targets = array_slice($targets, 0, self::MAX_QUESTIONS);
        }

        $questions = [];
        foreach (array_values($targets) as $n => $targetId) {
            $others = array_values(array_diff($usable, [$targetId]));
            shuffle($others);
            $optionIds = array_merge([$targetId], array_slice($others, 0, $needed - 1));
            shuffle($optionIds);

            $shown = $type->present($data[$targetId], array_map(fn (int $id): array => $data[$id], $optionIds));
            $questions[] = ['n' => $n + 1, 'answer' => $targetId, 'prompt' => $shown['prompt'], 'options' => $shown['options']];
        }

        return ['playable' => true, 'questions' => $questions];
    }

    public function typeOf(ActivityVersion $version): ActivityType
    {
        return $this->types->get((string) Activity::query()->whereKey($version->activity_id)->value('activity_type'));
    }
}
