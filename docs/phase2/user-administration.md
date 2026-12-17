# Platform user administration

Screen: **People** (`/app/users`), for Super Administrators and Platform Administrators only (Content Administrators, school staff and guardians get a 403; re-checked inside the component on every request).

## What it does

- Search accounts by name or email, filter by status, 20 per page.
- Shows account facts only: name, email, status, staff roles (platform and school), whether an authenticator is set up. **Nothing about children, guardianship or consent.**
- **Suspend:** the account cannot sign in, its remember token is rotated, stored sessions are deleted, and the new `EnsureAccountIsActive` middleware signs out any session still open on its next request (whatever the session driver). Nothing is deleted.
- **Reactivate:** the person signs in again with their existing password and authenticator.
- **Clear authenticator:** for a lost phone. The person is signed out everywhere and must set up a new authenticator at next sign-in. The console command `akabago:reset-two-factor` uses the same action.

## Rules (tested: `tests/Feature/Auth/UserAdministrationTest.php`)

| Rule | Why |
|------|-----|
| Every change needs the administrator's **own password again**, a **reason from a fixed list** and is throttled (5 password attempts a minute). | A hijacked open session cannot quietly lock people out or strip their authenticator |
| Nobody can act on their own account here. | No self-lock-out, no self-service backdoor |
| Accounts holding a Super/Platform Administrator role can only be acted on by a **Super Administrator**. | A platform administrator cannot suspend the people above them |
| A suspended administrator has no rights. | Suspension takes effect on the actor too |
| The last active Super Administrator cannot be suspended. | No total lock-out (defence in depth: also unreachable via the screen because only another Super Administrator can act on one) |
| The audit entry (`user.suspended`, `user.reactivated`, `two_factor.reset`) stores ids and the reason **code** only; never names, emails or free text. | The audit log holds no personal data |

## Not done

- Granting or revoking **platform roles** from the web: the console (`akabago:create-admin`) is still the only way, deliberately, so a hijacked web session can never mint administrators.
- Permanent deletion of an account (erasure of a staff member's data) and reassigning their work.
- Editing a person's name or email.
- A sign-in history / session list per user.
- Kinyarwanda text is a draft awaiting native review.

## Role dashboards

The portal home (`/app`) now builds panels from the person's own scope (`Portal/Services/DashboardPanels.php`, tested in `tests/Feature/Auth/DashboardTest.php`). A person holding several roles sees every panel that applies.

| Role | Panel |
|------|-------|
| Guardian | Their own children (open, learn together). Never anyone else's. |
| Teacher | Their currently assigned classes with a learner **count** and a link to the class list. No names, no attempt data. |
| School administrator / platform staff in a school | Class, teacher, enrolled and waiting-invitation counts, plus a 5-step setup checklist that ticks only when the real record exists. |
| Content administrator | Counts of content waiting for review, drafts and published; activity drafts and published. |
| Platform staff | Active schools, active accounts, suspended accounts; shortcuts to Schools and People. |
| Anyone without an authenticator | A nudge to set one up. |

Every figure is a plain count of real records, never an estimate. A person with no access sees an honest empty state. The old "features are not available yet" line was removed because it was no longer true.

## Audit log viewer

Screen: **Audit log** (`/app/audit`), Super Administrators and Platform Administrators only (tested: school staff, content administrators and guardians get a 403).

- Read-only. There is no write path on the page, and the model refuses updates and deletes.
- Newest first, 50 per page. Filters: action, school, person (name, email or numeric id), learner id (number only: the log never holds a child's name), and a date range in the display timezone.
- Shows who, what, when, school, subject and the sanitised `changes` (ids and codes). IP hash and user agent are stored but deliberately **not shown**.
- Everything is printed escaped; hostile filter values are ignored (tested, including in a real browser).
- **Opening the page is itself audited** (`audit.viewed`).

Not done: export to CSV, free-text search inside `changes`, retention and archiving of old entries, and database-level protection (the production database user should lack UPDATE/DELETE on `audit_logs`, see `security.md`). Kinyarwanda text is a draft.

Tests: `tests/Feature/Auth/AuditLogPageTest.php` (6). Browser: `scripts/e2e-audit.mjs` (7 checks).
