<?php

declare(strict_types=1);

namespace Tests\Feature\Public;

use App\Support\Locale\LanguageRegistry;
use App\Support\Locale\LanguageRole;
use Tests\TestCase;

/**
 * Interface language, content language, language of instruction and audio language are four
 * different things. Changing one must never change another.
 */
final class LanguageSeparationTest extends TestCase
{
    public function test_only_interface_languages_are_configured_and_no_defaults_are_assumed_for_the_others(): void
    {
        $registry = app(LanguageRegistry::class);

        $this->assertSame(['en', 'rw'], $registry->codes(LanguageRole::Interface));

        foreach ([LanguageRole::Content, LanguageRole::Instruction, LanguageRole::Audio] as $role) {
            $this->assertSame([], $registry->codes($role), "{$role->value} languages must not be pre-configured");
            $this->assertNull($registry->default($role), "{$role->value} language must have no default");
        }
    }

    public function test_switching_the_interface_language_does_not_touch_other_language_settings(): void
    {
        $before = config('akabago.languages');

        $this->get('/rw')->assertOk();
        $this->get('/en')->assertOk();

        $this->assertSame($before['content'], config('akabago.languages.content'));
        $this->assertSame($before['instruction'], config('akabago.languages.instruction'));
        $this->assertSame($before['audio'], config('akabago.languages.audio'));
    }

    public function test_the_session_stores_only_the_interface_choice(): void
    {
        $this->get('/rw');

        $this->assertSame('rw', session('interface_locale'));
        $this->assertNull(session('content_locale'));
        $this->assertNull(session('instruction_locale'));
        $this->assertNull(session('audio_locale'));
    }

    public function test_an_interface_language_is_not_accepted_as_a_content_language(): void
    {
        $registry = app(LanguageRegistry::class);

        $this->assertTrue($registry->supports(LanguageRole::Interface, 'rw'));
        $this->assertFalse($registry->supports(LanguageRole::Content, 'rw'));
        $this->assertFalse($registry->supports(LanguageRole::Instruction, 'rw'));
    }
}
