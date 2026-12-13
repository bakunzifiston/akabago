<?php

declare(strict_types=1);

namespace App\Modules\Activities\Types;

use App\Modules\Activities\Types\Concerns\ValidatesOptionCount;

/** The child hears a word and chooses the picture that matches. Needs audio in the chosen language. */
final class ListenAndChoose implements ActivityType
{
    use ValidatesOptionCount;

    public function key(): string
    {
        return 'listen_and_choose';
    }

    public function label(): string
    {
        return 'activities.types.listen_and_choose';
    }

    public function isUsable(array $item): bool
    {
        return $item['audio'] !== null && $item['image'] !== null;
    }

    public function present(array $target, array $options): array
    {
        return [
            'prompt' => ['kind' => 'audio', 'url' => $target['audio']['url'] ?? ''],
            'options' => array_map(fn (array $o): array => [
                'id' => $o['id'], 'kind' => 'image', 'url' => $o['image']['url'] ?? '', 'alt' => $o['image']['alt'] ?? '',
            ], $options),
        ];
    }
}
