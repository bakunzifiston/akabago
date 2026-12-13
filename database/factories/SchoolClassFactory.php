<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Curriculum\Models\GradeLevel;
use App\Modules\Schools\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SchoolClass> */
class SchoolClassFactory extends Factory
{
    protected $model = SchoolClass::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['name' => 'Class '.fake()->unique()->numerify('####'), 'grade_level_id' => GradeLevel::factory(), 'status' => 'active'];
    }
}
