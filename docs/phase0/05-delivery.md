# 05 Roadmap, Testing and Deployment

## 1. Implementation roadmap

Estimates are for a small team (2 full-stack Laravel developers, 1 designer part-time, advisors as needed) and are planning figures, to be re-baselined after Phase 1. Each phase ends with a demo and a **go/no-go review**. Each phase creates only its own tables.

| Phase | Name | Scope | Tables introduced | Exit criteria | Est. |
|------:|------|-------|-------------------|---------------|------|
| **1** | **Foundation** | `git init`, Laravel 13 scaffold, **package compatibility verification (Livewire 4.x and others)**, Docker with pinned **MySQL 8.4 LTS** (same in CI), Tailwind tokens, Blade component base, Livewire, interface-language scaffolding for the languages approved under Q2, Fortify auth (login, reset, verify, 2FA), Spatie teams, tenancy support classes, audit logger, CI (Pint, Larastan, Pest, arch tests), deploy to staging, **public marketing site** (Home, Why, Blog, Partner enquiry, Log In) | `users`, Spatie, `languages`, `audit_logs`, `invitations`, enquiries, blog tables, Laravel standards | CI green, staging live, a11y/performance budget passing, 2FA works, translations load | 4–5 wks |
| **2** | **Schools and people** | **Gate: legal review of authorisation and consent (Q4) before any learner-creating code is merged.** School onboarding, academic years/terms, grade levels, classes, memberships and invitations, teacher assignments, guardian registration, consent and notices, **provisional enrolments (no child data), guardian-led activation that creates the learner, guardianships, class join requests, enrolments**, language registry and per-class language-of-instruction settings (no defaults) | `schools`, `locations`, `academic_years`, `terms`, `education_levels`, `grade_levels`, `school_memberships`, `school_classes`, `class_teacher_assignments`, `guardian_profiles`, `provisional_enrollments`, `learners`, `guardianships`, `class_join_requests`, `learner_enrollments`, `language_of_instruction_settings`, consent tables, `data_requests` | **Isolation test suite complete and green**, legal sign-off on consent, threat model done | 6–8 wks |
| **3** | **Curriculum and content** | Source document registry, framework/skill import tooling, curriculum browser, media upload pipeline, content items/versions/translations, review/approve/publish workflow, content packs | curriculum tables, `media_*`, `content_*` | Advisor-approved draft framework (literacy & numeracy for target grades), first content set reviewed in both languages | 6–8 wks |
| **4** | **Activity engine and learner mode** | Activity types registry, JS activity player, first 4–6 activity types (letter-sound match, picture-word, listen-and-choose, counting, number recognition, simple sentence builder), learner mode with adult PIN, attempts recording | `activity_*` tables | Children in pilot can complete activities unaided on low-end Android; attempts stored correctly and idempotently | 6–8 wks |
| **5** | **Assessment and progress** | Assessments and criteria, rating scales, fast teacher recording flow, results history, derived skill progress, rebuild command | `assessments`, `assessment_*`, `rating_*`, `learner_skill_progress` | Teachers record an assessment in under a defined time. Progress rebuild equals incremental | 4–6 wks |
| **6** | **Portals and collaboration** | Parent portal, teacher portal, school admin portal, assignments, home-practice feedback, teacher notes, notifications (in-app + email, SMS if ready), basic reports (Chart.js) | `assignments`, `assignment_*`, `learner_notes`, `notification_preferences` | Full loop: assign → home practice → feedback → teacher review. **Security review and DPIA** passed. **Pilot go-live** | 6–8 wks |
| **7** | **Kits and QR** | Kit templates, recommendation (rules-based by skill gaps/age/language), teacher review, PDF generation via queue, content pack versioning, QR tokens and redirect, printed-copy ledger and "superseded card" notices | `kit_*`, `generated_kits`, `qr_tokens` | Generated PDF prints correctly (tested on real printers), QR resolves to the right version | 4–6 wks |
| **8** | **PWA and offline sync** | Manifest, service worker, content package download, IndexedDB store, sync endpoints, Sanctum device tokens, conflict rules, offline indicator | `sync_devices`, `sync_batches` (+ API) | Offline learner session on real devices syncs correctly after reconnect, and sync is idempotent under repeated and interrupted pushes | 6–8 wks |
| **9** | **Reporting and analytics** | Class and school dashboards, exports (CSV/PDF), aggregate platform analytics, performance tuning with real data, audit hardening | summary tables only if measured need | Reports match raw data on audit sample. Slow-query review done | 4–6 wks |
| **10** | **Subscriptions** | Plans, entitlements as feature flags, school/teacher/family subscriptions, invoices, mobile-money and card integration, grace and downgrade rules (core learning stays free) | Billing tables | Payment, renewal and failure paths tested in sandbox | 6–8 wks |
| **11** | **Teacher rewards and marketplace** | Contributions workflow, EduCoins internal ledger, Creator Market, revenue share, payouts (only after funded policy, accounting, tax and fraud controls) | Rewards tables | Ledger reconciles. Published rules. Fraud controls tested | 8–10 wks |

