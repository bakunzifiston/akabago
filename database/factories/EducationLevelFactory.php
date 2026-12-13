<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Curriculum\Models\EducationLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EducationLevel> */
class EducationLevelFactory extends Factory
{
    protected $model = EducationLevel::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['code' => 'test-level-'.fake()->unique()->numerify('####'), 'sequence' => fake()->numberBetween(1, 9), 'is_placeholder' => true];
    }
}
