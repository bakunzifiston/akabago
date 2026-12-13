<?php

declare(strict_types=1);

namespace App\Support\Locale;

use Illuminate\Http\Request;

/**
 * Read-only access to the configured languages for each {@see LanguageRole}.
 *
 * Phase 1 only configures interface languages. For the other roles an empty list
 * means "not configured yet", never "fall back to a default language".
 */
final class LanguageRegistry
{
    /** @param array<string, mixed> $config The `akabago.languages` configuration array. */
    public function __construct(private readonly array $config) {}

    /** @return list<string> */
    public function codes(LanguageRole $role): array
    {
        /** @var list<string> */
        return array_values($this->config[$role->value]['supported'] ?? []);
    }

    public function default(LanguageRole $role): ?string
    {
        $default = $this->config[$role->value]['default'] ?? null;

        return is_string($default) && in_array($default, $this->codes($role), true)
            ? $default
            : ($this->codes($role)[0] ?? null);
    }

    public function supports(LanguageRole $role, string $code): bool
    {
        return in_array($code, $this->codes($role), true);
    }

    /** The language's name in that language, e.g. "Kinyarwanda". Falls back to the code. */
    public function nativeName(string $code): string
    {
        return $this->config['native_names'][$code] ?? $code;
    }

    /**
     * Choose an INTERFACE language for a visitor with no explicit choice in the URL:
     * remembered choice, then the browser's Accept-Language, then the configured default.
     */
    public function negotiateInterface(Request $request): string
    {
        $supported = $this->codes(LanguageRole::Interface);

        $remembered = $request->hasSession() ? $request->session()->get('interface_locale') : null;
        if (is_string($remembered) && in_array($remembered, $supported, true)) {
            return $remembered;
        }

        // Symfony's getPreferredLanguage() returns the FIRST supported language when nothing
        // matches, which would silently bypass the configured default. Match explicitly.
        foreach ($request->getLanguages() as $accepted) {
            $primary = strtolower(strtok(str_replace('_', '-', $accepted), '-') ?: '');

            if (in_array($primary, $supported, true)) {
                return $primary;
            }
        }

        return $this->default(LanguageRole::Interface) ?? 'en';
    }
}