Parallel tracks that run throughout: content creation and translation, illustration, pilot recruitment and user research, legal/policy documents, Kinyarwanda review.

**Re-sequencing note:** if you want the public marketing site live earlier than Phase 2, split it as Phase 1a (marketing, 2–3 weeks) before Phase 1b (platform foundation). Nothing else depends on this.

### Definition of done (every feature)
Policy and tests written, isolation test added if it touches school/learner data, both languages complete, accessibility checked, audit events defined, migration reversible, docs updated.

## 2. Testing strategy

| Layer | Tooling | What it covers | Gate |
|-------|---------|----------------|------|
| Unit | Pest | Actions, value objects, services (rating logic, progress derivation, code generators) | CI, every PR |
| Feature (HTTP) | Pest + Laravel testing | Routes, validation, policies, workflows (invite, enrol, consent, publish) | CI |
| Livewire | Pest Livewire plugin | Component behaviour, validation, authorisation, localisation | CI |
| **Isolation / authorisation matrix** | Pest dataset: every actor × every resource × every action | Two schools, two families, one shared child, ended assignment, revoked guardian, pending enrolment, suspended school. Asserts 403/404/empty | CI, **blocking** |
| Architecture | Pest `arch()` or Deptrac | Module dependency rule, no raw `Learner::query()`, no inline role checks, no `$guarded = []`, controllers thin | CI |
| Database | **MySQL 8.4 LTS** service container in CI (never SQLite). Same image tag as dev and production | Constraints, composite FKs, migrations up/down, seeders | CI |
| Consent and privacy guards | Pest feature tests | Creating a learner without a consent record **fails**. A provisional enrolment cannot hold or return child details. Declined/expired provisional enrolments are purged. Staff cannot read a learner reached only via a pending join request | CI, **blocking** |
| Language separation | Pest feature + browser tests | Changing the interface language never changes a learner's content language. No language-of-instruction default exists. Missing settings render as "not specified" | CI |
| Static analysis / style | Larastan (level to be raised over time), Pint | | CI |
| Browser / E2E | Playwright (or Dusk) | Critical journeys per role, learner mode on a small viewport, language switch | Nightly + before release |
| Accessibility | axe in E2E, manual screen-reader pass | WCAG 2.2 AA on key flows | Per phase |
| Performance | Lighthouse CI (public site), query-count assertions, load test with k6 on key endpoints | Budgets: public pages, learner shell JS size, N+1 detection (`preventLazyLoading` in non-prod) | CI / pre-release |
| Security | `composer audit`, `npm audit`, dependency review, SAST, scheduled DAST on staging, external pen test | | CI + before pilot |
| Offline/sync (Phase 8) | Real low-end Android devices, throttled/cut network, interrupted syncs, clock skew | Idempotency, no lost attempts | Phase 8 exit |
| Content QA | Review checklists (language, pedagogy, audio, print) | Not code, but a gate before publication | Per pack |
| Print QA | Real printing on target printers/paper | Card size, legibility, QR scan success | Phase 7 |
| User testing | Sessions with parents, teachers and children (with consent, supervised) | Usability of learner mode and teacher flows | Each phase from 4 |

Principles: test data via factories (**never real child data in any non-production environment**), deterministic seeds, fast suite (parallel), coverage tracked but not worshipped. The isolation matrix and policy tests are the non-negotiable ones.

