# 01 Technical Architecture

Covers: architecture document, Laravel directory/module structure, tenant isolation, authentication workflow, dependency map.

## 1. Architecture at a glance

```
                          Browser (mobile-first)
         Blade pages + Livewire components + small vanilla-JS widgets (Chart.js, activity player)
                                      │  HTTPS
                                      ▼
┌───────────────────────────────────────────────────────────────────────────────┐
│                          Laravel 13 application (one deployable)              │
│                                                                               │
│  Route groups:  public (marketing) │ app (portals) │ content (CMS) │ api (sync)│
│                                                                               │
│  Modules (app/Modules/*):                                                     │
│   Identity · Schools · People · Curriculum · Content · Activities ·           │
│   Assessment · Progress · Kits · Notifications · Reporting ·                  │
│   Billing* · Rewards*                         (*later phases)                 │
│                                                                               │
│  Cross-cutting (app/Support):  Tenancy · Audit · Consent · Locale ·           │
│                                Media (secure uploads) · Pdf · Qr · Sync       │
└───────┬──────────────┬───────────────┬──────────────┬──────────────┬──────────┘
        ▼              ▼               ▼              ▼              ▼
    MySQL 8.4     Queue worker      Private file    Mail / SMS    Scheduler
   (system of      (PDF, imports,    storage        providers     (retention,
     record)       notifications)   (local→S3)                    reports, purge)
```

**Why this shape:** one codebase and one database make cross-module transactions (e.g. "record assessment → update progress → notify parent") simple and safe. Module boundaries are enforced by convention and tests, so a module can be extracted later if truly needed.

### Request model

| Surface | Mechanism | Why |
|---------|-----------|-----|
| Adult portals (parent, teacher, school, admin) | Blade layouts + **Livewire** full-page components, session auth | Server-rendered, accessible, low JS, good for forms and tables |
| Child learner mode | Blade shell + **vanilla JS activity player** that loads an activity's config as JSON and runs locally, posting attempt batches | Taps must be instant on low-end devices and later offline. Do not round-trip to the server per tap |
| Charts | Chart.js, initialised from Blade data attributes | As specified. Loaded only on pages that need it |
| Sync / PWA (Phase 8) | `routes/api.php` + Sanctum device tokens, idempotent endpoints | Keeps the web stack unchanged |
| Public site | Blade, full-page cached | SEO and speed |

## 2. Laravel directory and module structure

Standard Laravel skeleton plus a lightweight module convention.

```
app/
├── Modules/
│   ├── Identity/          users, auth screens, invitations, PIN, devices
│   │   ├── Models/  Actions/  Policies/  Http/  Livewire/  Events/  Listeners/  Data/
│   ├── Schools/           schools, academic years, terms, classes, memberships
│   ├── People/            teachers, guardians, learners, guardianships, enrolments
│   ├── Curriculum/        frameworks, levels, areas, outcomes, competencies, skills, topics
│   ├── Content/           media assets, content items, versions, packs, review workflow
│   ├── Activities/        activity types, activities, versions, attempts, assignments
│   ├── Assessment/        assessments, criteria, rating scales, sessions, results
│   ├── Progress/          derived skill/competency status, summaries
│   ├── Kits/              templates, generated kits, QR codes, PDF rendering
│   ├── Notifications/     channels, preferences, templates
│   ├── Reporting/         read-only query objects, exports, dashboards
│   ├── Billing/           (later) plans, subscriptions, invoices
│   └── Rewards/           (later) contributions, ledger, marketplace
├── Support/
│   ├── Tenancy/           CurrentSchool, BelongsToSchool trait, SchoolScope, middleware
│   ├── Audit/             AuditLogger, Auditable trait, sensitive-read logging
│   ├── Consent/           ConsentService, policy versions
│   ├── Media/             upload validator, scanner interface, signed URLs
│   ├── Pdf/               PdfRenderer interface, DomPdfRenderer
│   ├── Qr/                QrTokenService
│   ├── Sync/              ChangeFeed, IdempotencyGuard (Phase 8)
│   └── Locale/            SetLocale middleware, translation helpers
├── Providers/             one ServiceProvider per module (routes, policies, Livewire, events)
bootstrap/  config/  database/{migrations,seeders,factories}/
lang/{en,rw}/              UI strings, per module file (identity.php, schools.php, ...)
resources/
├── views/{layouts,components,public,portal,content,learner}/   Blade
├── css/app.css            Tailwind + design tokens
└── js/{app.js,activity-player/,charts/}
routes/{web.php,public.php,portal.php,content.php,api.php}
tests/{Unit,Feature,Isolation,Browser}/
docs/phase0/
```

