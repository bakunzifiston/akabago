<?php

declare(strict_types=1);

namespace App\Modules\Activities\Actions;

use App\Modules\Activities\Services\LearnerMode;
use App\Modules\Curriculum\Models\Language;
use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Entering, protecting and leaving learner mode.
 *
 * The adult's PIN is separate from their password: it is short (so it can be typed beside a child), stored hashed,
 * and attempts are throttled. Entering learner mode needs a PIN to already exist, so a child can never be left in
 * a mode that has no way out.
 */
final class LearnerModeActions
{
    public const MAX_PIN_ATTEMPTS = 5;

    public function __construct(private readonly AuditLogger $audit, private readonly LearnerMode $mode) {}

    public function setPin(User $user, string $currentPassword, string $pin, string $confirmation): void
    {
        $key = 'set-pin:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, self::MAX_PIN_ATTEMPTS)) {
            throw ValidationException::withMessages(['current_password' => (string) __('activities.pin.too_many', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        Validator::make(['pin' => $pin, 'confirmation' => $confirmation], [
            'pin' => ['required', 'regex:/^\d{4,6}$/', 'same:confirmation'],
            'confirmation' => ['required'],
        ], ['pin.regex' => (string) __('activities.pin.format')])->validate();

        // Changing the PIN needs the account password, so a child holding an unlocked device cannot reset it.
        if (! Hash::check($currentPassword, $user->password)) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['current_password' => (string) __('auth.password')]);
        }

        RateLimiter::clear($key);
        $user->forceFill(['pin_hash' => Hash::make($pin)])->save();
        $this->audit->record('learner_mode.pin_set', null, actorUserId: $user->id);
    }

    public function enter(User $user, string $learnerPublicId, string $locale): Learner
    {
        if ($user->pin_hash === null) {
            throw ValidationException::withMessages(['pin' => (string) __('activities.pin.required_first')]);
        }

        $learner = Learner::query()
            ->whereIn('learners.id', Guardianship::query()->where('user_id', $user->id)->where('status', Guardianship::STATUS_ACTIVE)->select('learner_id'))
            ->where('public_id', $learnerPublicId)->where('status', Learner::STATUS_ACTIVE)->first();

        if ($learner === null) {
            throw ValidationException::withMessages(['learner' => (string) __('activities.errors.no_such_child')]);
        }

        if (! Language::query()->where('code', $locale)->where('is_content_language', true)->exists()) {
            throw ValidationException::withMessages(['locale' => (string) __('activities.errors.bad_language')]);
        }

        $this->mode->start($learner, $locale);
        $this->audit->record('learner_mode.entered', null, actorUserId: $user->id, learnerId: $learner->id, changes: ['locale' => $locale]);

        return $learner;
    }

    public function exit(User $user, string $pin): void
    {
        $key = 'learner-pin:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, self::MAX_PIN_ATTEMPTS)) {
            throw ValidationException::withMessages(['pin' => (string) __('activities.pin.too_many', ['seconds' => RateLimiter::availableIn($key)])]);
        }

        if ($user->pin_hash === null || ! Hash::check($pin, $user->pin_hash)) {
            RateLimiter::hit($key, 300);
            $this->audit->record('learner_mode.pin_failed', null, actorUserId: $user->id, learnerId: $this->mode->current()['learner_id'] ?? null);

            throw ValidationException::withMessages(['pin' => (string) __('activities.pin.wrong')]);
        }

        RateLimiter::clear($key);
        $learnerId = $this->mode->current()['learner_id'] ?? null;
        $this->mode->clear();
        $this->audit->record('learner_mode.exited', null, actorUserId: $user->id, learnerId: $learnerId);
    }
}
