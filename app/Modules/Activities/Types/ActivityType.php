<?php

declare(strict_types=1);

namespace App\Modules\Activities\Types;

/**
 * A kind of activity. Each type decides what its configuration may contain, which content items it can use in
 * a given language, and how a question is shown. Adding a type means adding one class and registering it.
 */
interface ActivityType
{
    public function key(): string;

    /** Translation key of the human-readable name. */
    public function label(): string;

    /**
     * Validates and normalises the configuration, or throws a ValidationException.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public function validateConfig(array $config): array;

    /**
     * Can this item be used by this type in this language? `$item` is what the item currently offers.
     *
     * @param  array{title: ?string, image: ?array{url: string, alt: string}, audio: ?array{url: string}}  $item
     */
    public function isUsable(array $item): bool;

    /**
     * @param  array{id: int, title: ?string, image: ?array{url: string, alt: string}, audio: ?array{url: string}}  $target
     * @param  list<array{id: int, title: ?string, image: ?array{url: string, alt: string}, audio: ?array{url: string}}>  $options
     * @return array{prompt: array<string, mixed>, options: list<array<string, mixed>>}
     */
    public function present(array $target, array $options): array;
}
