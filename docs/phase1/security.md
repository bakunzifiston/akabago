# Security (Phase 1)

Phase 1 stores **no personal data** and has **no accounts**, so many protections are foundations rather than finished controls. This file is explicit about which is which.

## Implemented and tested

| Control | Where | Tested by |
|---------|-------|-----------|
| Security headers on every web response: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Cross-Origin-Opener-Policy: same-origin`, restrictive `Permissions-Policy` (camera, microphone, geolocation, payment, USB denied). HSTS when the request is HTTPS | `App\Support\Http\SecurityHeaders` | `SecurityHeadersTest` |
| Fail-closed production configuration: refuses to boot with debug on, non-HTTPS `APP_URL`, missing key or non-secure session cookie | `App\Support\Security\ProductionGuard` via `AppServiceProvider` | `ProductionGuardTest` (all unsafe cases) |
| Production-only hardening: HTTPS forced, `migrate:fresh` / `db:wipe` blocked (`DB::prohibitDestructiveCommands`) | `AppServiceProvider` | Behaviour is environment-gated. Guard logic unit-tested. **The production-only branches have not been executed in a production environment** |
| Sessions in the database, encrypted payload, `HttpOnly`, `SameSite=Lax`, secure flag configurable | `.env.example`, `config/session.php` | `SecurityHeadersTest` (cookie flags) |
| Secrets stay out of Git: `.env` ignored, `.env.example` has no real values. The dev DB user has privileges only on the two AkabaGO databases and the server listens on `127.0.0.1` | `.gitignore`, `scripts/dev-mysql.sh` | Manual check (`git check-ignore .env`) |
| Tests cannot damage development data: MySQL test DB is forced and must end in `_test` | `phpunit.xml`, `tests/TestCase.php` | Exercised on every test run |
| Strict Eloquent in non-production (lazy-loading, silent attribute loss, missing attributes throw) | `AppServiceProvider` | Active in test runs |
| Dependency audits clean at time of writing (`composer audit`, `npm audit`) | CI step `composer audit` | Run manually |
| Developer style guide is not routed outside `local` and `testing` | `app/Modules/Public/routes.php` | Available in tests. **Absence in production is by construction, not covered by a test** |
| Static architecture rules: strict types everywhere, no `$guarded = []`, no debug helpers, no inline role comparisons, module boundaries | `ModuleBoundariesTest` | Runs in CI |
| Locale input is allow-listed (route constraint, middleware, and Livewire state revalidated) | `SetInterfaceLocale`, `LearningJourney` | `LearningJourneyTest::test_a_tampered_locale…`, `HomePageTest` (unknown prefix 404) |
| Output is escaped by default (Blade) and no user-supplied HTML is rendered | Views | Review |

## Cookies

The public site sets a session cookie and a CSRF (`XSRF-TOKEN`) cookie on first visit. The session remembers the visitor's language choice. There is **no analytics, advertising or third-party tracking**, and no third-party requests at all (fonts are self-hosted). A cookie notice may still be required. That is a legal question to settle before launch.

## Known gaps (must be closed at the stated point)

| Gap | Close before |
|-----|--------------|
| ~~No Content-Security-Policy~~ **Done (Phase 3C+)**: per-request nonce, Livewire CSP-safe build, no `unsafe-inline`/`unsafe-eval`, no external hosts; tested in `ContentSecurityPolicyTest` and by the browser e2e scripts. Not yet tested: a production build behind a CDN, and violation reporting (no `report-to` endpoint). | Re-check whenever a view adds inline script/style or an external host (a test fails if it does) |
| **No authentication, authorisation or school isolation yet.** Designed in `docs/phase0/01` §5–6 and `03`. The cross-school leak test suite is built together with the first school-scoped model | Phase 2 (first model merge) |
| **No rate limiting** (nothing to abuse yet: no forms or logins) | Phase 2 (login, invitation, join-code endpoints) |
| **`TrustProxies` not configured** | First deployment behind a proxy or load balancer (otherwise HTTPS detection and client IPs are wrong) |
| No audit log, consent records, retention jobs, secure file uploads | Their phases (2 and 3), per `docs/phase0/03` |
| Backups, encryption at rest, hosting region, cross-border considerations | Hosting decision (open). Documented in `docs/phase0/05-delivery.md` §3 |
| `CI` workflow not yet executed on a real runner | First push to a remote |
| No penetration test or independent security review | Before pilot go-live (Phase 6 gate) |
| Cookie/consent notice and privacy policy text | Legal review, before public launch |

## Hosting, data and backups (architecture position, unchanged)

- Hosting region is **an open decision** pending infrastructure and legal review. Nothing in the code depends on a region. No production environment exists.
- Any environment before that decision uses **synthetic data only**.
- When chosen, the decision record must cover: where primary data and backups live, who can access them, encryption keys, cross-border transfer rules, exit/migration options, and restore tests.
- Development seed data must be clearly separated from production records and never deployed (see `database/seeders`, currently empty).
