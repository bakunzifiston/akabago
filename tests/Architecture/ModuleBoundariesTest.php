<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Enforces the modular-monolith rules from docs/phase0/01-technical-architecture.md and
 * docs/phase1/architecture.md. Pure static analysis of source files, no framework boot needed.
 */
final class ModuleBoundariesTest extends TestCase
{
    /**
     * Allowed dependencies between modules. A module may use itself, App\Support, and only the
     * modules listed here. Extend this map deliberately, in the same commit as the new module.
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED = [
        'Public' => [],
        'Identity' => [],
        'Curriculum' => ['Identity'],
        'Content' => ['Identity', 'Curriculum'],
        'Activities' => ['Identity', 'Content', 'Curriculum', 'People'],
        'Schools' => ['Identity', 'Curriculum'],
        'People' => ['Identity', 'Schools'],
        'Portal' => ['Identity', 'Schools', 'People', 'Curriculum', 'Content', 'Activities'],
    ];

    /** @return list<string> */
    private function phpFiles(string $dir): array
    {
        if (! is_dir($dir)) {
            return [];
        }

        $files = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }

    public function test_modules_only_depend_on_allowed_modules(): void
    {
        $base = dirname(__DIR__, 2).'/app/Modules';

        foreach (glob($base.'/*', GLOB_ONLYDIR) ?: [] as $moduleDir) {
            $module = basename($moduleDir);
            $this->assertArrayHasKey($module, self::ALLOWED, "Module [{$module}] must be declared in ModuleBoundariesTest::ALLOWED.");

            foreach ($this->phpFiles($moduleDir) as $file) {
                preg_match_all('/App\\\\Modules\\\\([A-Za-z]+)\\\\/', (string) file_get_contents($file), $found);

                foreach (array_unique($found[1]) as $dependency) {
                    if ($dependency === $module) {
                        continue;
                    }

                    $this->assertContains(
                        $dependency,
                        self::ALLOWED[$module] ?? [],
                        "Module [{$module}] must not depend on module [{$dependency}] ({$file}).",
                    );
                }
            }
        }
    }

    public function test_support_code_never_depends_on_modules(): void
    {
        foreach ($this->phpFiles(dirname(__DIR__, 2).'/app/Support') as $file) {
            $this->assertDoesNotMatchRegularExpression(
                '/App\\\\Modules\\\\/',
                (string) file_get_contents($file),
                "{$file}: Support is the lowest layer and must not know about modules.",
            );
        }
    }

    public function test_application_code_uses_strict_types(): void
    {
        foreach ($this->phpFiles(dirname(__DIR__, 2).'/app') as $file) {
            $this->assertStringContainsString('declare(strict_types=1);', (string) file_get_contents($file), "{$file} is missing strict_types.");
        }
    }

    public function test_models_never_disable_mass_assignment_protection(): void
    {
        foreach ($this->phpFiles(dirname(__DIR__, 2).'/app') as $file) {
            $this->assertDoesNotMatchRegularExpression(
                '/\$guarded\s*=\s*\[\s*\]/',
                (string) file_get_contents($file),
                "{$file}: use explicit \$fillable, never \$guarded = [].",
            );
        }
    }

    public function test_no_debug_helpers_are_left_in_application_code(): void
    {
        foreach ($this->phpFiles(dirname(__DIR__, 2).'/app') as $file) {
            $this->assertDoesNotMatchRegularExpression('/\b(dd|dump|ray|var_dump)\s*\(/', (string) file_get_contents($file), "{$file} contains a debug helper.");
        }
    }

    public function test_inline_role_checks_are_not_used_for_authorisation(): void
    {
        // Authorisation belongs in Policies (docs/phase0/03). Guards against shortcuts later.
        foreach ($this->phpFiles(dirname(__DIR__, 2).'/app') as $file) {
            $this->assertDoesNotMatchRegularExpression(
                '/->(role|is_admin|isAdmin)\s*(===|==|!==)/',
                (string) file_get_contents($file),
                "{$file}: do not compare roles inline. Use a Policy.",
            );
        }
    }
}
