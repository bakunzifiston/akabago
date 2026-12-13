# AkabaGO: Analysis, Delivery Plan and System Architecture

> **Superseded in part.** The technology stack in this file (Astro, React, NestJS) was replaced by the Laravel 13 / Livewire 4 / MySQL 8.4 direction in `docs/phase0/`. The product analysis, gaps list and risks here remain useful, but where they differ, `docs/phase0/` wins.

Source: *AkabaGO – Website Product Developer Brief*. Nothing has been built yet. This document is the proposal for review.

---

## 1. What the brief really describes

The brief is titled "website", but it describes **four products in one**:

| # | Product | Where in brief | Nature |
|---|---------|----------------|--------|
| A | Public marketing website (Home, Why AkabaGO, Blog, Partner, Log In, kit gallery, pricing) | §3, §8 | Content site, low risk |
| B | Learning platform: child activities, parent/teacher/school portals, assessments, progress | §3–4 | Core web/mobile app, offline-first |
| C | Content system: shared library of digital activities and printable cards, versioning, QR, PDF generation | §5 | CMS plus document pipeline |
| D | Commercial layer: freemium plans, kit sales, creator marketplace, EduCoins rewards | §6–7 | Payments, ledger, fraud risk |

The brief's own delivery order (§11) is right: A first, then B, then C+personalization, then D. This plan keeps it.

### Key requirements that shape the architecture

1. **Offline-first on low-end Android with shared devices** → the learner app must be a PWA or native app with a local database and sync, not a thin web client.
2. **Child data** → child profiles sit under parent or teacher accounts. Children never hold credentials. Data minimization. No monetization of identifiable learner data. QR codes carry content IDs only.
3. **One content source, two outputs** → one library produces both digital activities and printable PDF cards, with versions printed on the cards.
4. **Role-based access** → Parent, Teacher, School Admin, Content Admin, plus implied Platform Admin (not in the brief).
5. **Responsible claims** → no invented stats or testimonials. The Kanyana story and any mock dashboard must be labelled illustrative. Impact section shows intended outcomes until verified pilot data exists.
6. **Three domains** → `akabago.rw` (public), `app.akabago.rw` (platform), `content.akabago.rw` (content admin), sharing one design system.

### Gaps, inconsistencies and decisions needed from you

| Issue | Why it matters | Suggested resolution |
|-------|---------------|----------------------|
| The brief says "website", but §4 and §9 require a full learning app with offline support | Scope and budget differ by 10x | Treat as a program; fund Phase 1 now, gate Phases 2+ on validation |
| Native Android app vs PWA is unspecified | Drives team and cost | **PWA first** (one codebase, installable, offline). Wrap with Capacitor only if Play Store presence is required |
| Visitor journey in §10 is numbered 7–12 (typo) | Minor | Treat as steps 1–6 |
| No "Platform Admin" role (support, billing, moderation) | Someone must run the system | Add it |
| Taxes, payment fees, VAT not stated for pricing | Brief itself asks for this to be stated | Display "indicative, excludes taxes and delivery" until confirmed |
| Mobile money (MTN MoMo, Airtel Money) not mentioned for payments | Cards are uncommon among target parents | Plan mobile-money payments for Phase 4 (and for any earlier kit orders) |
| Rwanda data protection law (Law N° 058/2021) and child-data rules | Consent, storage location, cross-border transfer | Get legal review before Phase 2. Do not collect child data in Phase 1 |
| "Akaba aragiye" meaning is a *hopeful interpretation* | Reputational risk if a Kinyarwanda speaker objects | Native-speaker review of all Kinyarwanda copy and audio before launch |
| Curriculum alignment (Rwanda CBC, REB) | Credibility with schools; assessment design | Name a curriculum advisor; map competencies to CBC early |
| Teacher rewards (EduCoins) involve money, tax and fraud | Brief says not to promise a cash rate | Defer to Phase 4. Design the ledger early so it is not retrofitted |
| Image/illustration assets (diverse African children) | Not code, but blocks the launch | Commission illustrations or a licensed photo set. Never use stock that misrepresents |

---

## 2. Recommended technology stack

Principle: **few moving parts, one language, cheap to run, and easy for a small Rwandan team to hire for.**

