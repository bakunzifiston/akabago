<?php

declare(strict_types=1);

namespace App\Support\Security;

use RuntimeException;

/**
 * Refuses to boot an unsafe production configuration.
 *
 * A debug page in production can leak secrets and stack traces, and an HTTP-only
 * production URL would send session cookies in clear text. Failing loudly at boot
 * is safer than relying on someone remembering a checklist.
 */
final class ProductionGuard
{
    /**
     * @param  array{debug: bool, url: string, key: ?string, cookie_secure: ?bool}  $settings
     *
     * @throws RuntimeException
     */
    public static function assertSafe(bool $isProduction, array $settings): void
    {
        if (! $isProduction) {
            return;
        }

        $problems = [];

        if ($settings['debug']) {
            $problems[] = 'APP_DEBUG must be false in production.';
        }

        if (! str_starts_with($settings['url'], 'https://')) {
            $problems[] = 'APP_URL must use https:// in production.';
        }

        if ($settings['key'] === null || $settings['key'] === '') {
            $problems[] = 'APP_KEY must be set in production.';
        }

        if ($settings['cookie_secure'] !== true) {
            $problems[] = 'SESSION_SECURE_COOKIE must be true in production.';
        }

        if ($problems !== []) {
            throw new RuntimeException('Unsafe production configuration: '.implode(' ', $problems));
        }
    }
}
