# 08 Phase 2A Amendments to Phase 0

Phase 0 files 00–07 are unchanged. Where they differ from this file, **this file wins**. Detail: `docs/phase2/phase-2a-report.md`.

| Phase 0 item | Amendment | Reason |
|--------------|-----------|--------|
| D5 / 03 §1: `spatie/laravel-permission` with teams = school | **Not used.** `user_platform_roles` + `school_memberships` + (2B) `guardianships`, authorised by Policies | Spatie's team key cannot be null, so global roles do not fit. Two small tables are simpler and tested |
| 01 §6: Fortify with `Features::registration()`, 2FA, passkeys | Fortify with **password reset only**. No registration (parents register through the guardian flow in 2B). 2FA and profile screens deferred | Smallest surface for now. 2FA enforcement is a recorded blocking item for production |
| 02 §3: `school_memberships` unique on `(school_id,user_id,type)` | As designed, plus `(id, school_id)` unique for composite foreign keys | Database-level isolation |
| 02 §4: `academic_years.is_current` "exactly one per school (Action + generated column)" | Implemented as a generated unique column: at most one current year per school, enforced by MySQL | Tested in `DatabaseIntegrityTest` |
| 02 §4: `locations`, `terms` | `terms` implemented. **`locations` deferred** (no Rwanda administrative list has been sourced or verified) | Do not invent reference data |
| 02 §4: `education_levels`, `grade_levels` with seeded values | Tables exist, **no production seed**. Development seeds are flagged `is_placeholder` | Names and age ranges must come from verified curriculum documents |
| 02 §4: `school_classes.join_code_*` | **Deferred to 2B** (needs the guardian join-request flow) | Belongs with provisional enrolment |
| 02 §10: `audit_logs` | Implemented as specified, without foreign keys so history outlives records. Added `school_id` index | — |
| 01 §2: `app/Modules/*` list | Implemented modules: Public, Identity, Curriculum (levels only), Schools, Portal. New `Portal` module holds the signed-in shell | Keeps layout and navigation free of business rules |
| 05 Phase 2 scope | **Split into 2A (done) and 2B (guardians, provisional enrolment, activation, consent, invitations, class join requests, language-of-instruction settings, learner model)** | 2B is gated by the legal review (A8). Everything in 2A is free of child data |