## 3. Deployment strategy

### 3.1 Environments

| Env | Purpose | Data |
|-----|---------|------|
| Local | Developer (Docker with pinned MySQL 8.4 LTS) | Factories/seeders only. **Synthetic data only** |
| CI | Automated tests, MySQL service container | Ephemeral |
| Staging | Production-like, demos, UAT, pen testing | Synthetic only |
| Production | Live | Real, protected |

Domains: `akabago.rw` (marketing + app routes initially), `app.akabago.rw` and `content.akabago.rw` as routing groups of the same app (a domain split is a config change, not a rebuild), separate cookies per host.

### 3.2 Infrastructure (start small, scale deliberately)

- One app server (or two behind a load balancer when needed): Nginx, PHP-FPM 8.4 with OPcache, Supervisor-managed queue worker, cron for the scheduler.
- **MySQL 8.4 LTS** (standard for every environment; managed service preferred where the hosting decision allows): automatic daily backups plus point-in-time recovery, encrypted at rest, private network only.
- **Private object storage** (S3-compatible) for media and generated PDFs, accessed through signed URLs. Local disk acceptable for the first pilot.
- **Redis** added when queue/cache load justifies it (database drivers at launch).
- CDN and TLS in front, with hashed assets from Vite.
- **Region and residency: open decision (Q3), pending infrastructure and legal review.** No region-specific service is adopted. Infrastructure is described as code with the region as a variable. Until the decision, only staging with synthetic data may be deployed, and **no production deploy and no real learner data** before it is made. Factors to weigh later: legal requirements, latency to Rwanda, managed MySQL 8.4 availability, backup and exit options.
- Domain email authentication (SPF, DKIM, DMARC) for reliable delivery of invitations.

### 3.3 CI/CD
1. Pull request: Pint, Larastan, Pest (including isolation and arch), JS build, audits.
2. Merge to `main`: auto-deploy to **staging**, run smoke tests.
3. Tagged release: manual approval → **production** with a zero-downtime strategy (release directories with atomic symlink switch, e.g. Deployer or Envoyer): `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, `php artisan migrate --force`, config/route/view/event caches, queue restart, health check, automatic rollback on failure.
4. Migrations follow **expand → migrate → contract** so a rollback of code never needs a rollback of data.

### 3.4 Operations
- Monitoring: uptime checks, Sentry for errors, queue depth and failed-job alerts, slow-query log, disk and backup alerts, alerts on audit anomalies (mass learner reads).
- Logging: structured, no personal data in logs, centralised, retention per policy.
- Backups: encrypted, off-site, **restore drill every quarter**. Documented RPO/RTO (suggested targets: RPO ≤ 24h at launch tightening to ≤ 1h, RTO ≤ 4h).
- Secrets: environment/secret manager, rotated, never in Git. `APP_DEBUG=false` in production.
- Scheduler jobs: retention purges, invitation cleanup, kit expiry, progress rebuild checks, report generation.
- Runbooks: deploy, rollback, restore, incident response, adding a school, handling a deletion request.
- Capacity: expected load for pilots is modest. Revisit with load tests before national rollout.

### 3.5 Branching and repository
Git with trunk-based development: short-lived feature branches, PR review required, protected `main`, conventional commits, semantic version tags. Repo includes `docs/`, ADRs in `docs/adr/`, `.env.example` only (no secrets), and a `CONTRIBUTING.md` with the module and tenancy rules.

## 4. First 2 weeks of Phase 1 (**only after your final architecture approval**)

1. `git init`, `.gitignore`, install Laravel 13 after `composer require --dry-run` checks for all packages in 01 §3.
2. Docker/Sail with pinned MySQL 8.4 LTS, Mailpit, and a CI workflow using the same image.
3. Tailwind tokens from 04 §3.2 and a Blade component base, checked for contrast.
4. `lang/en` and `lang/rw` scaffolding with a missing-translation test.
5. Fortify + 2FA + invitations skeleton, Spatie teams configured, `Tenancy` support classes and the first isolation tests (with stub models).
6. Audit logger and append-only DB permission setup.
7. Marketing site pages using the brand copy from the brief, with the Kanyana story labelled illustrative and no invented statistics.
