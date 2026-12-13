<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Learner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * FAKE children for tests and development only. Names are obviously artificial.
 *
 * @extends Factory<Learner>
 */
class LearnerFactory extends Factory
{
    protected $model = Learner::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'display_name' => 'Demo Child '.fake()->unique()->numerify('####'),
            'status' => Learner::STATUS_ACTIVE,
            'created_by_user_id' => User::factory(),
        ];
    }

    public function archived(): static
    {
        return $this->state(fn (): array => ['status' => Learner::STATUS_ARCHIVED]);
    }
}