| Layer | Choice | Reason |
|-------|--------|--------|
| Language | TypeScript everywhere | One skill set across web, API, tooling |
| Public website | **Astro** (static, islands) + Markdown/MDX or headless CMS for blog | Fast on poor networks, great SEO, very low hosting cost |
| Platform web app (parent/teacher/school) | **React + Vite**, PWA (Workbox service worker) | Offline, installable, same stack as design system |
| Child learning client | Same PWA, separate "learner mode" route set with big touch targets and audio | Shared code, local DB |
| Local offline DB | **IndexedDB via Dexie** (or SQLite-WASM later) | Works on low-end Android browsers |
| Backend API | **NestJS** (Node) or Fastify, REST + OpenAPI | Structure for roles, modules, validation |
| Database | **PostgreSQL** | Relational model fits users, classes, competencies; row-level security possible |
| Cache/queues | Redis + BullMQ | PDF generation, notifications, sync jobs |
| File storage | S3-compatible object storage + CDN | Audio, images, PDFs; compressed variants |
| Auth | Managed or self-hosted OIDC (e.g. Keycloak / Auth.js / Supabase Auth) with email+password, phone OTP, RBAC | Parents often prefer phone OTP |
| PDF/kit generation | Server-side HTML→PDF (Playwright/Chromium) or `pdf-lib` templates, QR via `qrcode` lib | Templates reuse the same content records |
| Email/SMS | Transactional email + local SMS gateway | Enquiry notifications, OTP |
| Payments (Phase 4) | Mobile money aggregator (MTN MoMo / Airtel Money) + card provider | Fit local behaviour |
| Hosting | Start: one managed region (EU or closest to East Africa) on a container platform; static site on CDN | Verify data-residency requirements with counsel |
| Observability | Sentry, structured logs, uptime checks | Small team needs early warning |
| CI/CD | GitHub Actions, preview deployments, automated a11y and Lighthouse checks | Enforces accessibility and performance budgets |

Design system: shared package `@akabago/ui` containing tokens (colours from §8: `#159B62`, `#F5BD45`, `#F28C68`, `#5C80C9`, `#17352B`), rounded typography, and accessible components. Used by the Astro site and the React app.

---

## 3. System architecture

### 3.1 Context diagram

```
                           ┌──────────────────────────────┐
  Visitors / SEO  ───────► │  akabago.rw  (Astro, CDN)    │
                           │  Home · Why · Blog · Partner │
                           │  Kit gallery · Pricing       │
                           └───────────────┬──────────────┘
                                           │ enquiry form, sample PDFs, login link
                                           ▼
 ┌──────────────┐   ┌──────────────────────────────────────────────┐   ┌────────────────────┐
 │ Parent       │   │ app.akabago.rw  (React PWA)                  │   │ content.akabago.rw │
 │ Teacher      ├──►│  Parent portal · Teacher portal · School      │   │ (React admin)      │
 │ School Admin │   │  portal · Child learner mode (offline)        │   │ Content Admin role │
 └──────────────┘   │  Local DB (IndexedDB) + sync queue            │   └─────────┬──────────┘
                    └───────────────────────┬──────────────────────┘             │
                                            │ HTTPS / JSON (OpenAPI)             │
                                            ▼                                    ▼
                    ┌─────────────────────────────────────────────────────────────────┐
                    │                     AkabaGO API (NestJS)                        │
                    │  Auth/RBAC · Learners · Classes · Assessments · Assignments     │
                    │  Progress · Sync · Content · Kits · Billing · Rewards · Enquiry │
                    └───┬───────────┬────────────┬─────────────┬──────────────┬───────┘
                        ▼           ▼            ▼             ▼              ▼
                  PostgreSQL     Redis/Jobs   Object store   Email/SMS    Payments (P4)
                  (system of     (PDF, sync   + CDN (audio,  gateways     MoMo / cards
                   record)        jobs)        images, PDFs)
```

### 3.2 Logical modules (modular monolith)

Start as **one deployable API with clear modules**. Do not use microservices; the team and traffic do not justify them.

| Module | Responsibility | Phase |
|--------|---------------|-------|
| `identity` | Accounts, login, roles, consent records, school membership | 2 |
| `learners` | Child profiles (managed by parent or teacher), class membership | 2 |
| `content` | Content items, versions, translations, review/approval, packs | 2–3 |
| `activities` | Playable activity definitions, delivery to clients | 2 |
| `assessment` | Competency framework, assessments, evidence records | 2 |
| `assignments` | Teacher-to-learner/home activities, parent completion feedback | 2–3 |
| `progress` | Competency state over time, summaries, class insights | 2–3 |
| `sync` | Delta sync, conflict handling, device registry | 2 |
| `kits` | Card templates, recommendation, PDF generation, QR, pack codes | 3 |
| `billing` | Plans, entitlements, invoices, mobile-money integration | 4 |
| `rewards` | EduCoins ledger, contributions, redemption rules, fraud checks | 4 |
| `marketplace` | Creator submissions, review, sales, revenue share | 4 |
| `enquiry` | Partnership/school enquiries, spam protection, notification | 1 |
| `admin` | Platform admin, audit log, moderation | 2+ |

