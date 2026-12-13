# 06 Revision 1: Changes and Approvals Needed

Date: 2026-12-11 · Applies to files 00–05. **Documentation only. No packages installed, no application generated, no migrations, no implementation code.** Phase 1 does not start until you give final architecture approval.

## 1. How each of your nine instructions was applied

| # | Your instruction | What changed | Where |
|---|------------------|--------------|-------|
| 1 | Replace Laravel 12 with Laravel 13 | Laravel 13 is the stated version everywhere. The "needs approval" caveat is removed | 00 §2, 01 §3 |
| 2 | Livewire 4.x, subject to compatibility verification | Stated as 4.x **subject to verification**. Verification (with the other packages) is the first Phase 1 task. A failed check returns to you | 00 §2, 01 §3, 05 Phase 1 |
| 3 | MySQL 8.4 LTS for development and production | One version in dev, CI, staging and production, image tag pinned to 8.4. Local MySQL is not installed, so dev uses Docker | 00 §2, 01 §3, 02 title, 05 §2–3 |
| 4 | Preserve modular monolith | Unchanged. Added one new boundary rule: provisional enrolment logic lives in `People` and may not read learner details | 00 D1, 01 §2 |
| 5 | Rwanda national curriculum primary, international best practice supplementary | New `precedence` (`primary`/`supplementary`) and `jurisdiction` columns on `curriculum_frameworks`. At most one primary active framework per education level. Supplementary ones are labelled and never override | 02 §6, 04 §1.2, 00 D9 |
| 6 | Hosting region stays open | Decision D17 / Q3 marked **Open**. No region-specific service adopted. Staging with synthetic data only until decided. No production deploy before the decision | 00 D17/Q3/R12, 05 §3.2 |
| 7 | Provisional enrolment separate from active learner profiles. No identifiable child data before authorisation and consent | See §2 below | 00 D14, 01 §5–6, 02 §5, 03 §3.4 |
| 8 | Keep interface, content and instruction language separate | See §3 below | 00 D15, 01 §4, 02 §6 |
| 9 | Do not invent official curriculum standards or language policies | Removed my earlier assumption of a launch language pair and of a typical-language rule. Curriculum codes remain nullable. **No language-of-instruction defaults.** The language-policy document is listed as *to obtain and confirm* | 00 D16, 02 §6 and §12, 04 §2.1 item 7 |

## 2. Provisional enrolment: the redesign

**Before (Phase 0):** a school could create a "minimal learner" (name, class, language) in a `pending_guardian` state before the guardian acted. That stored identifiable child information before authorisation. **Removed.**

**Now:**

