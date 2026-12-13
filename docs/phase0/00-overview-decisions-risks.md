# AkabaGO Phase 0: Overview, Decisions, Risks

Status: **Revision 1, awaiting final architecture approval. No implementation code has been written, no packages installed, no application generated, no migrations run.**
Date: 2026-12-11 · Revision 1 changes are listed in [06-revision-1-changes-and-approvals.md](06-revision-1-changes-and-approvals.md).

> This Phase 0 set **supersedes the stack recommendations** in `AkabaGO-Plan-and-Architecture.md` (Astro / React / NestJS). The product analysis, phasing logic, offline-sync principles and risks in that file still apply.

## Document set

| # | File | Covers |
|---|------|--------|
| 00 | this file | Version position, decision log, assumptions, risks, dependencies, open questions |
| 01 | [01-technical-architecture.md](01-technical-architecture.md) | Architecture, directory/modules, tenant isolation, auth and enrolment workflows, languages, dependency map |
| 02 | [02-database.md](02-database.md) | ERD, table specification |
| 03 | [03-access-and-security.md](03-access-and-security.md) | Roles/permissions matrix, security and privacy |
| 04 | [04-curriculum-and-ux.md](04-curriculum-and-ux.md) | Curriculum model, reference documents, design system |
| 05 | [05-delivery.md](05-delivery.md) | Roadmap, testing, deployment |
| 06 | [06-revision-1-changes-and-approvals.md](06-revision-1-changes-and-approvals.md) | What changed in Revision 1 and what needs your approval |

## 1. Repository and environment inspection

- Repository: `/Users/cepsa/Desktop/AkabaGO` contains documentation only. No Laravel project and no Git repository (`git init` is a Phase 1 step).
- Toolchain on this machine (inspected 2026-12-11): PHP **8.4.7**, Composer **2.8.9**, Node **22.20**, Git 2.39. **MySQL is not installed.** The standard (MySQL 8.4 LTS) will run in Docker or an equivalent pinned install, decided in Phase 1.

## 2. Version position

| Item | Position | Status |
|------|----------|--------|
| Laravel | **Laravel 13** (PHP 8.3–8.5; bug fixes to Q3 2027, security fixes to 17 Mar 2028). Laravel 12 security support ends 24 Feb 2027 | **Approved in your Revision 1 instruction** |
| Livewire | **4.x** (4.2 lists Laravel 13 support) | **Approved direction, subject to compatibility verification** at the start of Phase 1 |
| MySQL | **8.4 LTS standardised for development, CI, staging and production** (one version everywhere, image tag pinned to `8.4`) | **Approved in your Revision 1 instruction** |
| PHP | 8.4 (developer machine already has it). Production pinned to the same minor | Proposed |
| Other packages | Fortify, spatie/laravel-permission, DomPDF, endroid/qr-code, Pest, Sanctum: **Laravel 13 compatibility not yet verified** | Verification is the first Phase 1 task, using dry-run resolution. Any lagging package gets a documented fallback and comes back to you for approval |

