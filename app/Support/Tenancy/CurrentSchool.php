<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use Closure;

/**
 * Holds the school the current request or job is acting for.
 *
 * The rule is FAIL CLOSED: when no school is set, school-scoped queries return nothing. Code that
 * needs a school (a queued job, a console command, a test) must say which one with {@see runAs()}.
 */
final class CurrentSchool
{
    private ?int $id = null;

    public function id(): ?int
    {
        return $this->id;
    }

    public function isSet(): bool
    {
        return $this->id !== null;
    }

    public function set(?int $schoolId): void
    {
        $this->id = $schoolId;
    }

    public function forget(): void
    {
        $this->id = null;
    }

    /**
     * Run a callback acting for one school, then restore the previous context.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function runAs(int $schoolId, Closure $callback): mixed
    {
        $previous = $this->id;
        $this->id = $schoolId;

        try {
            return $callback();
        } finally {
            $this->id = $previous;
        }
    }
}