Conventions:

- **Actions** (single-purpose classes, e.g. `EnrolLearner`, `PublishContentVersion`) hold business logic. Controllers and Livewire components stay thin. *Why:* testable, reusable from Livewire, jobs and the future API.
- **Migrations stay in the central `database/migrations`**, ordered by timestamp. *Why:* with 60+ tables and cross-module foreign keys, per-module migration folders create ordering bugs.
- **Dependency rule:** a module may depend on modules **below** it in §6, never above. Cross-module calls go through Actions/Contracts and Events, not by reaching into another module's internals. Enforced by an architecture test (Pest `arch()` or Deptrac).
- **Form validation** in Form Request or Livewire Form objects. **Authorisation** in Policies only, never inline `if ($user->role...)`.
- Models use `$guarded = []` **never**. Explicit `$fillable`.

## 3. Package set (to be verified against Laravel 13 at install)

| Purpose | Package | Notes |
|---------|---------|-------|
| UI | `livewire/livewire` ^4 (**subject to compatibility verification**) | Alpine ships with Livewire |
| Styling | Tailwind CSS 4 via Vite | Tokens as CSS variables |
| Auth | `laravel/fortify` | Login, reset, verification, 2FA |
| API tokens (Phase 8) | `laravel/sanctum` | Device-bound tokens |
| Roles | `spatie/laravel-permission` | Teams = school |
| PDF | `barryvdh/laravel-dompdf` | Behind `PdfRenderer` |
| QR | `endroid/qr-code` | PNG/SVG, no personal data inside |
| Charts | `chart.js` (npm) | Only on reporting pages |
| Testing | Pest + `pest-plugin-laravel`, `pest-plugin-livewire`, Playwright or Dusk | |
| Quality | Laravel Pint, Larastan, `deptrac` (or Pest arch) | CI gates |
| Dev env | Docker (Laravel Sail or compose) running a **pinned MySQL 8.4 LTS image**. The same major version is used in CI, staging and production | MySQL is not installed on the developer machine today. No version drift between environments |
| Observability | Laravel Telescope (dev only), Sentry (prod) | |

Deliberately **not** included: Inertia/Vue/React, Filament/Nova (a custom admin keeps the design system consistent and avoids another UI paradigm), nwidart modules, Redis (initially), Scout/Elasticsearch.

## 4. Languages: three separate concepts

The word "language" means three different things in this system. They are modelled **separately** and must never share a field, setting or code path.

| Concept | Meaning | Belongs to | Stored in | Changes when |
|---------|---------|-----------|-----------|--------------|
| **Interface language** | Language of menus, buttons, messages and notices shown to an **adult user** | The user | `users.locale` (+ session, `Accept-Language` fallback) | The user switches language |
| **Content language** | Language of **learning content and audio** presented to, or used with, a learner (activity text, instruction audio, printable cards, assessment prompts) | The learner's *content preference* (set by an authorised adult), the *activity or content version*, the *kit* | `learners.content_language_id` (preference), translation rows per content version, `activity_attempts.content_language_id`, `assessment_sessions.assessment_language_id`, `generated_kits.locale` | A guardian or teacher selects different content for the child |
| **Language of instruction** | The language(s) in which a class is **taught**, as recorded by the school | The school class (optionally per learning area) | `language_of_instruction_settings` (02 §6) | The school changes how a class is taught |

Rules:

1. **No default policy is built in.** The system does not assume which language is taught in which grade. A school admin records the setting and may add a note and a source reference. Until set, it is "not specified" and nothing is inferred from grade level. (D16, Q11.)
2. **Interface ≠ content.** An adult may use the English interface while the child works in Kinyarwanda content, or the reverse. Switching the interface never changes a learner's content.
3. **Content ≠ instruction.** The content language preference is a convenience for what the child sees and hears. It is not a statement of the school's instructional language, and the recommendation engine may *use* the class's instruction setting as one input but never overwrites either.
4. **Reports** show the language an assessment was conducted in, so progress is interpreted in context.
5. **Home language** (what the family speaks) is a possible optional field, withheld until counsel decides (Q12), because it is personal information about a child.

Implementation notes:

- UI strings: `lang/<code>/*.php`, one file per module, no hardcoded text in Blade. The set of supported interface languages comes from the `languages` table (`is_ui_language`) and config. **Which ones launch is a product decision (Q2).**
- Locale resolution for the interface: authenticated user's `locale` → session → `Accept-Language` → application default (configured, not assumed).
- Dates, numbers and plural rules via Laravel localisation. Plural rules for any language added are configured explicitly and reviewed by a native speaker.
- Content translations are database rows with a `review_status` (02 §7). A missing translation falls back to a configured fallback language and is flagged in the CMS. A learner is **never** silently shown an unreviewed translation unless the school allows it.
- Marketing-site URLs are locale-prefixed (`/{code}/…`) for SEO, driven by the interface-language list.

