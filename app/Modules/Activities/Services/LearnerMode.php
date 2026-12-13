<?php

declare(strict_types=1);

namespace App\Modules\Activities\Services;

use App\Modules\People\Models\Learner;

/**
 * "Learner mode" is a state of an ADULT's signed-in session: which child is playing, and in which language.
 * The child has no account. The state ends only when the adult enters their PIN (or the session ends).
 */
final class LearnerMode
{
    public const KEY = 'learner_mode';

    public function start(Learner $learner, string $locale): void
    {
        session()->put(self::KEY, [
            'learner_id' => $learner->id, 'learner_public_id' => $learner->public_id, 'locale' => $locale, 'started_at' => now()->timestamp,
        ]);
    }

    /** @return array{learner_id: int, learner_public_id: string, locale: string, started_at: int}|null */
    public function current(): ?array
    {
        $state = session(self::KEY);

        return is_array($state) && isset($state['learner_id'], $state['locale']) ? $state : null;
    }

    public function active(): bool
    {
        return $this->current() !== null;
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }
}
