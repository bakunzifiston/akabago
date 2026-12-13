<?php

declare(strict_types=1);

namespace Tests\Feature\Foundation;

use Illuminate\Support\Arr;
use Tests\TestCase;

/**
 * Keeps every interface language complete and consistent. A missing or mismatched key would
 * otherwise show a raw key such as "home.hero.title" to a visitor.
 */
final class TranslationParityTest extends TestCase
{
    /** @return list<string> */
    private function files(string $locale): array
    {
        return array_map(
            fn (string $path): string => basename($path, '.php'),
            glob(lang_path("{$locale}/*.php")) ?: [],
        );
    }

    /** @return array<string, string> */
    private function flatten(string $locale, string $file): array
    {
        return Arr::dot(require lang_path("{$locale}/{$file}.php"));
    }

    public function test_every_language_has_the_same_translation_files(): void
    {
        $en = $this->files('en');
        sort($en);

        foreach (config('akabago.languages.interface.supported') as $locale) {
            $files = $this->files($locale);
            sort($files);

            $this->assertSame($en, $files, "Translation files for [{$locale}] differ from English.");
        }
    }

    public function test_every_language_has_exactly_the_same_keys_as_english(): void
    {
        foreach ($this->files('en') as $file) {
            $english = array_keys($this->flatten('en', $file));

            foreach (config('akabago.languages.interface.supported') as $locale) {
                $keys = array_keys($this->flatten($locale, $file));

                $this->assertSame([], array_values(array_diff($english, $keys)), "[{$locale}] {$file}.php is missing keys.");
                $this->assertSame([], array_values(array_diff($keys, $english)), "[{$locale}] {$file}.php has extra keys.");
            }
        }
    }

    public function test_placeholders_match_between_languages(): void
    {
        foreach ($this->files('en') as $file) {
            foreach ($this->flatten('en', $file) as $key => $english) {
                foreach (config('akabago.languages.interface.supported') as $locale) {
                    $translated = $this->flatten($locale, $file)[$key] ?? '';

                    preg_match_all('/:[a-z_]+/', (string) $english, $a);
                    preg_match_all('/:[a-z_]+/', (string) $translated, $b);
                    sort($a[0]);
                    sort($b[0]);

                    $this->assertSame($a[0], $b[0], "[{$locale}] {$file}.{$key} placeholders differ from English.");
                }
            }
        }
    }

    public function test_no_translation_is_empty(): void
    {
        foreach ($this->files('en') as $file) {
            foreach (config('akabago.languages.interface.supported') as $locale) {
                foreach ($this->flatten($locale, $file) as $key => $value) {
                    $this->assertNotSame('', trim((string) $value), "[{$locale}] {$file}.{$key} is empty.");
                }
            }
        }
    }

    public function test_kinyarwanda_is_actually_translated_not_a_copy_of_english(): void
    {
        $allowedIdentical = ['site.brand', 'site.nav.menu', 'home.meaning.title', 'home.final.title', 'site.language.switch_to'];
        $copied = [];

        foreach ($this->files('en') as $file) {
            $rw = $this->flatten('rw', $file);

            foreach ($this->flatten('en', $file) as $key => $english) {
                if (($rw[$key] ?? null) === $english && ! in_array("{$file}.{$key}", $allowedIdentical, true)) {
                    $copied[] = "{$file}.{$key}";
                }
            }
        }

        $this->assertSame([], $copied, 'Kinyarwanda strings identical to English (untranslated?): '.implode(', ', $copied));
    }

    public function test_kinyarwanda_draft_is_flagged_for_native_review(): void
    {
        foreach ($this->files('rw') as $file) {
            $this->assertStringContainsString(
                'NOT yet been reviewed by a native Kinyarwanda speaker',
                (string) file_get_contents(lang_path("rw/{$file}.php")),
                "lang/rw/{$file}.php must keep its review warning until a native speaker has approved it.",
            );
        }
    }
}
