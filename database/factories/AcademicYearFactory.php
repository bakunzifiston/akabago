<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Schools\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AcademicYear> */
class AcademicYearFactory extends Factory
{
    protected $model = AcademicYear::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2030, 2999);

        return ['name' => (string) $year, 'starts_on' => "{$year}-01-01", 'ends_on' => "{$year}-12-15", 'is_current' => false];
    }
}
