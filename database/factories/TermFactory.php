<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Schools\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Term> */
class TermFactory extends Factory
{
    protected $model = Term::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['name' => 'Term 1', 'sequence' => 1, 'starts_on' => '2030-01-10', 'ends_on' => '2030-04-10'];
    }
}
