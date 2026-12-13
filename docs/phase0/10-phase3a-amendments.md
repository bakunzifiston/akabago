# 10 Phase 3A Amendments to Phase 0

Phase 0 files 00–09 are unchanged. Where they differ, **this file wins**. Detail: `docs/phase3/phase-3a-report.md`.

| Phase 0 item | Amendment | Reason |
|--------------|-----------|--------|
| 02 §6 `languages` (`is_instruction_language` etc.) | Implemented, **plus `is_audio_language`** (the fourth concept). Seeded with English and Kinyarwanda as interface languages only | Matches the four-concept decision |
| 02 §6 `source_documents` | Implemented. Added `created_by_user_id`, `reviewed_by_user_id`, `reviewed_at` and a **two-person review rule** | A document must be confirmed by someone other than its author |
| 02 §6 `curriculum_frameworks.status`, `precedence`, `jurisdiction` | Implemented. `active_primary_slot` generated unique column enforces one active primary per education level. **Only `national` frameworks may be primary** | Rwanda's national curriculum leads; others supplement |
| 02 §6 `learning_areas`, `competencies`, `skills`, `learning_outcomes`, `outcome_skill` | Implemented with **composite foreign keys `(id, framework_id)`**, so cross-framework links are impossible. Added `source_reference` on each | Database-level integrity and traceability |
| 02 §6 `translations` | Implemented as the generic label table. Added `reviewed` (boolean) | Unreviewed wording must be visible as such |
| 02 §6 `topics`, `topic_outcome`, `skill_prerequisites`, `age_groups` | **Deferred** | Not needed to prove the model. They add nothing until content exists |
| 02 §6 `skill_mappings` (framework revisions) | **Deferred** | Needed only when a second edition of a framework exists |
| 03 §2 matrix: "Manage curriculum frameworks: SA ●, PA ●, CA ●" | Preparing: all three. **Publishing and retiring: super admin and content admin only** | Separation of preparing and approving |
| 04 §1.2 "Each framework requires a reviewed source_document to be `active`" | Enforced in `ActivateFramework` | As designed |
| 04 §2.4 mapping workflow step 2 (import with source page per row) | CSV import implemented; `source_reference` column carries the page | As designed |
| 02 §6 `education_levels` / `grade_levels` seed values | **Still no seed.** Both tables are empty in production until created from verified documents. A dev seeder creates one flagged placeholder | Do not invent structure |

## Follow-up amendments (levels and wording review)

| Phase 0 item | Amendment | Reason |
|--------------|-----------|--------|
| 02 §6 `translations` | Added `last_edited_by_user_id`, `reviewed_by_user_id`, `reviewed_at` and a review-queue index | Two-person rule for wording and an audit of who attested |
| 03 §2 matrix: "Manage curriculum" | **Levels:** platform admin, content admin, super admin. **Wording edit and approval:** content admin and super admin only | Consistent with preparing vs approving |
| 02 §4 `education_levels` / `grade_levels` | Creation screen added. Grade level `name` remains a single plain string (not translated) for now | A translated level name needs its own review flow, so it is deferred |
