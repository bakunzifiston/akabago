# AkabaGO

*Little Steps. Big Discoveries. Brighter Futures.*

AkabaGO is a connected early-learning platform that helps nursery and lower-primary children in Rwanda build foundational literacy and numeracy. It connects children (through adult-managed learner profiles), parents, teachers, schools and content administrators, with both digital and printable learning.

**Status: working software, not yet live, never used with real children.** Built and tested: the public website (redesigned, bilingual, illustrated, with the official palette); sign-in with two-factor authentication for staff; school tenancy with isolation tests; academic years, classes, staff management and teacher assignment; the guardian journey (invitation, consent, child profile, correcting details, data export, withdrawal, deletion); role-specific home pages; platform user administration (suspend, reactivate, clear authenticator); queued, encrypted, translated email; the curriculum machinery (versioned frameworks, strict CSV import, two-person review; **the system ships with no curriculum**); learning content with a hardened upload pipeline and a ClamAV antivirus seam; and activities with a PIN-guarded learner mode and stored attempts. **Registering real children is blocked in production until counsel approves a privacy notice** (`docs/phase2/legal-review.md`). **Not built:** teacher progress reports (waiting on a legal decision), class join codes, additional caregivers, printable kits, offline support, bounce handling, and a chosen email provider and hosting region. Activity audio playback and real devices were not browser-tested. The website says what is planned.

## Stack

| | |
|---|---|
| Backend | Laravel 13, PHP 8.4 (8.3+ supported) |
| Database | MySQL 8.4 LTS (the only supported engine, in every environment) |
| UI | Blade + Livewire 4, Tailwind CSS 4, Vite 8 |
| Architecture | Modular monolith (`app/Modules/*`, shared code in `app/Support`) |
| Tests | PHPUnit 12, Livewire test helpers, Larastan (PHPStan) level 6, Laravel Pint |

## Run it locally

You need PHP 8.4 with the usual Laravel extensions (`mbstring`, `intl`, `pdo_mysql`, `bcmath`, `fileinfo`, `sodium`, …), Composer 2, Node 22+, and **MySQL 8.4** on `127.0.0.1`.

### 1. Install dependencies

```bash
composer install
npm install
cp -n .env.example .env
php artisan key:generate
```

`cp -n` never overwrites an existing `.env`. **Do not run a plain `cp .env.example .env` on a project that already works.** It replaces `.env` and erases your `APP_KEY` and database password.

The database password is generated for you in step 2 (`scripts/dev-mysql.sh setup` fills in an empty `DB_PASSWORD`). If you use your own MySQL (option B), set `DB_PASSWORD` yourself, using letters and digits only, because Laravel's `.env` parser mishandles quotes and backslashes in unquoted values.

If the app is already set up, you do not need step 1 again.

### 2. MySQL 8.4

Pick one option.

**A. Helper script (no Docker; macOS Intel binary by default)**

```bash
scripts/dev-mysql.sh install
scripts/dev-mysql.sh start
scripts/dev-mysql.sh setup
```

- `install` downloads MySQL 8.4 to `~/.local/akabago-mysql` and initialises it.
- `start` listens on `127.0.0.1:3307` only. Port 3307 avoids clashing with another MySQL on 3306, and `.env.example` already matches.
- `setup` creates the databases `akabago` and `akabago_test`, creates `.env` if it is missing, generates `DB_PASSWORD` if it is empty, and creates the app user or **resets its password to the one in `.env`**. It is safe to run any number of times.
- Stop the server with `scripts/dev-mysql.sh stop`.

For other platforms set `AKABAGO_MYSQL_PLATFORM` to the matching archive name from the MySQL 8.4 download page, for example `macos15-arm64`.

**B. Your own MySQL 8.4** (Docker, Homebrew, a server): create two databases, `akabago` and `akabago_test`, and a user with all privileges on both. Then set `DB_HOST`, `DB_PORT`, `DB_USERNAME` and `DB_PASSWORD` in `.env`. The Docker route has not been exercised in this repository's setup.

The test suite **refuses to run** against any database whose name does not end in `_test`.

### 3. Migrate, build, run

```bash
php artisan migrate
npm run build
php artisan serve --port=8765
```

Optional: load clearly labelled DEMO schools, staff and classes (local and testing environments only; the seeder refuses to run anywhere else):

```bash
php artisan db:seed --class=DevelopmentSeeder
```

