<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Seeds REFERENCE data only: records every environment needs, including production
 * (roles, language registry, rating scales... added in later phases).
 *
 * It must NEVER create fake people or demo records. Those belong in DevelopmentSeeder,
 * which is run explicitly and refuses to run in production.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(LanguageReferenceSeeder::class);
        $this->call(ConsentReferenceSeeder::class);
    }
}
