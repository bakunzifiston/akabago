<?php

declare(strict_types=1);

namespace App\Modules\Activities\Types;

use InvalidArgumentException;

/** The known activity types. A type that is not registered here cannot be created or played. */
final class ActivityTypeRegistry
{
    /** @var array<string, ActivityType> */
    private array $types = [];

    public function __construct(ActivityType ...$types)
    {
        foreach ($types as $type) {
            $this->types[$type->key()] = $type;
        }
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->types);
    }

    public function has(string $key): bool
    {
        return isset($this->types[$key]);
    }

    public function get(string $key): ActivityType
    {
        return $this->types[$key] ?? throw new InvalidArgumentException("Unknown activity type [{$key}].");
    }

    /** @return list<ActivityType> */
    public function all(): array
    {
        return array_values($this->types);
    }
}