### 3.3 Core data model (simplified)

```
User ──< Membership >── Organization(School)
User(role: parent|teacher|school_admin|content_admin|platform_admin)

Learner (child profile; no login; belongs to a Household or a Class)
Household ──< Learner        ClassRoom ──< Enrollment >── Learner
Consent(learner, guardian, purpose, version, timestamp)

Competency (domain: literacy|numeracy, code, level, curriculum_ref)
Assessment ──< AssessmentResult(learner, competency, level, evidence, assessor, date)
ProgressSnapshot(learner, competency, status: not-yet|developing|secure, as_of)

ContentItem (type: image|audio|activity|story|card)
  └─< ContentVersion (version, language, status: draft|review|approved|published, author, approver)
ContentPack (code, version, language, level, term)  ──< PackItem >── ContentVersion
CardTemplate ──> ContentVersion      PrintedKitIssue(pack, version, issued_to, date)

Assignment(by teacher, to learner/class, activity/pack, due, suggested_minutes)
AssignmentFeedback(by parent, status: independent|needed-help|not-done, note)

Plan, Subscription, Entitlement, Invoice, Payment                      (Phase 4)
Contribution, CoinLedgerEntry (append-only), RewardPolicy, Redemption   (Phase 4)
AuditLog(actor, action, subject, at)
```

Notes:
- `ProgressSnapshot` uses descriptive statuses ("not yet", "developing", "secure"), not scores or diagnostic labels, per the brief's "avoid labelling or diagnosing children."
- Coin ledger is append-only, so every balance is auditable.
- Content versions are immutable once published. Edits create a new version.

### 3.4 Offline and sync design

- **Content packages**: the API publishes a manifest per pack (list of items, hashes, sizes, version). The PWA downloads compressed audio (e.g. Opus/AAC low bitrate) and WebP images, stores them in Cache Storage, and records pack versions locally.
- **Progress capture**: every learner action is written to a local event log (`activity_completed`, `answer_given`) with a device-generated UUID and timestamp. The UI reads from local state only, so it never blocks on the network.
- **Sync**: when online, the client pushes unsent events (idempotent by UUID) and pulls deltas (new assignments, updated packs, updated profiles) using a cursor. Server is the source of truth for assignments and profiles. Events are append-only, so conflicts are rare. Profile edits use last-write-wins with an audit trail.
- **Shared devices**: a device holds an *adult session* (parent/teacher) which unlocks a learner picker; learner mode needs no password, but leaving it requires an adult PIN.
- **Local data protection**: encrypt sensitive local data with a key derived from the adult session (WebCrypto). Auto-expire local data for unlinked profiles. Provide "remove this device" in the portal.
- **Low-end constraints**: JS budget under about 200 KB gzip for the learner shell, route-level code splitting, no heavy animation libraries, audio preloaded per activity.

### 3.5 Content and kit pipeline

```
 Content Admin / Teacher-creator
        │ create/translate
        ▼
  Draft ─► Review (language + pedagogy) ─► Approved ─► Published (immutable version)
                                                │
              ┌─────────────────────────────────┼─────────────────────────────┐
              ▼                                 ▼                             ▼
     Digital activity bundle           Printable card PDF             QR deep links
     (app package, offline)            (template + pack code,         (content ID only,
                                        version, language, level,      never learner data)
                                        term printed on each card)
```

- A QR resolves to `app.akabago.rw/c/{contentCode}`: no personal data in the URL. If the user is logged in, the activity opens in their context. Otherwise a short public practice opens.
- Printed cards cannot update, so each `PrintedKitIssue` is stored. When a card is superseded, the system can list which schools/parents hold the old version and notify them, per the brief.
- Personalized kit generation: teacher profile → recommendation (start rule-based by competency, age/class, language) → teacher review → PDF job → download link. Start with **rules, not ML**.

### 3.6 Security, privacy and child safeguarding

