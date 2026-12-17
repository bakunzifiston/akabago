<?php

declare(strict_types=1);

namespace App\Support\Http;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline security headers for every web response.
 *
 * Also sets a Content-Security-Policy: scripts and styles only from this site or with a per-request nonce
 * (Vite and Livewire pick the nonce up from Vite::cspNonce()); Livewire runs its CSP-safe build (config/livewire.php).
 * No inline event handlers or external hosts are used anywhere, so nothing needs 'unsafe-inline' or 'unsafe-eval'.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Content-Security-Policy' => $this->policy($nonce),
            // Deny powerful features until a feature genuinely needs them
            // (e.g. microphone for speaking activities in a later phase).
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
        ];

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        // Pages for signed-in people may hold a child's details: never keep them in a browser or shared cache, so the
        // Back button after signing out shows nothing. Responses that set their own caching (published media) keep it.
        if ($request->user() !== null && ! $response->headers->hasCacheControlDirective('max-age') && ! $response->headers->hasCacheControlDirective('no-store')) {
            $headers['Cache-Control'] = 'no-store, private';
            $response->headers->remove('Cache-Control');
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    private function policy(string $nonce): string
    {
        // In local development the Vite dev server serves assets from its own origin and needs a websocket.
        $dev = app()->environment('local') && is_file(public_path('hot'))
            ? ' '.trim((string) file_get_contents(public_path('hot'))).' ws://127.0.0.1:* ws://localhost:* ws://[::1]:*'
            : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'".$dev,
            "style-src 'self' 'nonce-{$nonce}'".$dev,
            "img-src 'self' data: blob:".$dev,
            "media-src 'self' blob:",
            "font-src 'self'".$dev,
            "connect-src 'self'".$dev,
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }
}
