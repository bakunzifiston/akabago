# Phase 2A: Accounts, School Tenancy, Calendar and Classes

Phase 2 is split. **2A (this document) is implemented and tested.** 2B (guardians, provisional enrolment, learner activation, consent, invitations) has **not** been started and stays behind the legal gate A8 (docs/phase0/06).

## What exists

| Area | Delivered |
|------|-----------|
| Accounts | Users with public ULIDs, status (active/suspended), interface-language preference, soft delete. Sign in, sign out, password reset (Laravel Fortify with our own screens). **No public registration.** Constant-time authentication, login throttling (5/min per email+IP), session regeneration |
| Roles | Platform roles (`super_admin`, `platform_admin`, `content_admin`) in `user_platform_roles`. School roles (`school_admin`, `teacher`) in `school_memberships` with start/end dates. Parent access arrives with guardianships in 2B |
| Tenancy | Shared database, `school_id` scoping that **fails closed**, explicit active-school context re-validated on every request, platform staff must switch into a school explicitly and every switch is audited |
| Schools | Platform staff onboard schools. School admins manage academic years (with terms), classes, and teacher assignments. Teachers see only their currently assigned classes |
| Audit | Append-only `audit_logs`: sign in/out/failure, password reset, school created, school switched, year/class created, teacher assigned, role and membership grants. IPs stored only as keyed hashes. Secrets stripped from recorded changes |
| Console | `akabago:create-admin` and `akabago:add-staff` create accounts and print a **one-time password link**. No passwords are typed or shown |
| UI | Auth screens, portal shell, dashboard with school switcher, pages for Schools, Academic years, Classes, My classes. English and Kinyarwanda (Kinyarwanda is an unreviewed draft) |
| Dev data | `DevelopmentSeeder` (refuses to run outside local/testing): clearly labelled DEMO schools, staff and classes with placeholder grade levels |

Not delivered in 2A (see limitations): two-factor authentication, invitation emails, teacher/staff management screens, learner, guardian, consent and enrolment features, content, curriculum frameworks, assessments, activities.

## Isolation: the five layers as built

1. **Query scope** `SchoolScope` on `AcademicYear`, `Term`, `SchoolClass`, `ClassTeacherAssignment`. No active school → zero rows. Creating or moving a record to another school throws `TenantMismatchException`.
2. **Visibility rule** `SchoolClass::visibleTo($user)`: admins and platform staff see the school's classes, teachers only classes with a current assignment, everyone else none.
3. **Policies** (`SchoolPolicy`, `AcademicYearPolicy`, `SchoolClassPolicy`) re-check the relationship and require the record's school to be the **active** school.
4. **Service layer**: every Action re-authorises with `Gate::forUser($actor)`, re-resolves ids through the scoped queries (a tampered id from another school is "not found"), and runs in a transaction with an audit entry.
5. **Database**: composite foreign keys (`terms`, `school_classes`, `class_teacher_assignments`) make a cross-school reference impossible even with raw SQL. A generated unique column allows only one current academic year per school.

The **isolation matrix** (`tests/Feature/Tenancy/IsolationMatrixTest`) asserts the exact HTTP outcome of 9 actor types against 5 protected pages, plus data-leak assertions (school A's admin with a session naming school B sees only A). `DatabaseIntegrityTest` proves layer 5 with raw inserts.

## Decisions

| # | Decision | Reason |
|---|----------|--------|
| G1 | **Spatie permissions not used** (Phase 0 D5 amended) | Its team-scoped roles cannot express global roles (null team id is not allowed in its primary key). Platform roles and school memberships are two small tables, fully tested, one fewer dependency |
| G2 | **Roles are never a flag on `users`.** Power comes from platform roles, school memberships, and (2B) guardianships | A single admin boolean is how tenants leak |
| G3 | **`MembershipResolver` is the one place** that answers "may this user act at this school", including suspended users and schools, ended memberships and date ranges | Rules exist exactly once |
| G4 | **Active school lives in the session as a public id and is re-validated every request** (`ActiveSchoolResolver`). Livewire components re-establish it themselves (`ActsInSchool` trait) because Livewire updates skip route middleware | Verified in a real browser: Livewire actions kept the correct school |
| G5 | **Platform staff are never placed in a school automatically**; they choose explicitly and it is audited | Support access must be deliberate and traceable |
| G6 | **A suspended account loses access immediately**, even with an open session | Tested |
| G7 | **Grade levels are reference data with no production seed**; demo rows are flagged `is_placeholder` | We must not invent curriculum structure (docs/phase0/04) |
| G8 | **`Model::shouldBeStrict` stays on outside production** | It exposed real bugs in tests (missing attributes, mass assignment) |
| G9 | **Login limiter defined in the app**, because Fortify 1.45 does not define one (login would otherwise be unthrottled) | Found and fixed during testing, covered by `test_repeated_failures_are_throttled` |
| G10 | **Flash messages render inside Livewire components** and use `session()->now()` | Found in browser testing: the layout is not re-rendered by Livewire, so confirmations never appeared |
| G11 | **Module dependency map**: Identity → none; Curriculum → none; Schools → Identity, Curriculum; Portal → Identity, Schools; Public → none. Enforced by `ModuleBoundariesTest` | Prevents a tangle as modules grow |

## Testing

- **151 PHPUnit tests, 1,677 assertions** on MySQL 8.4 (Unit, Feature, Architecture suites). Pint and Larastan level 6 clean.
- **End-to-end browser run** (`scripts/e2e-portal.mjs`, headless Chrome, real Livewire requests): 19 checks covering sign in, live class creation, teacher assignment, teacher read-only view, forbidden pages, school switching, language switching, sign out. No JavaScript errors, no 5xx responses. It is not part of `composer check` (it needs a running app and Chrome).
- Findings from testing that became fixes: unthrottled login, flash messages never shown, a suspended session surviving, header overflow earlier in Phase 1, and a seeder that tried to mass-assign `email_verified_at`.

## Running it locally

```bash
php artisan migrate
php artisan db:seed --class=DevelopmentSeeder
php artisan serve --port=8765
```

Open http://127.0.0.1:8765/login . Demo accounts (local only, password `demo-password-123`): `platform@`, `admin-one@`, `teacher-one@`, `admin-two@`, `teacher-two@` at `example.test`.

Create a real administrator (prints a one-time link; no password is shown):

```bash
php artisan akabago:create-admin you@yourdomain.rw --name="Your Name"
php artisan akabago:add-staff SCHOOL_PUBLIC_ID teacher@school.rw --type=teacher --name="Teacher Name"
```