| Area | Control |
|------|---------|
| Access | RBAC plus scoping (a teacher sees only their classes; a parent only their household; a school admin only their school). Enforced in the API and backed by Postgres row-level security |
| Consent | Guardian consent recorded with purpose and policy version before any learner profile is created |
| Minimization | Learner = first name or nickname, age band/class, language. No photos, location or contact details for children |
| Data use | No advertising, no third-party trackers on platform pages, no sale of identifiable learner data (contractual and technical) |
| Encryption | TLS everywhere, encryption at rest, secrets in a vault, hashed passwords (Argon2id) |
| Abuse | Rate limiting, CAPTCHA/honeypot on public forms, audit log for admin and export actions |
| Retention | Defined retention and deletion flows (guardian requests deletion → learner data removed or anonymized) |
| Exports | Teacher/school reports are exports of the user's own scope only, logged |
| Safeguarding | No child-to-child communication or open chat. Parent–teacher messaging is moderated and role-limited |
| Legal | Review against Rwanda Law N° 058/2021 on personal data protection; confirm data-residency and registration duties with counsel |

### 3.7 Accessibility and performance targets

- WCAG 2.2 AA; verified contrast for the palette (yellow `#F5BD45` is **not** safe as text on white; use it for fills and pair with dark text `#17352B`).
- Keyboard navigation, visible focus, alt text, captions/transcripts for any audio-led content.
- Public site: Lighthouse performance ≥ 90 on mid-range mobile, page weight under about 1 MB for Home, animations respect `prefers-reduced-motion`.
- Automated checks (axe, Lighthouse CI) in the pipeline.

### 3.8 Environments and deployment

`local` → `preview (per PR)` → `staging` → `production`. Infrastructure as code (Terraform or equivalent). Daily DB backups with tested restore, and a documented RPO/RTO.

---

## 4. Delivery plan

Durations assume a small core team (see §5). They are planning estimates, to be re-baselined after Phase 0.

### Phase 0: Foundations (2–3 weeks)

- Confirm scope decisions in §1 (PWA vs native, hosting region, payment partners).
- Brand/design system: tokens, type, components, illustration direction, logo files.
- Content: finalize copy for all pages; **native-speaker review** of Kinyarwanda; label the Kanyana story as fictional.
- Competency framework draft mapped to the Rwandan curriculum (advisor needed).
- Legal: privacy notice, child-safety statement, terms outline.
- Repo, CI/CD, environments, analytics approach (privacy-friendly).
- **Exit**: signed-off sitemap, wireframes for all pages, design system v1.

### Phase 1: Public launch (5–7 weeks)

Per brief §11.

| Workstream | Deliverables |
|------------|-------------|
| Pages | Home (all 10 sections from §3), Why AkabaGO, Blog, Partner with Us, Log In entry, Child safety/Privacy, Contact |
| Kanyana story | Scroll-based illustrated sequence, "Illustrative story" label, reduced-motion fallback |
| Learning journey | Interactive See → Hear → Recognize → Build → Master |
| Kit gallery | Category filter, card previews, sample PDF downloads, enquiry CTA |
| Pricing overview | Plans and kit prices marked **indicative / under market testing**, with notes on taxes, fees, and what is included |
| Blog | Six starter articles, categories, search, related posts, article metadata (image, author, date, category, reading time) |
| Partner form | Fields from §3, spam protection, email notification to team, stored submissions, confirmation message |
| Log In | Role chooser that points to `app.akabago.rw` (platform placeholder until Phase 2) |
| Quality | SEO basics (metadata, sitemap, structured data), accessibility audit, performance budget, analytics |
| Impact vision | Intended outcomes only. **No numbers** until verified pilot data exists |

- **Exit**: live on `akabago.rw`, passes accessibility/performance gates, enquiry flow tested end-to-end.

### Phase 2: Core platform MVP (10–14 weeks)

- Accounts and roles (parent, teacher, school admin), phone/email login, guardian consent, household and class structure.
- Child profiles and learner mode with audio-guided, short sessions.
- Foundational activities: letters/sounds, picture-word, counting, number recognition (start with a small, high-quality set).
- Basic assessments, teacher-assigned activities, parent home view with simple progress summary.
- Offline packs, local progress store, sync v1; shared-device flow.
- Content CMS v1 (internal use): item/version/state, audio and image upload, Kinyarwanda and English.
- **Pilot** with a few schools and families: collect usability and pedagogy feedback, **record methodology** for later impact claims.
- **Exit**: pilot teachers and parents complete core tasks unaided; sync verified on low-end Android devices and poor connectivity.

### Phase 3: Connected learning (8–12 weeks)