## 5. School and tenant isolation strategy

**Model:** shared database, shared schema. A *school* is the tenant boundary for school-owned data (classes, memberships, assignments, assessments authored by the school, school-private content). Learners and parents are **not** school-owned. They connect to schools through enrolments.

> **Provisional enrolments are not learners.** A `provisional_enrollment` (§6, flow 3) belongs to a school and class, holds no identifiable child information, and is invisible to every learner-access path below. Only an **active learner profile**, created after guardian authorisation and consent, is reachable through the paths below.

### Three access paths to a learner

| Path | Who | Rule |
|------|-----|------|
| Guardianship | Parent/caregiver | Active `guardianships` row; permission flags (`can_view_progress`, `can_manage_profile`, `can_consent`) decide what they may do |
| Class assignment | Teacher | Learner has an **active enrolment** in a class where the teacher has an **active assignment** (dates within range) |
| School | School Administrator | Learner has an active enrolment in a class of a school where the user is an active `school_admin` member |
| Global | Super / Platform Admin | Policy-gated, every read of a learner record is audit-logged. Content Admin has **no** learner access |

### Enforcement in five layers (defence in depth)

1. **Global scopes.** Models with a `school_id` use `BelongsToSchool` + `SchoolScope`. The scope filters by `CurrentSchool` (set by middleware from the session's active school). A school user with no active school gets an empty result, not an unscoped one (fail closed). Global roles can opt out explicitly via `withoutSchoolScope()` inside audited code paths only.
2. **A single learner-visibility query.** `Learner::visibleTo(User $user)` implements the four paths above. Every list and lookup of learners must use it, never raw `Learner::find()`. An architecture test forbids `Learner::query()` outside this scope and a short allow-list.
3. **Policies.** Each model has a Policy (`view`, `update`, …) that re-checks the relationship, so route-model binding with a guessed ID fails with 403/404. Route binding uses `public_id` (ULID), not the integer ID.
4. **Database integrity.** `learner_enrollments` carries `school_id` with a **composite foreign key** `(school_class_id, school_id) → school_classes(id, school_id)`, so an enrolment cannot point at a class of a different school. Same pattern on class–teacher assignments and assignment targets. Referenced membership rows must be of the same school.
5. **Automated leak tests.** A mandatory `tests/Isolation` suite creates two schools, two families and a shared-child case, then asserts that every route/Livewire component returns 403/404/empty for every foreign actor. New models must register in the suite or CI fails.

**Why not database-per-school?** A parent with children in two schools, shared curriculum, the shared content library and platform admins all need cross-tenant reads. Per-tenant databases would require cross-database joins or duplication, and multiply migrations and backups. The layered approach above gives strong isolation with one schema.

**Why not row-level security in MySQL?** MySQL has no native RLS. Views-per-tenant are brittle. Layers 1–5 compensate. Direct SQL access is restricted to operations staff, with all production reads logged.

### Active school context

A user with memberships in several schools chooses an active school (stored in session, validated against memberships on every request). Parents have no active school. They see their children, who may span schools, and each child's schools are shown per child.

## 6. Authentication and account workflow

Library: **Fortify** + our own Livewire screens. Web uses database-backed sessions. Sanctum tokens arrive in Phase 8 for installed PWAs.

### Account creation

| Role | How created | Verification |
|------|-------------|-------------|
| Super Administrator | CLI command only (`akabago:create-super-admin`). Never via UI | Email + **mandatory 2FA** |
| Platform / Content Administrator | Invited by a Super/Platform Admin | Email + **mandatory 2FA** |
| School Administrator | Invited by Platform Admin (when onboarding a school) or an existing School Admin | Email verification. 2FA strongly encouraged, enforceable per school |
| Teacher | Invited by School Admin (email or phone) | Email/phone verification. 2FA optional |
| Parent / caregiver | **Self-registration** (email, later phone OTP), or via invitation from a school (provisional enrolment) or another guardian | Email verification before adding a child or accepting an enrolment |

Invitations: `invitations` table, hashed single-use token, expiry (7 days), bound to a role and school. Accepting an invitation to an existing account **attaches** the role/membership rather than creating a duplicate.

### Key flows

1. **Parent adds a child (home).** Register → verify email → "Add a child" → the **authorisation and consent step comes first** (versioned notice in the adult's interface language, confirmation of relationship) → only then is the learner profile (display name, optional birth date, content-language preference) created, with the guardianship `active` and the consent record saved in **one transaction**. If consent is not given, nothing about the child is stored.
2. **Parent requests to join a school class.** For an **already active** learner. The guardian enters a class **join code** (rotating, expiring, set by the teacher) → a `class_join_request` is created, referencing the learner only by opaque ID → teacher/school admin approves → the enrolment is created. **Until approval, school staff cannot see the learner or any of its details**, and the request itself shows only what the guardian chose to share (class, guardian name, learner's *display name*, which the guardian may set to a nickname). *Why:* prevents a stranger from attaching a child to a class by guessing a code, and keeps the child invisible to the school until the guardian's request is approved.
3. **School starts enrolment first (provisional enrolment).** *Design principle D14: do not collect identifiable child information before authorisation and consent are established.*
   1. A teacher/school admin creates a **provisional enrolment** for a class. It contains: the school and class, an **opaque reference code generated by AkabaGO** (the school may keep its own offline mapping from code to child, which never enters AkabaGO), the **guardian's contact** (email or phone), and a status. It contains **no child name, birth date, sex, language, photo or any other child detail.**
   2. The guardian receives an invitation (hashed single-use token, expiry) containing the class and school name only.
   3. The guardian signs in or registers, reviews the notice, and **supplies the child's details themselves** while giving consent (same transaction as flow 1). The system then creates the **active learner profile**, the guardianship, the consent record and the **active enrolment**, and marks the provisional enrolment `activated`.
   4. If the guardian declines, never responds, or the invitation expires, the provisional enrolment is closed (`declined` / `expired`) and purged on schedule. **No child profile ever existed.**
   5. Open point (Q4, needs counsel): whether the school must verify the activating adult before activation, and whether the opaque reference code is acceptable. The design allows a `school_verification_required` flag per school without changes to the model.
4. **Additional caregiver.** The primary guardian invites by email/phone and sets permission flags. The invitee accepts. The primary guardian can revoke at any time. A learner must always keep at least one active guardian with `can_consent`.
5. **Teacher leaving a school.** School Admin ends the membership and class assignments (dates, not deletes). Access ends immediately. History stays attributed.
6. **Learner mode on shared devices.** An adult signs in → chooses "Learner mode" → picks a child profile (avatar and display name, no password) → child plays. Content is presented in the learner's **content language** preference. The adult's **interface language** is unchanged. To leave learner mode or switch to the adult area, an **adult PIN** is required. Learner mode sessions have a short idle timeout and can only call learner-mode endpoints.

### Hardening

- Password policy aligned to current NIST guidance (length over complexity, breached-password check using Laravel's `Password::uncompromised()`).
- Rate limits on login, OTP, invitation acceptance, class-code attempts. Generic error messages (no account enumeration).
- Session regeneration on login, `SameSite=Lax`, `Secure`, HTTP-only. Re-authentication before sensitive actions (change email, delete learner, export data).
- "Sign out other devices" and a device list.

## 7. Development dependency map

Lower modules never depend on higher ones.

```mermaid
flowchart BT
    Support[Support: Tenancy, Audit, Consent, Locale, Media]
    Identity --> Support
    Schools --> Identity
    People --> Schools
    Curriculum --> Support
    Content --> Curriculum
    Activities --> Content
    Activities --> People
    Assessment --> Curriculum
    Assessment --> People
    Progress --> Assessment
    Progress --> Activities
    Kits --> Content
    Kits --> Progress
    Notifications --> Identity
    Reporting --> Progress
    Reporting --> Schools
    Billing --> Schools
    Rewards --> Content
    Rewards --> Billing
```

Build-order consequences: Support → Identity → Schools → People → Curriculum → Content → Activities → Assessment → Progress → (Notifications, Kits, Reporting) → Billing → Rewards. The roadmap in 05 follows this.

## 8. Offline-readiness built in now (no PWA code yet)

- Every client-writable table (`activity_attempts`, `assessment_sessions`, `assignment_feedback`) has a **client-generated `client_uuid`**, unique per table, making writes idempotent.
- Server-synced tables use soft deletes (tombstones) and indexed `updated_at` so devices can pull "changes since cursor".
- `sync_devices` registers each install and its last sync. `sync_batches` records received batches.
- Published content versions are immutable, so device caches key on `(content_item_version_id)` and never need invalidation, only new versions.
- Timestamps from devices are stored as `occurred_at` (device) alongside `received_at` (server).
- Conflict policy: events append-only (no conflicts). Profile edits last-write-wins with audit. Assignments are server-authoritative.