Sources: [Laravel 13 release notes](https://laravel.com/docs/13.x/releases), [Laravel 13 release article](https://laravel-news.com/laravel-13-released), [Livewire 4.2 release](https://laravel-news.com/livewire-v4-2-0).

## 3. Decision log

Status key: **Approved** (given in your instructions), **Proposed** (needs your approval), **Open** (deliberately undecided).

| # | Decision | Why it is appropriate | Status |
|---|----------|----------------------|--------|
| D1 | **Modular monolith** in one Laravel app, modules by namespace (no module package) | One team, one deploy, transactional integrity. Matches "avoid microservices" | **Approved** (preserved) |
| D2 | **Single database, shared schema, `school_id` scoping** for tenancy | Parents, learners, curriculum and content cross school boundaries. DB-per-tenant would break that and multiply ops. Isolation is layered (01 §5) | Proposed |
| D3 | **Active learners are not owned by a school.** Access flows through relationships (guardianship, enrolment, class assignment) | Home-only children, school changes and multiple caregivers fit one model | Proposed |
| D4 | **Laravel Fortify** (headless auth) with our own Livewire/Blade screens | No starter-kit lock-in. Login, reset, verification, 2FA included | Proposed |
| D5 | **spatie/laravel-permission** (teams = school) for roles. **Policies** for record-level rules | Roles cannot express "parent of this child". Policies do | Proposed |
| D6 | **Integer PKs + ULID `public_id`** on exposed entities | Fast joins and no guessable child identifiers in URLs or APIs | Proposed |
| D7 | **Immutable content and assessment history** (versions, append-only results) | Printed-kit versioning, auditability, honest history, sync safety | Proposed |
| D8 | **Translations:** lang files for UI. Dedicated translation rows (with review status) for learning content. A generic translations table only for low-volume reference and curriculum labels | Content needs per-language review. Labels do not | Proposed |
| D9 | **Curriculum is data, not code**, rooted in a versioned `curriculum_frameworks` table. **Rwanda's national curriculum is the primary framework**, supplemented by international best practice as secondary, clearly labelled references | Lets REB revisions be added without migrations. No invented identifiers. Primary/secondary status is explicit in data | **Approved** (Revision 1 #5, #9). Mechanism Proposed |
| D10 | **DomPDF behind a `PdfRenderer` interface** | Pure PHP, cheap hosting. Swap path to Browsershot | Proposed |
| D11 | **Database queue and cache first**, Redis later | Fewer moving parts | Proposed |
| D12 | **Marketing site in the same app** (public Blade routes, cached) | One stack, shared design system | Proposed |
| D13 | **Offline via PWA later, schema sync-ready now** | Retrofitting sync is the expensive part | Proposed |
| D14 | **Provisional enrolment is a separate record type from the learner profile.** A provisional enrolment holds **no identifiable child information**. A learner profile (with identifying details) is created only after guardian authorisation and consent are recorded | Satisfies Revision 1 #7: nothing identifiable about a child is stored before authorisation is established | **Approved** (principle). Design Proposed (01 §6, 02 §5) |
| D15 | **Three separate language concepts:** *interface language* (the adult's UI), *content language* (language of learning content and audio shown to or assessed with a learner), *language of instruction* (a school/class-level setting recording how a class is taught). Different tables and fields, never one "language" column | Revision 1 #8. They change independently and have different owners | **Approved** (principle). Design Proposed (01 §4, 02 §6) |
| D16 | **No language-of-instruction or curriculum policy is hardcoded.** The system stores what a school/class configures plus a reference to the source document. It ships with **no default policy** | Revision 1 #9. Policy may change and varies between schools | **Approved** (principle) |
| D17 | **Hosting region undecided.** Code and infrastructure scripts stay region-agnostic. No region-specific service is adopted until infrastructure and legal review conclude | Revision 1 #6 | **Open** (see Q3) |

## 4. Assumptions

1. Launch interface languages will be those the Product Owner confirms (Q2). The schema supports any number of languages. **No language policy is assumed.**
2. Schools are the primary customers, but parents may use the platform **without** a school (home-only learners).
3. Teachers may work at more than one school over time. A user can hold roles in several schools.
4. Assessment records **observed skill level** on a descriptive scale, not marks or ranks, and never diagnoses.
5. No payment processing before Phase 10.
6. Single-region deployment (region open, D17).
7. A SMS provider with Rwandan coverage may be available for notices. Email-first flows work without it.
8. A school or guardian can identify a child to AkabaGO **only through the guardian's own authorised action**, never through a school uploading identifying data in advance (D14). Whether any school-side reference code is acceptable is a legal question (Q4).

## 5. Dependencies

| Dependency | Needed by | Owner |
|-----------|-----------|-------|
| Official REB documents and reuse permission (04 §2) | Phase 3 | AkabaGO |
| Early-childhood literacy/numeracy advisor | Phase 3 | AkabaGO |
| Native Kinyarwanda reviewers and voice artists | Phase 1 (UI strings), Phase 3+ | AkabaGO |
| Legal review of consent, lawful basis, authorisation and retention (Rwanda Law N° 058/2021 on personal data protection, plus any education-sector rules) | **Before Phase 2 builds anything that stores a child's information** | AkabaGO + counsel |
| Hosting decision (infrastructure + legal) | Before first production deploy. Staging may use any region with synthetic data only | AkabaGO |
| SMS/email provider accounts | Phase 1–2 | AkabaGO |
| Domain DNS (`akabago.rw`, `app.`, `content.`) | Phase 1 | AkabaGO |
| Illustration and card art | Phase 4, 7 | AkabaGO |
| Docker (or equivalent) for local MySQL 8.4 | Phase 1 | Developer |

## 6. Risk register

| ID | Risk | Likelihood / Impact | Mitigation |
|----|------|--------------------|-----------|
| R1 | Cross-school or cross-family data leak | Low / **Severe** | Layered isolation, mandatory leak-matrix tests, security review before pilot |
| R2 | Inventing or misquoting curriculum or language policy | Medium / High | No official codes or policies in seed data. Source references. Advisor sign-off |
| R3 | Package lag with Laravel 13 / Livewire 4 | Medium / Low | Phase 1 dry-run verification. Fallbacks documented. Return to approval |
| R4 | Offline sync retrofitted too late | Medium / High | Sync-ready schema now. Sync in Phase 8 with real-device tests |
| R5 | Over-engineering | Medium / Medium | Each phase creates only its own tables. Billing/rewards remain sketches |
| R6 | Consent and authorisation design wrong | Medium / **High** | D14 keeps child-identifying data out until authorised. Counsel review before Phase 2 |
| R7 | Kinyarwanda copy or audio quality | Medium / Medium | Per-language review status, native reviewers |
| R8 | Low-end device performance with Livewire | Medium / Medium | Learner screens use small vanilla-JS components. Budgets in CI |
| R9 | QR abuse or link rot | Low / Medium | Opaque revocable tokens, no personal data |
| R10 | Rewards gamed or legally complex | Medium / Medium | Deferred. Append-only ledger designed early |
| R11 | **Provisional enrolment is too thin to be useful to schools** (a school wants to know who is joining) | Medium / Medium | Usability test with pilot schools. Allowed fields are a Q4 decision with counsel. Never widen without approval |
| R12 | Hosting decision delays production | Medium / Medium | Staging proceeds with synthetic data. Region-agnostic build |

## 7. Decisions needing approval or clarification

| # | Item | Status | My recommendation |
|---|------|--------|-------------------|
| Q1 | ~~Laravel 13 vs 12~~ | **Resolved:** Laravel 13 | — |
| Q2 | Which **interface languages** launch? (separate from content languages and instruction languages) | Open | Confirm. The schema does not assume. Kinyarwanda and English are the likely candidates. Confirm with the Product Owner, not assumed by me |
| Q3 | **Hosting region and data residency** | **Open, pending infrastructure and legal review** | Do not decide yet. Build region-agnostic. Use synthetic data only on any environment before the decision |
| Q4 | **What may a provisional enrolment contain**, and what exactly counts as "authorisation" before a learner profile may be created? Specifically: (a) is a school-generated opaque reference (assigned by AkabaGO, mapped to a child only in the school's own records) acceptable, (b) must the activating adult be verified by the school before activation, (c) which consent basis applies for school-initiated flows | Open, **needs counsel** | Start with the minimum in D14 (class, guardian contact, opaque code, no child details). Adjust after counsel |
| Q5 | Is **home-only (no school) use** required at launch? | Open | Yes. The schema supports it. UI can be phased |
| Q6 | **Parent–teacher messaging** in MVP, or one-way feedback notes only? | Open | One-way feedback first |
| Q7 | **Content Admin on a separate domain** at launch? | Open | Same app, role-guarded route group. Domain split later by routing |
| Q8 | Adult-PIN protected learner mode acceptable on shared devices? | Open | Yes |
| Q9 | Own SMS OTP or email-only at first? | Open | Email-first |
| Q10 | Which REB/other curriculum documents can you already supply? | Open | See 04 §2 |
| Q11 | **How should language of instruction be recorded?** Recommendation: a per-class (optionally per-learning-area) setting that a school admin selects, with a free-text note and optional source reference, and **no system default** | Open | Approve the mechanism in 02 §6 |
| Q12 | Should a learner have a **home language** field (guardian-reported, optional)? It is personal information about a child | Open, **needs counsel** | Optional and off by default until legal review concludes |
| Q13 | Approve the **Revision 1 data model changes** (new `provisional_enrollments`, `class_join_requests`, `language_of_instruction_settings`. `learners.status` and `learner_enrollments.status` simplified) | Open | Approve as listed in file 06 |

## 8. What I need to proceed

1. Approval or changes on every **Proposed** row in §3 and the data-model changes in Q13.
2. Answers to Q2, Q4, Q11, Q12 at minimum (Q3 may stay open).
3. Then, and only then, Phase 1 per 05-delivery.md.
