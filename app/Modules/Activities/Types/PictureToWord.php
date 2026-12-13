<?php

declare(strict_types=1);

namespace App\Modules\Activities\Types;

use App\Modules\Activities\Types\Concerns\ValidatesOptionCount;

/** The child sees a picture and chooses the word that names it. */
final class PictureToWord implements ActivityType
{
    use ValidatesOptionCount;

    public function key(): string
    {
        return 'picture_to_word';
    }

    public function label(): string
    {
        return 'activities.types.picture_to_word';
    }

    public function isUsable(array $item): bool
    {
        return $item['image'] !== null && $item['title'] !== null && $item['title'] !== '';
    }

    public function present(array $target, array $options): array
    {
        return [
            'prompt' => ['kind' => 'image', 'url' => $target['image']['url'] ?? '', 'alt' => $target['image']['alt'] ?? ''],
            'options' => array_map(fn (array $o): array => ['id' => $o['id'], 'kind' => 'word', 'text' => (string) $o['title']], $options),
        ];
    }
}
