<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Curriculum\Models\EducationLevel;
use App\Modules\Curriculum\Models\GradeLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * PLACEHOLDER grade levels for tests and development. Real names and ages must come from verified
 * curriculum documents, so every factory row is flagged is_placeholder.
 *
 * @extends Factory<GradeLevel>
 */
class GradeLevelFactory extends Factory
{
    protected $model = GradeLevel::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $n = fake()->unique()->numberBetween(1, 1000000);

        return [
            // Each factory grade gets its own education level, so sequence 1 never collides.
            'education_level_id' => EducationLevel::factory(),
            'code' => 'placeholder-grade-'.$n,
            'name' => 'Placeholder grade '.$n,
            'sequence' => 1,
            'is_placeholder' => true,
        ];
    }
}
