<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Schools\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * FAKE schools for tests and development only.
 *
 * @extends Factory<School>
 */
class SchoolFactory extends Factory
{
    protected $model = School::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['name' => 'Test School '.fake()->unique()->numerify('####'), 'type' => 'public', 'status' => School::STATUS_ACTIVE];
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => ['status' => School::STATUS_SUSPENDED]);
    }
}
