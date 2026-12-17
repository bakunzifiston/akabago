# Phase 1: Architecture and Technical Decisions

Phase 1 delivered the foundation. This file records what was actually built, the final technical decisions, and where they amend the Phase 0 documents. Phase 0 files were **not edited**; amendments are recorded in [../phase0/07-phase1-amendments.md](../phase0/07-phase1-amendments.md).

## 1. Review of Phase 0: contradictions and gaps found

| # | Finding | Resolution |
|---|---------|-----------|
| 1 | Phase 0 said local dev would use Docker. Docker's daemon is not running on this machine and there is no `docker compose` | MySQL 8.4 is run from the official MySQL binary via `scripts/dev-mysql.sh`. Docker remains a valid alternative for other developers (not exercised here) |
| 2 | Phase 0 named Pest. Pest 4 conflicts with the skeleton's locked `symfony/process` 8 and PHPUnit 12.5, and Pest 5 needs PHPUnit 13 | **PHPUnit 12** (Laravel's default) with Livewire's test helpers. No capability lost for this project. Revisit if Pest supports the stack later |
| 3 | Phase 0 listed three language concepts. The product brief and your Phase 1 instruction list **four** (audio and pronunciation language is separate) | Four `LanguageRole` values: interface, content, instruction, audio |
| 4 | Phase 0 Q2 ("which interface languages launch?") was open | Resolved by your instruction: **English and Kinyarwanda**, extensible |
| 5 | Phase 0 planned Fortify, Spatie permissions, Sanctum, DomPDF, QR in the package table, but your Phase 1 task list contains no authentication or business modules | **Not installed.** Each is added in the phase that uses it. All were dry-run verified compatible with Laravel 13 (see §4) |
| 6 | Phase 0 planned `/{locale}`-prefixed public URLs but did not say how the interface language is remembered | Locale in the URL (SEO-friendly), remembered in the session so `/` returns a visitor to their last choice. Later, `users.locale` takes over for signed-in users |
| 7 | The brief's navigation lists pages (Why AkabaGO, Blog, Partner with Us, Log In) that are not built | The header links only to sections that exist on the home page. No dead links, no fake "Log in" |
| 8 | Skeleton ships `AGENTS.md`/`CLAUDE.md` files with automated setup instructions (including a remote shell installer) | **Not copied** into the repository. Not part of the product, and running an installer from a downloaded file is unnecessary |

## 2. Final technical decisions

| # | Decision | Reason |
|---|----------|--------|
| F1 | **Laravel 13.46, PHP 8.4, MySQL 8.4.11, Livewire 4.4.12, Tailwind 4.3, Vite 8** | Current supported versions. Laravel 12 security support ends 24 Feb 2027 |
| F2 | **Modular monolith** with `app/Modules/<Module>` (one `ServiceProvider` per module) and `app/Support` for shared infrastructure | Phase 0 D1. Enforced by `tests/Architecture/ModuleBoundariesTest` |
| F3 | **Module convention:** a module owns its routes (`routes.php`), controllers, Livewire components, policies, actions, models. Views stay in `resources/views` (grouped by module name), migrations stay central in `database/migrations`, translations in `lang/` | Central migrations avoid cross-module ordering bugs. Central views keep the design system in one place |
| F4 | **Dependency rule:** a module may use `App\Support` and only modules listed in `ModuleBoundariesTest::ALLOWED`. `App\Support` may never import a module | Prevents a tangle as 12+ modules appear. Adding a dependency is a deliberate, reviewed edit |
| F5 | **Locale-prefixed public routes** `/{locale}/…` limited by a route constraint to configured interface languages. Unknown prefixes are 404 | Search engines index each language. `hreflang` and `canonical` are emitted |
| F6 | **Progressive enhancement.** Pages work without JavaScript: the mobile menu is `<details>`, journey stages are real links (`?step=N`) that Livewire upgrades to in-place updates | Low-end devices and poor connectivity are the target audience |
| F7 | **Livewire only where it adds value.** One component (`LearningJourney`) in Phase 1. It stores its own interface locale, because Livewire update requests do not re-run route middleware | Verified in a real browser: in-place update, language preserved, no console errors |
| F8 | **Self-hosted font** (Nunito Variable via npm), no third-party CDN requests | Child/family privacy, speed, offline-readiness. The skeleton's external font CDN was removed |
| F9 | **CSP: done in Phase 3C** (per-request nonce, Livewire CSP-safe build, no `unsafe-inline`/`unsafe-eval`; see `app/Support/Http/SecurityHeaders.php` and `tests/Feature/Foundation/ContentSecurityPolicyTest.php`). Originally "No CSP yet". Still open: violation reporting endpoint, and checking behind the real production host/CDN | Resolved in code; production-host verification remains |
| F10 | **Fail-closed production guard** (`ProductionGuard`): the app refuses to boot in production with debug on, a non-HTTPS URL, no key, or insecure cookies | A checklist is forgotten. A boot failure is not |
| F11 | **Strict Eloquent in non-production** (`Model::shouldBeStrict`), destructive DB commands blocked in production | Catches N+1 and silent attribute loss early |
| F12 | **Tests run on MySQL 8.4 only**, with `force="true"` database settings and a `_test` name guard | Same engine as production. Cannot wipe the dev database |
| F13 | **Default MySQL port 3307** in the helper and `.env.example` | Port 3306 was already in use here. Avoids clashes |
| F14 | **Default skeleton migrations kept** (users, cache, jobs, sessions) | Needed for sessions/cache/queue. The `users` table is **not** the final design; Phase 2 replaces it before any data exists |

