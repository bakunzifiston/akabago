<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Identity\Models\User;
use App\Modules\People\Models\Guardianship;
use App\Modules\People\Models\Learner;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Guardianship> */
class GuardianshipFactory extends Factory
{
    protected $model = Guardianship::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'learner_id' => Learner::factory(),
            'user_id' => User::factory(),
            'relationship' => 'guardian',
            'is_primary' => true,
            'can_view_progress' => true, 'can_manage_profile' => true, 'can_consent' => true, 'can_manage_caregivers' => true,
            'status' => Guardianship::STATUS_ACTIVE,
        ];
    }
}
