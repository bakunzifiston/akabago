<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * FAKE users for tests and local development only.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password-for-tests-only'),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'remember_token' => null,
            'phone' => null,
            'locale' => null,
            'pin_hash' => null,
            'last_login_at' => null,
            'status' => User::STATUS_ACTIVE,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => ['status' => User::STATUS_SUSPENDED]);
    }

    public function withLocale(string $locale): static
    {
        return $this->state(fn (): array => ['locale' => $locale]);
    }
}
