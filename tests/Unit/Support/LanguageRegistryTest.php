<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Locale\LanguageRegistry;
use App\Support\Locale\LanguageRole;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

final class LanguageRegistryTest extends TestCase
{
    private function registry(): LanguageRegistry
    {
        return new LanguageRegistry([
            'native_names' => ['en' => 'English', 'rw' => 'Kinyarwanda'],
            'interface' => ['supported' => ['en', 'rw'], 'default' => 'rw'],
            'content' => ['supported' => [], 'default' => null],
        ]);
    }

    public function test_it_reports_codes_per_role(): void
    {
        $this->assertSame(['en', 'rw'], $this->registry()->codes(LanguageRole::Interface));
        $this->assertSame([], $this->registry()->codes(LanguageRole::Content));
        $this->assertSame([], $this->registry()->codes(LanguageRole::Audio), 'An unconfigured role is empty, not an error.');
    }

    public function test_default_must_be_a_supported_language(): void
    {
        $registry = new LanguageRegistry(['interface' => ['supported' => ['en', 'rw'], 'default' => 'fr']]);

        $this->assertSame('en', $registry->default(LanguageRole::Interface));
    }

    public function test_native_names_fall_back_to_the_code(): void
    {
        $this->assertSame('Kinyarwanda', $this->registry()->nativeName('rw'));
        $this->assertSame('sw', $this->registry()->nativeName('sw'));
    }

    public function test_negotiation_prefers_the_browser_language_over_the_default(): void
    {
        $request = Request::create('/', 'GET', server: ['HTTP_ACCEPT_LANGUAGE' => 'en-GB,en;q=0.8']);

        $this->assertSame('en', $this->registry()->negotiateInterface($request));
    }

    public function test_negotiation_uses_the_default_when_nothing_matches(): void
    {
        $request = Request::create('/', 'GET', server: ['HTTP_ACCEPT_LANGUAGE' => 'fr-FR']);

        $this->assertSame('rw', $this->registry()->negotiateInterface($request));
    }
}
