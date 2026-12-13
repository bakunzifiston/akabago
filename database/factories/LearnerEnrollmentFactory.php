<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\People\Models\Learner;
use App\Modules\People\Models\LearnerEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LearnerEnrollment> */
class LearnerEnrollmentFactory extends Factory
{
    protected $model = LearnerEnrollment::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['learner_id' => Learner::factory(), 'status' => LearnerEnrollment::STATUS_ACTIVE, 'source' => 'test', 'enrolled_on' => now()->toDateString()];
    }
}