## 3. What exists after Phase 1

```
app/
├── Modules/Public/            routes, controllers, Livewire component, service provider
├── Providers/AppServiceProvider.php   production guard, strict models, singleton LanguageRegistry
└── Support/
    ├── Http/SecurityHeaders.php
    ├── Locale/{LanguageRole, LanguageRegistry, SetInterfaceLocale}.php
    └── Security/ProductionGuard.php
config/akabago.php             language roles, display timezone
lang/{en,rw}/{site,home}.php
resources/{css/app.css, js/app.js, views/{components,public}}
tests/{Unit,Feature,Architecture}
```

Routes: `/` (redirect), `/{locale}` (home), `/{locale}/design-system` (local/testing only), `/up` (health).

**How to add a module (Phase 2+):** create `app/Modules/<Name>/{<Name>ServiceProvider.php, routes.php, Http, Livewire, Actions, Models, Policies}`, register the provider in `bootstrap/providers.php`, add the module and its allowed dependencies to `ModuleBoundariesTest::ALLOWED`, and add its translation files for **both** languages (`TranslationParityTest` fails otherwise).

## 4. Packages and why

**Runtime (composer)**

| Package | Version | Why |
|---------|---------|-----|
| `laravel/framework` | 13.46.0 | Application framework |
| `livewire/livewire` | 4.4.12 | Interactive components (Phase 1: learning journey). Verified compatible: installs on Laravel 13, test helpers work, works in a real browser |
| `laravel/tinker` | 3.2.0 | Standard REPL for debugging (skeleton default) |

**Development (composer)**

| Package | Version | Why |
|---------|---------|-----|
| `phpunit/phpunit` | 12.5.48 | Test runner (skeleton default) |
| `larastan/larastan` | 3.16.0 | Static analysis (PHPStan with Laravel awareness), level 6 |
| `laravel/pint` | 1.32.3 | Code style |
| `mockery/mockery`, `fakerphp/faker`, `nunomaduro/collision` | 1.6.15 / 1.24.1 / 8.9.6 | Test doubles, fake data for factories, readable CLI errors (skeleton defaults) |
| `laravel/pail` | 1.3.0 | Live log tailing (skeleton default) |
| `laravel/pao` | 1.1.6 | Skeleton default that produces machine-readable test output |

**Frontend (npm)**: `tailwindcss` + `@tailwindcss/vite` 4.3.5 (styling), `vite` 8.4.2 + `laravel-vite-plugin` 3.2.1 (build), `@fontsource-variable/nunito` 5.3.1 (self-hosted font), `concurrently` (skeleton dev script). `@laravel/multiplex` is a skeleton optional dependency.

**Dry-run verified for later phases (not installed):** `laravel/fortify`, `laravel/sanctum` 4.5.0, `spatie/laravel-permission` 8.6.1, `barryvdh/laravel-dompdf` 3.1.2, `endroid/qr-code` 6.1.3 (6.3.0 needs PHP 8.5, so pin below it). Re-verify when each is actually installed.

`composer audit` and `npm audit`: no known vulnerabilities at the time of Phase 1.

## 5. Database

- Engine: MySQL **8.4.11** (official community binary), `utf8mb4` / `utf8mb4_0900_ai_ci`, InnoDB.
- Databases: `akabago` (development) and `akabago_test`, dedicated user `akabago` with privileges only on those two, server bound to `127.0.0.1:3307`.
- Migrations run: `0001_01_01_000000_create_users_table` (users, password_reset_tokens, sessions), `…_create_cache_table`, `…_create_jobs_table`. **No AkabaGO business tables exist yet.** The dev DB is not shared or deployed.
- The Phase 0 data model (`docs/phase0/02-database.md`) begins in Phase 2.