To try the guardian journey: `php artisan akabago:dev-invite "DEMO Class One-A" --email=parent@example.test` prints an invitation link (local only; the email itself is queued, so run `php artisan queue:work` to have it written to the log, or set a real mailer and verify it with `php artisan akabago:mail-test`; see `docs/phase2/email-delivery.md`). Then sign in at `/login` with `admin-one@example.test`, `teacher-one@example.test` or `platform@example.test` (password `demo-password-123`). Create a real administrator with `php artisan akabago:create-admin you@yourdomain.rw --name="Your Name"`, which prints a one-time link instead of a password.

Then open http://127.0.0.1:8765 . You are redirected to `/en` or `/rw`. Use `npm run dev` instead of `npm run build` for hot reload. A developer-only style guide is at `/en/design-system` (local and testing environments only).

## Quality gates

```bash
composer check
```

runs all of these in order. You can also run them one at a time:

```bash
composer lint
composer analyse
composer test
npm run build
```

| Command | What it does |
|---------|--------------|
| `composer lint` | Pint, style check only. `composer lint:fix` applies fixes |
| `composer analyse` | Larastan / PHPStan level 6 |
| `composer test` | PHPUnit on MySQL 8.4 (Unit, Feature and Architecture suites) |
| `npm run build` | Production frontend build |

> **zsh tip:** do not paste a command with a trailing `# comment` into an interactive zsh unless `setopt interactivecomments` is on. zsh passes the comment to the command as arguments (for example Pint then reports `The path "#" is not readable`).

CI (`.github/workflows/ci.yml`) runs the same gates, plus `composer audit`, against a `mysql:8.4` service container, and audits dependencies again every Monday. It has **not yet run on GitHub** (no remote yet), but the same steps were rehearsed from a clean copy of the committed files (fresh `composer install`, `npm ci`, `.env.example`, empty `public/build`): all green.

Browser checks (need a running app and Google Chrome; not part of CI): `scripts/e2e-*.mjs`. Examples: `node scripts/e2e-landing.mjs` (public site, 58 checks), `E2E_WIDTH=390 node scripts/e2e-mobile.mjs` (every signed-in screen on a phone), `scripts/e2e-staff.mjs`, `scripts/e2e-users.mjs`. They use the fictional demo data and must never be pointed at production.

## Where things are

```
app/Modules/<Module>/      one folder per product module (Phase 1: Public)
app/Support/               shared infrastructure (locale, security, http). Never depends on modules
config/akabago.php         product settings (the four language concepts live here)
lang/{en,rw}/              interface translations (Kinyarwanda is a DRAFT pending native review)
resources/views/components reusable Blade components (the design system)
tests/{Unit,Feature,Architecture}
docs/phase0/               architecture, database design, security, curriculum, roadmap
docs/phase1/               Phase 1 decisions, design system, security, limitations
docs/phase2/               Phase 2A/2B reports, security status and the legal-review brief
docs/phase3/               Phase 3A/3B/3C reports, curriculum CSV format and a fictional example
scripts/dev-mysql.sh       optional local MySQL 8.4 helper
```

## Troubleshooting

| Symptom | Cause and fix |
|---------|---------------|
| `Access denied for user 'akabago'... (using password: NO)` | `DB_PASSWORD` in `.env` is empty, usually because `.env` was overwritten by a second `cp .env.example .env`. Run `scripts/dev-mysql.sh setup` (it generates and saves a password), then `php artisan key:generate` and `php artisan config:clear` |
| `Access denied ... (using password: YES)` | `.env` and the MySQL user disagree. Run `scripts/dev-mysql.sh setup` to reset the user's password to the one in `.env` |
| `No application encryption key has been specified` | Run `php artisan key:generate` (it is erased if `.env` is re-copied) |
| `Failed to listen on 127.0.0.1:8000 (Address already in use)` | Another program uses that port. Use `php artisan serve --port=8765` |
| MySQL "Address already in use" on start | Something else uses the port. Set `AKABAGO_MYSQL_PORT` and update `DB_PORT` |
| Tests say "Refusing to run tests against database" | The test database name must end in `_test`. Do not point tests at `akabago` |
| Page looks unstyled | Run `npm run build` (or `npm run dev`) |

## Important rules

- **No real or personal data** in any development or test environment. Use factories and seeders only. Development seed data must never be deployed to production.
- **Interface language, content language, language of instruction and audio language are four separate concepts.** See `docs/phase1/localization.md`.
- **No invented curriculum codes, standards or language policies.** See `docs/phase0/04-curriculum-and-ux.md`.
- **Do not claim a feature before it is implemented and tested.** Offline support, for example, does not exist yet.
- Read `docs/phase1/limitations.md` before relying on anything.
# akabago
