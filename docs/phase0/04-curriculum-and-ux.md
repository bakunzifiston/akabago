# 04 Curriculum Data Model and UI/UX Design System

## 1. Curriculum data model

### 1.1 Hierarchy

```
CurriculumFramework (versioned, source-referenced)           e.g. "<document name>, <edition>"
 ├── EducationLevel ── GradeLevel ── AgeGroup                (shared reference, configurable)
 ├── LearningArea (domain: literacy | numeracy | other) ── applies to GradeLevels
 │     ├── LearningOutcome (typed, tree)  ──┐
 │     ├── Topic ── Subtopic               │ many-to-many
 │     └── Competency (subject | generic) ──┴─► Skill  (smallest measurable unit)
 │                                              │
 │          Activity ──practises──► Skill ◄──measures── AssessmentCriterion
 │          ContentItem ──supports──► Skill
 └── RatingScale ── RatingScaleLevel                         (descriptive, configurable)
```

(Table detail: 02 §6.)

### 1.2 Design rules and why

| Rule | Why |
|------|-----|
| **Rwanda's national curriculum is the primary framework; international best practice is supplementary.** Encoded as `curriculum_frameworks.precedence` (`primary` / `supplementary`) and `jurisdiction`. Supplementary frameworks inform activity design, assessment structure and cross-checks. They are labelled as such in the UI and reports and never override or relabel national mappings. | Fulfils the requirement that the national curriculum leads. Keeps the origin of every standard visible |
| **Language of instruction and content language are never derived from the curriculum or from grade level.** They are separate, configured records (01 §4, 02 §6). | Prevents the system from asserting a language policy that I have not been able to verify and that may differ between schools or change over time |
| **Everything hangs off a `curriculum_framework` version.** | When the national curriculum is revised, a new framework version is added and mapped. Old assessments stay valid. No destructive migration |
| **`official_code` is nullable and never invented.** AkabaGO's own `code` is an internal stable key. | Meets the requirement not to fabricate Rwanda standards or identifiers |
| **Skill is the measurable unit.** Outcomes and competencies group skills. Activities and assessment criteria attach to skills. | One consistent unit makes progress tracking, kit recommendation and reports simple and comparable |
| **Levels, grades, age groups, scales are data.** | Nursery structures and grade naming may differ from assumption. Admins correct them without a release |
| **Content is not curriculum.** Content items link to skills, but curriculum rows hold no teaching text beyond labels. | Keeps licensing and copyright boundaries clear (REB documents vs AkabaGO's own original content) |
| **Seed data is empty or flagged `is_placeholder`.** | A reviewer can tell at a glance what is verified |
| **Rating scale is descriptive, not numeric.** | Avoids marks, ranking and labelling of young children |
| **Each framework requires a reviewed `source_document` to be marked `active`.** | Traceability for every claim of "aligned to curriculum" |

### 1.3 Alignment claim policy
The product may say "informed by" or "mapped to" a specific document only once the framework row is `active` with a reviewed source and curriculum advisor sign-off. Until then, use neutral wording. Never say "official" or "approved by REB" without written confirmation.

### 1.4 Worked example (structure only, **no real codes**)

```
Framework: "<Document title>, <edition>"            status: draft
LearningArea: code=LIT-01   domain=literacy         (official_code: NULL until verified)
GradeLevel: code=<from source>
Competency: code=C-LIT-SOUNDS    kind=subject
Skill: code=S-LIT-0001  "<label from source>"       age_group=<from source>
Activity "letter-sound match" ─practises→ S-LIT-0001
Assessment criterion ─measures→ S-LIT-0001, rated on scale: not yet / developing / secure
```

## 2. Official and authoritative references to obtain **before** mapping

Marked: **✔ located** = surfaced in a web search of REB's e-learning portal (existence seen, contents **not yet reviewed or verified as current**). **☐ to locate** = I could not confirm availability. All need a human to download, confirm the current edition, and check reuse/copyright terms (REB materials carry copyright notices).

### 2.1 Rwanda national (REB / MINEDUC)

| # | Document | Why needed | Status |
|---|----------|-----------|--------|
| 1 | **Competence-Based Curriculum Framework** (pre-primary to upper secondary, 2015, plus any later revision) | Structure, competency model, assessment principles, language policy | ✔ located (2015 summary). Check for newer edition |
| 2 | **Pre-primary / nursery curriculum** (learning areas, developmental domains, age 3–6) | Defines the nursery side of the model | ☐ not found in my search. Request from REB |
| 3 | **Lower primary (P1–P3) syllabi**: Kinyarwanda, English, Mathematics | Core literacy/numeracy outcomes | ✔ Mathematics (2nd ed., 2022) and English (2015) located. ☐ Kinyarwanda to locate |
| 4 | Other lower-primary syllabi (Science & Elementary Technology, Social & Religious Studies, Physical Education, Creative Arts): "Everyday learning" kit category | Needed only for non-literacy/numeracy content | ✔ located (2020 editions) |
| 5 | **Teacher guides and learner books** for P1–P3 literacy and numeracy | Activity design, pacing, vocabulary lists, content licensing | ☐ to locate |
| 6 | **REB assessment guidance** (continuous/formative assessment, competence descriptors, reporting) | Assessment criteria and rating scale design | ☐ to locate |
| 7 | **Official language-in-education policy and any implementing circulars** | Informs which content languages schools are likely to need and how the `language_of_instruction_settings` form is worded. **I have not verified the current policy and the system does not encode any.** Search results were inconsistent, so obtain the current official text before any copy, default or recommendation refers to it | ☐ obtain and confirm current version |
| 8 | **National Early Childhood Development policy/standards** and **early-learning development standards** | Nursery developmental domains and age bands | ☐ to locate |
| 9 | **Inclusive/special-needs education policy and guidelines** | Accessibility and support wording (without diagnosing) | ☐ to locate |
| 10 | Ministry **child-protection / online safety guidance** for schools | Safeguarding rules for learner mode and teacher notes | ☐ to locate |
| 11 | Rwanda **Law N° 058/2021** on personal data protection and related regulations from the data-protection authority | Consent, children's data, retention | ☐ obtain official text and counsel's reading |

### 2.2 International best-practice references (informing, not replacing, national standards)

| Reference | Use |
|-----------|-----|
| UNESCO / USAID / FCDO **Global Proficiency Framework** (reading and mathematics, early grades) | Cross-check progression of reading/maths skills |
| **EGRA / EGMA** (Early Grade Reading / Mathematics Assessment) toolkits | Reference for sub-skill structure (letter sounds, familiar words, oral reading, number identification, quantity discrimination). Do not copy licensed instruments |
| UNICEF / UNESCO **early childhood development and learning** frameworks; **East African Community** early learning standards | Nursery developmental domains |
| **Universal Design for Learning**, **WCAG 2.2** | Accessibility of activities and interface |
| Research on mother-tongue-first literacy (including Kinyarwanda orthography and phonics resources) | Sound/letter sequencing for Kinyarwanda. Needs a Kinyarwanda literacy specialist |

### 2.3 People to engage
An early-childhood literacy/numeracy advisor familiar with REB syllabi, a Kinyarwanda linguist/phonics specialist, and (ideally) a REB contact to confirm editions and permitted use.

### 2.4 Mapping workflow (Phase 3)
1. Register each document in `source_documents` with edition and licence notes.
2. Create a **draft** framework. Enter areas, outcomes, competencies and skills by import (CSV/Excel with columns for official code, label, level), each row carrying its source page.
3. Advisor reviews. Framework moves to `active`.
4. Create AkabaGO content and activities linked to skills. Never copy verbatim REB text beyond brief labels without permission.
5. Re-run mapping when a document is revised: add a new framework version and a mapping table between old and new skills (`skill_mappings`, added in Phase 3 if needed).

## 3. UI/UX design system specification

### 3.1 Principles
1. **Warm, calm, trustworthy.** Rounded shapes and friendly colour, but adult screens look professional.
2. **Two modes, one system.** *Adult mode* (parent, teacher, admin): efficient, data-dense where needed. *Learner mode*: big targets, audio-first, minimal text, one task per screen.
3. **Mobile-first**, thumb-reachable actions, progressive enhancement to tablet and desktop.
4. **Accessible by default:** WCAG 2.2 AA, keyboard and screen-reader support, reduced-motion, readable text sizes.
5. **Multilingual by design:** layouts tolerate strings of different lengths. No fixed-width buttons. The **interface-language** switcher is always reachable and is visibly separate from the learner's **content-language** selector (different location, different label), so an adult never changes one when meaning the other.
6. **Progress without pressure:** celebrate effort and milestones. No leaderboards, streak shaming or ranking among children.

### 3.2 Colour tokens

| Token | Hex | Use |
|-------|-----|-----|
| `--color-brand-green` | `#159B62` | Primary actions, progress, brand |
| `--color-discovery-yellow` | `#F5BD45` | Highlights, badges, illustration fills |
| `--color-coral` | `#F28C68` | Warmth, secondary accents, encouragement |
| `--color-learning-blue` | `#5C80C9` | Links, information, teacher/analytics accents |
| `--color-ink` | `#17352B` | Body text |

Contrast notes (to be verified with a tool in Phase 1 and the tokens adjusted if needed):
- Ink on white and on tint backgrounds passes comfortably.
- **White text on `#159B62` is borderline for small text** and white on `#5C80C9` or `#F28C68` may fail for body text. Plan: use a darker green step (e.g. a 600/700 shade) for filled buttons with white text, or use ink text on bright fills. Yellow and coral are **never** used as text colour on white.
- Each brand colour gets a generated scale (50–900) with named semantic roles (`primary`, `accent`, `info`, `warning`, `success`, `danger`) so components never reference raw hex.
- Never convey status by colour alone. Pair with an icon and text.

Tints: green 50 `≈ #E9F6F0`-style soft background for callouts, warm cream background for pages. Final scale is generated and checked in Phase 1.

### 3.3 Typography
- Rounded, highly legible sans-serif for UI and headings, **self-hosted** (no external font requests: privacy and speed). Must support Latin extended (Kinyarwanda). Candidates to test: Nunito, Quicksand, Atkinson Hyperlegible for dense adult tables.
- Scale: base 16px, 1.25 ratio. Learner mode base 20–24px.
- Letter-learning contexts use a **school-style letterform** font (single-storey a, g) for correct handwriting models, as an activity-specific font.
- Line length 60–75 characters. Line height ≥ 1.5.

### 3.4 Layout, shape, motion
- Spacing on a 4px grid. Radius: 12px components, 20px cards, full-round for avatars/chips.
- Breakpoints: 360 (base), 640, 768, 1024, 1280. Container max 1200 (adult), full-bleed (learner).
- Touch targets ≥ 44×44px (adult), ≥ 64×64px (learner).
- Motion: short (150–250ms) ease transitions, celebratory micro-animations in learner mode only, all disabled under `prefers-reduced-motion`.
- Performance: CSS only where possible, Alpine/Livewire for adult interactions, no heavy animation libraries, images WebP with width variants, lazy loading. Budget: learner shell under about 150KB JS gzip.

### 3.5 Component library (Blade components under `resources/views/components`)

| Group | Components |
|-------|-----------|
| Foundation | Button (primary/secondary/ghost/danger), IconButton, Link, Badge, Chip, Avatar (preset child avatars), Card, Divider |
| Forms | Input, Textarea, Select, Radio, Checkbox, Toggle, Date input, Phone input (+250), Field with label/hint/error, File upload (with progress and type hints), Language-aware validation messages |
| Navigation | Top bar, bottom tab bar (mobile), sidebar (desktop admin), breadcrumbs, language switcher, school switcher, child switcher |
| Feedback | Toast, inline alert, empty state, skeleton loader, confirm dialog, offline/online indicator (Phase 8) |
| Data | Table (responsive: stacks on mobile), pagination, filter bar, stat tile, **progress ribbon** (skill-level chips), Chart.js wrappers (line, bar, stacked) with accessible data-table fallback |
| Learning | Activity shell (prompt, audio replay, answer area, encouragement), audio button, drag/tap tile, letter tile, counter objects, progress dots, reward moment |
| Content CMS | Version timeline, status pill, translation tabs with review status, media picker, side-by-side diff |
| Safety | Consent panel, PIN pad, "grown-up area" gate, data-use notice |

### 3.6 Key screens (mobile-first sketch list)

| Portal | Screens |
|--------|--------|
| Public | Home, Why AkabaGO, Kit gallery, Pricing overview, Blog, Partner with Us, Log In, Child safety/Privacy |
| Parent | Children list → child summary ("what they can do / what to practise"), home activities with suggested time, feedback form, printable resources, teacher notes, caregivers and consent, language |
| Teacher | Class list → learner profile and competencies, record assessment (fast tap flow), assign activities, class insights, kit generator wizard, parent feedback inbox |
| School Admin | Dashboard, years/terms/classes, staff, learners/enrolments, reports, audit view |
| Content Admin | Library, item editor with translations, review queue, pack builder, versions |
| Learner mode | Child picker (avatar tiles), activity home (3–5 big tiles), activity player, "all done" celebration, grown-up exit |

### 3.7 Charts (Chart.js) guidelines
Simple, few series, direct labels, colour-blind-safe pairs (green/blue, not red/green), always a text/table alternative, **mock data clearly labelled** "Example data". No child-versus-child comparisons.

### 3.8 Content voice
Short sentences, encouraging, never comparing children, never "failed/wrong" in learner mode (use "try again"). Adult copy is plain, non-technical, and written for every approved interface language from the start (Q2). Kanyana story labelled as **illustrative**.

### 3.9 Accessibility checklist (CI + manual)
Semantic HTML landmarks, labelled controls, focus management in Livewire updates (`wire:navigate` and live regions), skip link, alt text from `media_asset_translations`, audio alternatives and transcripts, keyboard operation for all non-learner screens, learner mode usable with touch plus optional switch/keyboard, axe checks in browser tests, screen reader pass on key flows each phase.
