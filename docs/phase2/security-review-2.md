# Security review 2 (after staff, user administration, email, antivirus, notifications, caregivers)

Scope: everything added since the first review: routes, Livewire components and actions, mail, uploads, headers, configuration. Method: enumerate every route and its middleware; read every Livewire component for properties the browser can change and for authorisation on **every** call (not just on first load); grep for raw SQL, raw HTML output, mass assignment and logging; check what leaves in email, notifications and exports; then fix and add a regression test for each finding. This is an internal review by the developer, **not** an independent penetration test.

## Findings and fixes

| # | Finding | Severity | Fix | Test |
|---|---------|----------|-----|------|
| 1 | `ClassRosterPage::$classId` could be changed by the browser, and authorisation ran only on the first load: a teacher could point the page at another class in the same school and list its roster | **High** | Property locked, `view` authorised on every render | `HardeningTest` |
| 2 | Links in emails (password reset, invitations) were built from the request's Host header (host-header poisoning) | **High** | Production forces the configured `APP_URL`; only that exact hostname is trusted. **While testing the fix I found my first version of the trusted-host pattern was unanchored** (`evil-akabago.example.attacker.com` would have matched); it is now anchored and escaped, with four forged hosts in the test | `HardeningTest` |
| 3 | Laravel's built-in file-serving routes (`GET/PUT /storage/{path}`) were enabled on the private disk. Unsigned requests were refused, but nothing needs them | Medium (defence in depth) | `serve => false` | `HardeningTest` |
| 4 | The shared Livewire endpoint had no flood limit | Medium | 300 requests a minute per signed-in person (per address for visitors); sensitive actions keep their own stricter limits | `HardeningTest` |
| 5 | Staff invitations (each sends an email and reveals whether an address has an account) were unlimited | Medium | 30 per administrator per hour | `HardeningTest` |
| 6 | `StaffPage` role dropdown: a tampered value caused a server error (`ValueError`) | Low | Validated, returns a field error | `HardeningTest` |
| 7 | `UsersPage` `targetId`/`pending` were browser-settable (every action re-validated them, so no exploit) | Low | Locked | `HardeningTest` |
| 8 | Livewire temporary uploads accepted anything up to 12 MB | Low | Limit 5 MB (our largest accepted file), 30 per minute; real type checks stay in `MediaStorage` | existing media tests |
| 9 | Signed-in pages had no explicit no-cache rule | Low | `no-store, private` for signed-in responses that set no caching of their own (Laravel already did this for session pages; the rule makes it explicit) | `HardeningTest` |
| 10 | Dependencies with known advisories (Symfony HTTP layer, Guzzle) | High | Updated within allowed ranges; `composer audit` clean; weekly audit in CI | CI rehearsal |

## Checked and found sound

- **No raw SQL** takes user input (all `whereRaw`/`selectRaw` are constants). `LIKE` searches escape wildcards.
- **No unescaped HTML output** except Fortify's server-generated QR code.
- **No mass assignment** from request data; actions pass explicit arrays.
- **Every public route** is intended: the home page, language switch, the two invitation links (throttled 30 a minute, token compared by hash, only open invitations returned), health check.
- **Livewire:** identifiers are locked; every action re-authorises through a policy, a scoped query or an explicit guard. Cross-school ids are "not found".
- **Secrets in email and queue:** reset links, staff invitations and caregiver invitations are encrypted in the queue; invitation addresses are encrypted at rest and erased on close.
- **No child data** in emails, notifications or the audit log (tests assert the child's name is absent).
- **Enumeration:** the forgot-password page answers identically for known and unknown addresses. Two screens *do* reveal whether an address has an account, deliberately and only to authorised, rate-limited staff: adding staff (school administrators) and inviting a caregiver who already has access (guardians of that child).

## Open items (not fixed here)

- **No CSP violation reporting** and the policy was never exercised behind the real production host or CDN.
- **No independent penetration test**; no automated DAST in CI.
- **Mail failures** log through Laravel's reporter, which can include a recipient address in the exception text; keep logs access-controlled and short-lived, or add a scrubber.
- **Database-level protection of the audit log** (deny UPDATE/DELETE to the application's database user) is a hosting step.
- **Rate limits are per process cache.** In production use a shared cache (Redis) so limits hold across servers.
- **Two-factor** is enforced for staff but optional for guardians (nudged on the dashboard).
- **Account recovery for staff** depends on console commands run by an operator; no web path (deliberate).
