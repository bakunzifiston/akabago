<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Curriculum\Models\Language;
use Illuminate\Database\Seeder;

/**
 * The language registry. English and Kinyarwanda are INTERFACE languages (a product decision). No language
 * is enabled as a content, instruction or audio language: those are decisions for schools, content
 * administrators and counsel, and no policy is assumed here.
 */
class LanguageReferenceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['en' => 'English', 'rw' => 'Kinyarwanda'] as $code => $name) {
            Language::query()->firstOrCreate(['code' => $code], ['name_native' => $name, 'is_ui_language' => true]);
        }
    }
}
