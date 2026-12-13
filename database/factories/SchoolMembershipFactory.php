<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Identity\Models\User;
use App\Modules\Schools\Enums\MembershipType;
use App\Modules\Schools\Models\School;
use App\Modules\Schools\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SchoolMembership> */
class SchoolMembershipFactory extends Factory
{
    protected $model = SchoolMembership::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'user_id' => User::factory(),
            'type' => MembershipType::Teacher->value,
            'status' => SchoolMembership::STATUS_ACTIVE,
            'started_on' => now()->subMonth()->toDateString(),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (): array => ['type' => MembershipType::SchoolAdmin->value]);
    }

    public function ended(): static
    {
        return $this->state(fn (): array => ['status' => SchoolMembership::STATUS_ENDED, 'ended_on' => now()->subDay()->toDateString()]);
    }
}
