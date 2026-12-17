<?php

declare(strict_types=1);

namespace Tests\Feature\Foundation;

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ContentSecurityPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_carries_a_strict_policy_without_unsafe_directives(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['/en', '/login', '/app'] as $url) {
            $csp = (string) $this->get($url)->headers->get('Content-Security-Policy');

            $this->assertStringContainsString("default-src 'self'", $csp, $url);
            $this->assertStringContainsString("object-src 'none'", $csp, $url);
            $this->assertStringContainsString("frame-ancestors 'none'", $csp, $url);
            $this->assertStringContainsString("form-action 'self'", $csp, $url);
            $this->assertStringNotContainsString('unsafe-inline', $csp, $url);
            $this->assertStringNotContainsString('unsafe-eval', $csp, $url);
            $this->assertDoesNotMatchRegularExpression('#https?://#', $csp, "{$url}: no external hosts are allowed.");
        }
    }

    public function test_the_nonce_changes_per_request_and_matches_the_scripts_on_the_page(): void
    {
        $this->actingAs(User::factory()->create());

        $first = $this->get('/app');
        $second = $this->get('/app');

        preg_match("/'nonce-([^']+)'/", (string) $first->headers->get('Content-Security-Policy'), $a);
        preg_match("/'nonce-([^']+)'/", (string) $second->headers->get('Content-Security-Policy'), $b);

        $this->assertNotEmpty($a[1]);
        $this->assertNotSame($a[1], $b[1]);
        $this->assertStringContainsString('nonce="'.$a[1].'"', (string) $first->getContent());
        $this->assertStringNotContainsString('nonce="'.$a[1].'"', (string) $second->getContent());
    }

    public function test_no_view_uses_inline_handlers_or_inline_scripts_that_the_policy_would_block(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($files as $file) {
            if (! str_ends_with((string) $file, '.blade.php')) {
                continue;
            }
            // Email templates are not web pages: mail clients ignore (and require) inline styles, and the
            // page policy never applies to them.
            if (str_contains((string) $file, DIRECTORY_SEPARATOR.'vendor'.DIRECTORY_SEPARATOR.'mail'.DIRECTORY_SEPARATOR)) {
                continue;
            }
            $src = (string) file_get_contents((string) $file);
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+\s*=\s*["\']/i', $src, "{$file}: inline event handler");
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*(src=|nonce=))/i', $src, "{$file}: inline script without nonce");
            $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=\s*["\']/i', $src, "{$file}: inline style attribute");
        }
    }
}
