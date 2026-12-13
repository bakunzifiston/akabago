<?php

declare(strict_types=1);

namespace Tests\Feature\Foundation;

use Tests\TestCase;

final class SecurityHeadersTest extends TestCase
{
    public function test_web_responses_carry_baseline_security_headers(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin')
            ->assertHeader('Permissions-Policy');
    }

    public function test_hsts_is_only_sent_over_https(): void
    {
        $this->get('/en')->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/en')->assertHeader('Strict-Transport-Security');
    }

    public function test_redirects_also_carry_headers(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_session_cookie_is_http_only_and_same_site(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }

    public function test_the_application_key_is_set(): void
    {
        $this->assertNotEmpty(config('app.key'));
    }
}