| Stage | Record | Child-identifying data held? | Who can see it |
|-------|--------|------------------------------|----------------|
| School decides to enrol a child | `provisional_enrollments`: school, class, AkabaGO-generated opaque code, guardian contact (an adult's email/phone, encrypted), expiry, status | **No.** No child name, birth date, sex, language, photo or free-text column exists | School staff for that class/school |
| Guardian receives invitation | `invitations` (hashed token) with school and class name only | No | The guardian |
| Guardian reviews notice, enters the child's details, consents | **One transaction** creates: `learners` (active), `guardianships`, `consent_records`, `learner_enrollments` (active), and marks the provisional enrolment `activated` | Yes, **now supplied by the guardian after consent** | Per normal access paths |
| Guardian declines, ignores, or invite expires | Provisional enrolment closed, guardian contact purged on schedule | Nothing was ever stored | — |
| Guardian-initiated join (child already active) | `class_join_requests`, showing staff only the guardian's name and the child's display name (nickname allowed) | Minimal, guardian-chosen | Teacher/School Admin until approved |

Structural changes:
- `learners.status` is now `active` / `archived`. The `pending_guardian` state is **removed**.
- `learner_enrollments.status` loses `pending_approval`. Rows exist only for active learners.
- `guardianships.status` loses `pending` (invitations wait in `invitations`).
- New tables: `provisional_enrollments`, `class_join_requests`.
- `learners.activated_from_provisional_id` and `provisional_enrollments.activated_learner_id` link the two **only at activation**.
- A test must prove that creating a learner without consent fails, and that provisional enrolments cannot store or return child details.

**Trade-off I want you to see:** a school that wants to know *who* each pending code refers to must keep that mapping itself (e.g. on its own paper list), because AkabaGO will not hold it before authorisation. This is the strictest reading of your instruction. Whether a looser option is lawful is Q4, and legal review decides. I did not loosen it.

## 3. The three languages

| | Interface language | Content language | Language of instruction |
|--|--------------------|------------------|------------------------|
| What | UI the adult sees | Language of learning content, audio, kits, assessment prompts presented to a learner | How a class is taught |
| Stored | `users.locale` | `learners.content_language_id` (preference), translation rows, `activity_attempts.content_language_id`, `assessment_sessions.assessment_language_id`, `generated_kits.content_language_id` | `language_of_instruction_settings` (per class, optionally per learning area, dated, with source reference) |
| Set by | The user | A guardian or teacher | A school admin |
| Default | Application config | None assumed | **None. "Not specified" until a school records it** |
| Registry | `languages.is_ui_language` | `languages.is_content_language` | `languages.is_instruction_language` |

Also: the learner's **home language** is withheld from the first migration until counsel decides (Q12), because it is personal information about a child.

## 4. Decisions needing your approval

Approve, change or reject each.

| # | Decision | My recommendation |
|---|----------|-------------------|
| A1 | The **provisional enrolment design** in §2, including removal of `pending_guardian` and school-created learner profiles | Approve |
| A2 | The strictest default for provisional enrolments: **guardian contact + opaque code only** | Approve now. Revisit only on counsel's advice (Q4) |
| A3 | The **three-language separation** in §3, with no default language of instruction | Approve |
| A4 | `curriculum_frameworks.precedence` / `jurisdiction`, with "at most one primary active framework per education level" | Approve |
| A5 | Withhold `learners.home_language_id` until Q12 is decided | Approve |
| A6 | Package verification protocol: **dry-run resolution first; if any package fails against Laravel 13 or Livewire 4, stop and return to you** with options | Approve |
| A7 | **Docker** (Sail or compose) as the standard local environment, since MySQL is not installed here | Approve, or tell me your preferred local setup |
| A8 | **Gate:** no learner-creating code is merged until legal review of authorisation and consent (Q4) is received | Approve |
| A9 | All **Proposed** decisions D2–D8 and D10–D13 in 00 §3, unchanged from Phase 0 | Approve or amend |

## 5. Questions still open (not blocking approval of the architecture, but blocking specific work)

| # | Question | Blocks |
|---|----------|--------|
| Q2 | Which interface languages launch? | Phase 1 UI scaffolding |
| Q3 | Hosting region and residency (**open by your instruction**) | First production deploy |
| Q4 | What may a provisional enrolment hold, what is sufficient authorisation, must school verify the activating adult? (**needs counsel**) | Phase 2 |
| Q11 | Approve the language-of-instruction recording mechanism | Phase 2 |
| Q12 | Home language field at all? (**needs counsel**) | Phase 2 migration |
| Q5–Q10 | Home-only use, messaging, content admin domain, learner-mode PIN, SMS OTP, curriculum documents on hand | Per 00 §7 |

## 6. Remaining items I could not resolve from the documentation alone

- I did **not** verify any package's Laravel 13 / Livewire 4 compatibility (by instruction, nothing is installed). That is Phase 1 step 1.
- I did **not** verify the current language-in-education policy, and the documents deliberately contain none.
- I did **not** locate or read the REB pre-primary curriculum or the other documents in 04 §2. Several are listed as *to obtain*.
- Retention periods in 03 §3.8 are proposals pending legal advice.

## 7. Waiting

Nothing proceeds until you reply with approvals for §4 (A1–A9) and answers for at least Q2, Q4 and Q11, or an explicit instruction to start Phase 1 with some of them still open.
