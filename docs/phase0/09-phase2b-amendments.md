# 09 Phase 2B Amendments to Phase 0

Phase 0 files 00–08 are unchanged. Where they differ, **this file wins**. Detail: `docs/phase2/phase-2b-report.md`, `docs/phase2/legal-review.md`.

| Phase 0 item | Amendment | Reason |
|--------------|-----------|--------|
| 02 §3 `invitations` table; 02 §5 `provisional_enrollments.invitation_id` | **No separate invitations table for guardian enrolment.** Token hash, expiry and status are on `provisional_enrollments`. A general `invitations` table (staff, caregivers) is still planned for later | Fewer moving parts. One fewer place for a stale link to survive |
| 02 §5 `learners.birth_date` (or year/month) | **`birth_year` and `birth_month` only** | Minimisation |
| 02 §5 `learners.content_language_id`, `home_language_id` | **Neither exists yet.** Content languages arrive with Phase 3, home language stays withheld (Q12) | No language registry yet, and Q12 needs counsel |
| 02 §5 `learners.activated_from_provisional_id` | Present. `provisional_enrollments.activated_learner_id` is set only inside the activation transaction | As designed |
| 02 §5 `guardianships.status` pending | `active` or `revoked` only | Invitations wait elsewhere |
| 02 §5 `consent_records.learner_id` FK | **Nullable, set null on delete** so proof survives deletion without identifying a child | Erasure with an evidence trail |
| 02 §5 `consent_purposes`, `policy_documents` | Implemented as reference data. `policy_documents.status` (`draft`/`approved`) added | Production lock on unapproved notices |
| 02 §5 `provisional_enrollments.guardian_contact_type` | Email only. Phone deferred | No SMS provider |
| 02 §5 `class_join_requests`, class join codes | **Deferred to 2C** | Larger attack surface, not needed for the core consent path |
| 02 §6 `languages`, `language_of_instruction_settings` | **Deferred to 2C** | Needs Q11 decision and a language registry |
| 03 §2 matrix: staff "View learner profile" | Staff see a **display name in a class roster only**. There is no staff learner profile page | Strictest reading of minimisation |
| 03 §2 matrix: platform staff learner access (audited, support session) | **None in 2B** | A support-access mechanism with reasons and time limits is not built |
| 01 §6 flow 2 (parent join request) | Deferred with join codes | See above |
| Gate A8 ("no learner-creating code until legal review") | Code exists, **disabled in production until an approved notice is published** | Lets engineering proceed while keeping the safeguard enforceable |
