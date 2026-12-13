<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Security\ProductionGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ProductionGuardTest extends TestCase
{
    /** @return array{debug: bool, url: string, key: ?string, cookie_secure: ?bool} */
    private function safe(): array
    {
        return ['debug' => false, 'url' => 'https://app.example.test', 'key' => 'base64:abc', 'cookie_secure' => true];
    }

    public function test_a_safe_production_configuration_passes(): void
    {
        ProductionGuard::assertSafe(true, $this->safe());

        $this->addToAssertionCount(1);
    }

    public function test_non_production_environments_are_not_restricted(): void
    {
        ProductionGuard::assertSafe(false, ['debug' => true, 'url' => 'http://localhost', 'key' => null, 'cookie_secure' => false]);

        $this->addToAssertionCount(1);
    }

    /** @param array<string, mixed> $override */
    #[DataProvider('unsafeSettings')]
    public function test_unsafe_production_settings_are_rejected(array $override, string $expected): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($expected);

        ProductionGuard::assertSafe(true, [...$this->safe(), ...$override]);
    }

    /** @return array<string, array{0: array<string, mixed>, 1: string}> */
    public static function unsafeSettings(): array
    {
        return [
            'debug on' => [['debug' => true], 'APP_DEBUG'],
            'http url' => [['url' => 'http://app.example.test'], 'https://'],
            'no key' => [['key' => ''], 'APP_KEY'],
            'insecure cookie' => [['cookie_secure' => false], 'SESSION_SECURE_COOKIE'],
            'unset cookie flag' => [['cookie_secure' => null], 'SESSION_SECURE_COOKIE'],
        ];
    }
}