- Parent feedback loop (independent / needed help), teacher review of feedback.
- Recommendation engine v1 (rule-based on competencies, level, language).
- Printable kit generator with QR, pack codes and versioning; "superseded card" notifications.
- Shared content CMS with review/approval workflow and translations.
- Teacher class insights (which competencies need extra teaching).
- Freemium entitlements scaffolding (feature flags, limits) without charging yet.
- **Exit**: a teacher can profile a learner → generate a PDF kit → child uses cards with QR → parent feedback informs next kit.

### Phase 4: Growth and sustainability (ongoing, 12+ weeks)

- Billing: plans, mobile-money and card payments, invoices, school licences with usage limits.
- School dashboards and exportable reports; advanced analytics.
- Teacher Empowerment: EduCoins ledger (internal points, **not** currency), contribution verification, Creator Market with revenue share, Teacher Academy, awards. Launch only with a funded rewards policy, fraud controls and published rules.
- Institutional licensing, sponsored-access packages (CSR/NGO).
- Publish verified pilot results **with methodology, dates, sample sizes and limitations**.

### Milestone summary

```
Wk  0─3     Phase 0  Foundations
Wk  3─10    Phase 1  Public launch            ◄── first public release
Wk 10─24    Phase 2  Core platform MVP + pilot
Wk 24─36    Phase 3  Connected learning
Wk 36+      Phase 4  Growth and sustainability
```

---

## 5. Team (minimum viable)

| Role | Phases | Notes |
|------|--------|-------|
| Product owner (AkabaGO) | All | Decisions, priorities, stakeholder access |
| UX/UI designer | 0–3 | Design system, child-friendly and adult UX |
| Illustrator | 0–1, ongoing | Kanyana story, card art |
| Full-stack engineers (2) | 1–4 | TypeScript; one leans frontend, one backend |
| Mobile/offline specialist (part-time or senior full-stack) | 2–3 | Sync and PWA performance |
| Early-childhood literacy/numeracy advisor | 0–3 | Competencies, activity quality, curriculum alignment |
| Kinyarwanda linguist/voice artists | 0–3 | Copy review, pronunciation audio |
| QA/accessibility tester | 1–3 | Device lab with low-end Android |
| Legal/data-protection advisor (part-time) | 0, 2 | Consent, retention, terms |

---

## 6. Risks and mitigations

| Risk | Impact | Mitigation |
|------|--------|-----------|
| Scope creep from "website" into the whole ecosystem | Budget/time overrun | Phase gates; Phase 2 only after Phase 1 learnings |
| Offline sync bugs lose progress | Trust loss with schools | Append-only events, idempotent sync, device testing, pilot before scale |
| Child-data breach or misuse | Severe harm, legal exposure | Minimization, RBAC/RLS, audit logs, no trackers, security review before pilot |
| Overclaiming impact | Reputation, regulatory | Brief's rule: no invented stats; label mock data; verified pilot data only |
| Content quality and translation errors | Pedagogical harm | Review workflow, native speakers, educator sign-off |
| Printing cost/durability unknown | Kit pricing wrong | Prototype prints; validate cost before finalizing prices |
| Pricing assumptions wrong | Weak revenue | Treat prices as hypotheses; interviews, willingness-to-pay tests |
| Rewards system gamed | Financial loss, teacher distrust | Defer to Phase 4; verify contributions; no rewards for clicks/volume |
| Low-end device performance | Poor learner experience | Performance budget, compressed media, real-device testing |
| Illustration/photo representation issues | Brand harm | Commission authentic art; community review |

---

## 7. Success measures to instrument from the start

Mapped from brief §12: competency progress vs baseline, parent participation in assigned activities, teacher use of reports/interventions, offline availability and sync success rate, school adoption/retention/satisfaction, cost per learner and data use, and teacher-empowerment metrics (approved resources, creator earnings, PD participation). Instrument events with privacy in mind and decide the measurement definitions in Phase 0 so the baselines exist when the pilot starts.

---

## 8. Decisions I need from you

1. **PWA first, native later**: agree?
2. **Team and budget**: in-house, agency, or mixed? This changes the timeline.
3. **Hosting region and data-residency stance** (Rwanda-based vs regional cloud).
4. **Blog/CMS**: Markdown in the repo (simple, developer-managed) or a headless CMS (editors can publish without developers)?
5. **Phase 1 payments**: only enquiries and sample downloads (my recommendation), or also kit ordering?
6. **Who provides**: illustrations, Kinyarwanda review, curriculum advisor, legal review?
7. **Languages at launch**: English and Kinyarwanda, or also French/Swahili?

Once you answer these, I can turn Phase 0 and Phase 1 into a task backlog and start building the public site.
