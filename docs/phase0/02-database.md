# 02 Database Architecture (MySQL 8.4 LTS)

> Revision 1: standardised on **MySQL 8.4 LTS** for development, CI, staging and production. Provisional enrolment is separated from learner profiles. Interface, content and instruction languages are modelled separately. See file 06 for the full change list.

Covers: ERD and relationship descriptions, table specification.

## 1. Conventions and how to read this

**This is the target model.** Each roadmap phase creates only its own tables. Billing and Rewards tables (§11) are sketches and stay unfrozen until their phase.

| Convention | Rule | Why |
|-----------|------|-----|
| Engine / charset | InnoDB, `utf8mb4`, collation `utf8mb4_0900_ai_ci` | Foreign keys, transactions, correct Kinyarwanda diacritics |
| Primary key | `id BIGINT UNSIGNED AUTO_INCREMENT` | Compact, fast joins |
| `public_id` | `CHAR(26)` ULID, **unique**, on every entity exposed in URLs/APIs | No guessable child IDs |
| Timestamps | `created_at`, `updated_at` (all), `deleted_at` where marked **SD** (soft delete) | Sync tombstones, retention workflow |
| Foreign keys | Always declared. `RESTRICT` by default. `CASCADE` only for pure child rows (e.g. translations) | Prevent orphaned or silently deleted learning records |
| Enums | `VARCHAR` + PHP backed enum (not MySQL ENUM) | Painless evolution |
| Money (later) | `BIGINT` minor units + `currency CHAR(3)` | No float errors |
| JSON | Only for validated config blobs (activity config, snapshots), never for relational data | Keeps the model normalised |
| `client_uuid` | `CHAR(36)`, unique per table, on client-written rows | Idempotent offline sync |
| Time of event | `occurred_at` (device or actor time) vs `created_at` (server) on event tables | Sync correctness |
| Transactions | Required for: enrolment + consent, content publish, assessment save + progress update, kit generation record, invitation accept, guardianship changes | Multi-row invariants |
| Composite FK pattern | Parent has `UNIQUE (id, school_id)`; child holds `(parent_id, school_id)` | Database-enforced school isolation |

Notation below: **PK** primary key, **FK** foreign key, **UQ** unique, **IX** index. All tables also have `id` PK unless stated.

## 2. ERD (core)

```mermaid
erDiagram
    USERS ||--o{ SCHOOL_MEMBERSHIPS : "has"
    SCHOOLS ||--o{ SCHOOL_MEMBERSHIPS : "has"
    SCHOOLS ||--o{ ACADEMIC_YEARS : "has"
    ACADEMIC_YEARS ||--o{ TERMS : "has"
    SCHOOLS ||--o{ SCHOOL_CLASSES : "has"
    ACADEMIC_YEARS ||--o{ SCHOOL_CLASSES : "scopes"
    GRADE_LEVELS ||--o{ SCHOOL_CLASSES : "level of"
    SCHOOL_CLASSES ||--o{ CLASS_TEACHER_ASSIGNMENTS : "taught by"
    SCHOOL_MEMBERSHIPS ||--o{ CLASS_TEACHER_ASSIGNMENTS : "teaches"
    LEARNERS ||--o{ LEARNER_ENROLLMENTS : "enrolled"
    SCHOOL_CLASSES ||--o{ LEARNER_ENROLLMENTS : "contains"
    USERS ||--o{ GUARDIANSHIPS : "guardian"
    LEARNERS ||--o{ GUARDIANSHIPS : "cared for"
    LEARNERS ||--o{ CONSENT_RECORDS : "about"
    SCHOOLS ||--o{ PROVISIONAL_ENROLLMENTS : "starts"
    SCHOOL_CLASSES ||--o{ PROVISIONAL_ENROLLMENTS : "for"
    PROVISIONAL_ENROLLMENTS |o--o| LEARNERS : "activated into (link only after consent)"
    LEARNERS ||--o{ CLASS_JOIN_REQUESTS : "requested for"
    SCHOOL_CLASSES ||--o{ CLASS_JOIN_REQUESTS : "receives"
    SCHOOL_CLASSES ||--o{ LANGUAGE_OF_INSTRUCTION_SETTINGS : "records"
    LANGUAGES ||--o{ LANGUAGE_OF_INSTRUCTION_SETTINGS : "taught in"
    LANGUAGES ||--o{ LEARNERS : "content preference"

    CURRICULUM_FRAMEWORKS ||--o{ LEARNING_AREAS : "defines"
    CURRICULUM_FRAMEWORKS ||--o{ COMPETENCIES : "defines"
    LEARNING_AREAS ||--o{ LEARNING_OUTCOMES : "has"
    GRADE_LEVELS ||--o{ LEARNING_OUTCOMES : "for"
    COMPETENCIES ||--o{ SKILLS : "breaks into"
    LEARNING_OUTCOMES }o--o{ SKILLS : "outcome_skill"
    LEARNING_AREAS ||--o{ TOPICS : "has"

    CONTENT_ITEMS ||--o{ CONTENT_ITEM_VERSIONS : "versions"
    CONTENT_ITEM_VERSIONS ||--o{ CONTENT_ITEM_VERSION_TRANSLATIONS : "per language"
    CONTENT_ITEM_VERSIONS }o--o{ MEDIA_ASSETS : "uses"
    ACTIVITIES ||--o{ ACTIVITY_VERSIONS : "versions"
    ACTIVITY_VERSIONS }o--o{ CONTENT_ITEM_VERSIONS : "uses"
    ACTIVITIES }o--o{ SKILLS : "practises"
    LEARNERS ||--o{ ACTIVITY_ATTEMPTS : "makes"
    ACTIVITY_VERSIONS ||--o{ ACTIVITY_ATTEMPTS : "played as"

    ASSESSMENTS ||--o{ ASSESSMENT_CRITERIA : "has"
    ASSESSMENT_CRITERIA }o--|| SKILLS : "measures"
    RATING_SCALES ||--o{ RATING_SCALE_LEVELS : "has"
    ASSESSMENTS ||--o{ ASSESSMENT_SESSIONS : "run as"
    LEARNERS ||--o{ ASSESSMENT_SESSIONS : "assessed"
    ASSESSMENT_SESSIONS ||--o{ ASSESSMENT_RESULTS : "records"
    LEARNERS ||--o{ LEARNER_SKILL_PROGRESS : "current status"

    ASSIGNMENTS ||--o{ ASSIGNMENT_LEARNERS : "materialised for"
    LEARNERS ||--o{ ASSIGNMENT_LEARNERS : "receives"
    ASSIGNMENT_LEARNERS ||--o{ ASSIGNMENT_FEEDBACK : "feedback"

    CONTENT_PACKS ||--o{ CONTENT_PACK_VERSIONS : "versions"
    CONTENT_PACK_VERSIONS ||--o{ GENERATED_KITS : "rendered as"
    LEARNERS ||--o{ GENERATED_KITS : "personalised for"
```

### Relationship summary (plain language)

- **People:** a `user` is any adult account. It gains power through `school_memberships` (teacher or school admin of a school), `guardianships` (adult ↔ child), and global Spatie roles (super/platform/content admin).
- **Learner ↔ guardian:** many-to-many through `guardianships` with permission flags. A parent can have many children. A child can have many caregivers.
- **Learner ↔ school:** many-to-many over time through `learner_enrollments` (one active enrolment per learner per academic year, per class). `learner_enrollments` rows exist **only for active learner profiles**.
- **Before a learner exists:** a school's intent to enrol a child is a `provisional_enrollments` row with **no child-identifying data**. A guardian's request to join a class for their existing child is a `class_join_requests` row. Neither is a learner, and neither grants staff access to anything.
- **Languages:** three unrelated concepts. Interface language is `users.locale`. Content language is on translation rows and the learner/attempt/assessment records. Language of instruction is `language_of_instruction_settings` (see §6).
- **Teacher ↔ class:** many-to-many through `class_teacher_assignments` with dates and a role (main/assistant/subject).
- **Curriculum:** a `curriculum_framework` (e.g. a specific document and edition) owns learning areas, competencies, outcomes, skills and topics. Skills are the **measurable unit** that activities practise and assessments rate.
- **Content:** `content_items` have immutable `content_item_versions`, each with per-language translation rows and linked media. `activities` consume content item versions. `content_packs` bundle versions into printable/downloadable sets.
- **Assessment:** an `assessment` defines criteria (each tied to a skill). A `session` is one learner being assessed on one day. `results` are append-only ratings. `learner_skill_progress` is the **derived** current state.
- **Offline:** attempts, assessment sessions and assignment feedback are client-written with `client_uuid`.

## 3. Identity and access

| Table | Purpose | Important columns | Keys / Unique | Indexes | Validation rules |
|-------|---------|-------------------|---------------|---------|------------------|
| `users` **SD** | Every adult account | `public_id`, `name`, `email` null, `phone` null, `password`, `locale` (**interface language only**, FK-validated against `languages.is_ui_language`), `status` (`active`,`suspended`,`pending`), `email_verified_at`, `phone_verified_at`, `pin_hash` null (adult PIN), `two_factor_*` (Fortify), `last_login_at` | PK id. UQ `public_id`, UQ `email`, UQ `phone` | IX `status` | At least one of email/phone required. Phone normalised to E.164 (+250…). PIN 4–6 digits, stored hashed only |
| `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | Spatie tables. Teams enabled, `team_id` = `school_id` (null for global roles) | per package | per package | IX `(team_id, model_id, model_type)` | Global roles (`super_admin`,`platform_admin`,`content_admin`) have `team_id` NULL. School roles (`school_admin`,`teacher`) require a team |
| `school_memberships` | A user's staff relationship to a school | `school_id` FK, `user_id` FK, `type` (`school_admin`,`teacher`), `status` (`active`,`ended`), `started_on`, `ended_on`, `staff_number` null | UQ `(school_id,user_id,type)`. UQ `(id,school_id)` | IX `(user_id,status)`, IX `(school_id,type,status)` | `ended_on ≥ started_on`. Role in Spatie must match an active membership (enforced by Action) |
| `guardian_profiles` | Extra data for parent/caregiver users | `user_id` FK UQ, `district_id` FK null → `locations`, `preferred_language`, `contact_preference` | UQ `user_id` | IX `district_id` | District must be level `district` |
| `invitations` | Single-use invites (staff, guardians, caregivers) | `public_id`, `token_hash`, `email` null, `phone` null, `invited_by_user_id` FK, `school_id` FK null, `provisional_enrollment_id` FK null, `learner_id` FK null (only for caregiver invitations to an existing learner), `role` / `intended_relationship`, `permissions` JSON null, `expires_at`, `accepted_at`, `accepted_user_id` FK null, `revoked_at` | UQ `token_hash` | IX `(email)`, IX `expires_at` | Token stored hashed. Either email or phone. Expiry ≤ 14 days. Cannot grant a role above the inviter's own |
| `sync_devices` | Registered browser/PWA installs (also shown to the user as "my devices") | `public_id`, `user_id` FK, `label`, `platform`, `last_seen_at`, `last_synced_at`, `revoked_at` | UQ `public_id` | IX `user_id` | Revoked device tokens rejected |
| `personal_access_tokens`, `sessions`, `password_reset_tokens`, `jobs`, `failed_jobs`, `cache`, `notifications` | Laravel and Sanctum standard tables | standard | standard | standard | `sessions` uses the database driver |

## 4. Schools, calendar, classes

| Table | Purpose | Important columns | Keys / Unique | Indexes | Validation rules |
|-------|---------|-------------------|---------------|---------|------------------|
| `locations` | Rwanda administrative hierarchy (province→district→sector→cell→village), imported, not typed by users | `parent_id` FK null (self), `level` (`province`…`village`), `name`, `code` null | UQ `(parent_id,level,name)` | IX `(level,parent_id)` | Child level must be exactly one below parent. Source of official list must be recorded (Phase 2) |
| `schools` **SD** | The tenant | `public_id`, `name`, `school_code` null (official code if provided), `type` (`public`,`government_aided`,`private`,`community`,`other`), `location_id` FK, `address_line`, `contact_email`, `contact_phone`, `default_locale`, `status` (`pending`,`active`,`suspended`), `settings` JSON (non-sensitive toggles) | UQ `public_id`, UQ `school_code` | IX `status`, IX `location_id` | `school_code` format configurable. Suspended schools lose portal access but data is retained |
| `academic_years` | Per-school year | `school_id` FK, `name`, `starts_on`, `ends_on`, `is_current` | UQ `(school_id,name)`. UQ `(id,school_id)` | IX `(school_id,is_current)` | `ends_on > starts_on`. Exactly one current per school (Action + partial-unique emulation via generated column) |
| `terms` | Terms within a year | `academic_year_id` FK, `school_id` FK, `name`, `sequence`, `starts_on`, `ends_on` | UQ `(academic_year_id,sequence)`. FK composite `(academic_year_id,school_id)` | IX `(school_id,starts_on)` | Within the parent year's dates. No overlap |
| `education_levels` | Nursery, Lower Primary… (configurable) | `code`, sort order | UQ `code` | — | Names via `translations` |
| `grade_levels` | Class level (e.g. nursery year 1, P1) | `education_level_id` FK, `code`, `sequence`, `typical_age_min_months`, `typical_age_max_months` | UQ `code`. UQ `(education_level_id,sequence)` | IX `education_level_id` | Age range min ≤ max. **Seed values are placeholders until REB documents are reviewed** |
| `school_classes` **SD** | A class in a school for a year | `public_id`, `school_id` FK, `academic_year_id` FK, `grade_level_id` FK, `name`, `stream` null, `capacity` null, `join_code_hash` null, `join_code_expires_at` null, `status` | UQ `(school_id,academic_year_id,grade_level_id,name)`. UQ `(id,school_id)`. Composite FK `(academic_year_id,school_id)` | IX `(school_id,academic_year_id)`, IX `grade_level_id` | Join code stored hashed, rotates, expires. Class's grade level must belong to a level the school offers |
| `class_teacher_assignments` | Which teacher teaches which class | `school_id`, `school_class_id`, `school_membership_id`, `role` (`main`,`assistant`,`subject`), `learning_area_id` FK null, `starts_on`, `ends_on` null | Composite FK `(school_class_id,school_id)`, `(school_membership_id,school_id)`. UQ `(school_class_id,school_membership_id,role,starts_on)` | IX `(school_membership_id,ends_on)`, IX `(school_class_id,ends_on)` | Membership must be type `teacher` and active. At most one `main` active per class |

## 5. Learners, guardians, enrolment, consent

| Table | Purpose | Important columns | Keys / Unique | Indexes | Validation rules |
|-------|---------|-------------------|---------------|---------|------------------|
| `learners` **SD** | **Active** adult-managed child profile (no login). **A row exists only after guardian authorisation and consent are recorded** (created in the same transaction as the guardianship and consent record) | `public_id`, `display_name`, `given_name` null, `family_name` null, `birth_date` null (or `birth_year`,`birth_month`), `sex` null, `content_language_id` FK null → `languages` (**content-language preference only**; not instruction language, not interface language), `home_language_id` FK null (**omitted from the first migration until Q12 is decided**), `avatar_key` (preset from a fixed set, **no photo uploads**), `status` (`active`,`archived`), `created_by_user_id` FK, `activated_from_provisional_id` FK null | UQ `public_id` | IX `status`, IX `created_by_user_id` | **Data minimisation:** no address, phone, photo, ID numbers. Birth date optional (year/month acceptable). No fields for disabilities or diagnoses. **Insert guard:** the creating Action requires a recorded, in-force consent/authorisation for the creating guardian in the same transaction, otherwise it aborts. No `pending_guardian` state exists |
| `guardianships` | Adult ↔ child authority | `learner_id` FK, `user_id` FK, `relationship` (`mother`,`father`,`grandparent`,`guardian`,`other`), `is_primary`, `can_view_progress`, `can_manage_profile`, `can_consent`, `can_manage_caregivers`, `status` (`active`,`revoked`) (caregiver invitations live in `invitations` until accepted), `verified_by_user_id` null, `verified_at` null, `revoked_at` null | UQ `(learner_id,user_id)` | IX `(user_id,status)`, IX `(learner_id,status)` | Each learner must always have ≥1 active guardian with `can_consent` (enforced in a transactional Action; a revoke that violates this fails). Exactly one primary |
| `learner_enrollments` | Learner in a class for a year | `learner_id` FK, `school_id`, `school_class_id`, `academic_year_id`, `learner_number` null (school's own ID), `status` (`active`,`left`,`completed`), `enrolled_on`, `left_on` null, `approved_by_user_id` null, `source` (`provisional_activation`,`join_request`,`staff_added_for_existing_learner`) | Composite FK `(school_class_id,school_id)`. UQ `(learner_id,school_class_id)` | IX `(school_id,status)`, IX `(learner_id,status)`, IX `(school_class_id,status)` | One **active** enrolment per learner per academic year (checked in Action; supported by generated-column unique). Enrolment dates within the year. Rows only exist for **active learners**. Pre-authorisation intent lives in `provisional_enrollments` / `class_join_requests`, which grant staff **no** learner access |
| `provisional_enrollments` | **A school's intent to enrol a child, before any child information exists in AkabaGO.** Deliberately not a learner | `public_id`, `school_id`, `school_class_id`, `reference_code` (opaque, generated by AkabaGO, e.g. random 8–10 chars), `guardian_contact_type` (`email`,`phone`), `guardian_contact` (encrypted at rest), `invitation_id` FK null, `status` (`invited`,`activated`,`declined`,`expired`,`cancelled`), `invited_by_membership_id`, `expires_at`, `activated_learner_id` FK null (**set only on activation**), `activated_at` null, `closed_at` null | UQ `public_id`, UQ `(school_id,reference_code)`. Composite FK `(school_class_id,school_id)`, `(invited_by_membership_id,school_id)` | IX `(school_id,status)`, IX `(school_class_id,status)`, IX `expires_at` | **Must not contain** any child name, birth date, sex, language, photo or free-text about the child (no free-text column exists, by design). Guardian contact is an adult's data and is purged when the record closes. One open provisional enrolment per `(school_class_id, guardian_contact)` pair. Expiry ≤ 30 days (configurable). `activated_learner_id` may only be set inside the activation transaction that also creates the guardianship, consent record and enrolment |
| `class_join_requests` | A guardian's request to place their **existing active learner** in a class (via class join code) | `public_id`, `learner_id` FK, `requested_by_user_id` FK (must be an active guardian with `can_manage_profile`), `school_id`, `school_class_id`, `status` (`pending`,`approved`,`rejected`,`withdrawn`,`expired`), `decided_by_membership_id` null, `decided_at` null, `expires_at` | Composite FK `(school_class_id,school_id)`. UQ `(learner_id,school_class_id)` while `pending` (generated-column unique) | IX `(school_id,status)`, IX `(school_class_id,status)`, IX `learner_id` | Staff see only: guardian display name, the learner's **display name** (as chosen by the guardian) and request time, not the full profile, until `approved`. Approval creates a `learner_enrollments` row in the same transaction. Rate-limited per guardian and per class code |
| `consent_purposes` | Catalogue of things consent/notice covers | `code` (`learner_profile`,`progress_tracking`,`school_data_sharing`,`kit_personalisation`,`research_aggregate`), `required` | UQ `code` | — | Names via `translations` |
| `policy_documents` | Versioned privacy notice / terms | `type`, `version`, `locale`, `body`, `effective_from`, `retired_at` | UQ `(type,version,locale)` | IX `(type,effective_from)` | Immutable once effective |
| `consent_records` | Evidence of consent or notice acknowledgement | `learner_id` FK null, `user_id` FK (who acted), `consent_purpose_id` FK, `policy_document_id` FK, `basis` (`guardian_consent`,`school_notice`), `status` (`granted`,`withdrawn`), `granted_at`, `withdrawn_at` null, `capture_method`, `ip_hash` | — | IX `(learner_id,consent_purpose_id,status)`, IX `user_id` | **Append-only:** withdrawal adds a new row/updates `withdrawn_at` only. Actor must hold `can_consent` (or be school staff for `school_notice`) |
| `data_requests` | Export / correction / deletion requests | `public_id`, `requester_user_id` FK, `learner_id` FK null, `type` (`export`,`correction`,`deletion`), `status`, `handled_by_user_id`, `due_on`, `completed_at`, `note` | UQ `public_id` | IX `(status,due_on)` | Deletion needs primary guardian re-authentication. Fulfilment logged |

## 6. Curriculum (all configurable, source-referenced)

No official identifiers are seeded. `official_code` columns are **nullable** and filled only from verified documents.

| Table | Purpose | Important columns | Keys / Unique | Indexes | Validation rules |
|-------|---------|-------------------|---------------|---------|------------------|
| `source_documents` | Registry of reference documents used for mapping | `title`, `issuer`, `edition`, `year`, `url` null, `file_media_asset_id` null, `licence_notes`, `reviewed_by`, `reviewed_at` | UQ `(title,edition)` | — | Cannot publish a framework without ≥1 reviewed source |
| `curriculum_frameworks` | Versioned root (e.g. one national document edition, or an AkabaGO internal framework) | `public_id`, `name`, `issuer`, `version`, `jurisdiction` (e.g. `national`, `international_reference`, `internal`), `precedence` (`primary`,`supplementary`), `status` (`draft`,`active`,`retired`), `source_document_id` FK null, `effective_from`, `effective_to` | UQ `(name,version)` | IX `status`, IX `(precedence,status)` | Only `active` frameworks are used in new assessments. **Rwanda's national curriculum is the primary framework**: at most one `primary` framework is `active` per education level at a time. International best-practice frameworks are `supplementary`, are shown as such, and may never override or relabel primary mappings |
| `learning_areas` | Subject/domain (e.g. literacy, numeracy; names from sources) | `framework_id` FK, `code`, `official_code` null, `domain` (`literacy`,`numeracy`,`other`), `parent_id` FK null (self), `sequence` | UQ `(framework_id,code)` | IX `(framework_id,domain)` | Domain drives which portal sections show |
| `learning_area_grade_levels` | Which grade levels a learning area applies to | `learning_area_id`, `grade_level_id` | PK `(learning_area_id,grade_level_id)` | IX `grade_level_id` | — |
| `learning_outcomes` | What learners should achieve (objective/unit outcome, type configurable) | `framework_id`, `learning_area_id`, `grade_level_id`, `outcome_type`, `official_code` null, `code`, `parent_id` null (self), `sequence` | UQ `(framework_id,code)` | IX `(learning_area_id,grade_level_id)` | Parent must share framework and area |
| `competencies` | Broader capability (subject or generic) | `framework_id`, `code`, `official_code` null, `kind` (`subject`,`generic`), `learning_area_id` null, `parent_id` null | UQ `(framework_id,code)` | IX `learning_area_id` | — |
| `skills` | **Smallest measurable skill**, the unit that activities practise and assessments rate | `framework_id`, `competency_id` FK, `code`, `official_code` null, `sequence`, `age_group_id` FK null | UQ `(framework_id,code)` | IX `competency_id`, IX `age_group_id` | Must belong to a competency |
| `outcome_skill` | Maps outcomes to skills | `learning_outcome_id`, `skill_id` | PK `(learning_outcome_id,skill_id)` | IX `skill_id` | — |
| `skill_prerequisites` | Optional ordering of skills | `skill_id`, `prerequisite_skill_id` | PK both | — | No self-reference, no cycles (checked in Action) |
| `topics` | Topic/subtopic tree | `framework_id`, `learning_area_id`, `grade_level_id`, `parent_id` null, `code`, `sequence` | UQ `(framework_id,code)` | IX `(learning_area_id,grade_level_id)` | Depth ≤ 3 |
| `topic_outcome` | Topic ↔ outcome | `topic_id`, `learning_outcome_id` | PK both | — | — |
| `age_groups` | Age bands (configurable) | `code`, `min_months`, `max_months` | UQ `code` | — | min < max |
| `languages` | Registry of languages. Each flag is independent, so one language can be an interface language, a content language, an instruction language, or any combination | `code` (ISO 639-1/-3, **rows are data, none assumed**), `name_native`, `is_ui_language` (interface), `is_content_language` (learning content), `is_instruction_language` (selectable as a language of instruction), `direction` | UQ `code` | — | Flags are set by Platform Admin. Enabling `is_ui_language` requires a complete reviewed UI string set |
| `language_of_instruction_settings` | **Language(s) in which a class is taught, as recorded by the school.** Stores configuration, never policy | `school_id`, `school_class_id`, `learning_area_id` FK null (null = whole class), `language_id` FK, `role` (`primary`,`secondary`), `starts_on`, `ends_on` null, `note` null, `source_document_id` FK null, `recorded_by_membership_id` | Composite FK `(school_class_id,school_id)`. UQ `(school_class_id,learning_area_id,language_id,starts_on)` | IX `(school_class_id,ends_on)`, IX `language_id` | **No default rows are seeded.** Language must have `is_instruction_language`. At most one `primary` per class/learning-area at a time. Never inferred from grade level. Absence means "not specified", not "default". Changes are dated, not overwritten (history kept) |
| `translations` | Generic translated **labels** for reference/curriculum entities (low volume, cached) | `translatable_type`, `translatable_id`, `locale`, `field`, `value` | UQ `(translatable_type,translatable_id,locale,field)` | IX `(translatable_type,translatable_id)` | Not used for learning content. Missing locale falls back |

## 7. Content and media

| Table | Purpose | Important columns | Keys / Unique | Indexes | Validation rules |
|-------|---------|-------------------|---------------|---------|------------------|
| `media_assets` **SD** | Uploaded files (images, audio, PDFs) | `public_id`, `kind` (`image`,`audio`,`pdf`,`video`), `disk`, `path`, `original_name`, `mime`, `size_bytes`, `sha256`, `duration_ms` null, `width`,`height` null, `scan_status` (`pending`,`clean`,`rejected`), `uploaded_by_user_id`, `school_id` null | UQ `public_id`. IX `sha256` | IX `(kind,scan_status)`, IX `school_id` | Allow-listed MIME **and** sniffed content type. Size limits per kind. Only `clean` assets are servable. Stored on the **private** disk with random names. Images re-encoded to strip metadata |
| `media_asset_translations` | Locale-specific alt text, transcript, caption | `media_asset_id` CASCADE, `locale`, `alt_text`, `transcript` | UQ `(media_asset_id,locale)` | — | Alt text required for published images |
| `content_items` **SD** | A learning unit (letter, word, picture, number, story, sentence, card face…) | `public_id`, `content_code` (human-readable, e.g. generated), `item_type`, `owner_user_id`, `school_id` null (null = platform library), `status`, `current_version_id` FK null | UQ `public_id`, UQ `content_code` | IX `(item_type,status)`, IX `school_id` | School-owned items are visible only to that school. Platform items need Content Admin approval |
| `content_item_versions` | Immutable version | `content_item_id`, `version_no`, `status` (`draft`,`in_review`,`approved`,`published`,`retired`), `created_by`, `reviewed_by`, `approved_by`, `published_at`, `change_note` | UQ `(content_item_id,version_no)` | IX `(content_item_id,status)` | **Published rows are read-only** (Action guard + DB trigger). Author ≠ approver |
| `content_item_version_translations` | Language rows | `content_item_version_id` CASCADE, `locale`, `title`, `text`, `pronunciation_hint`, `review_status` (`machine`,`needs_review`,`reviewed`), `reviewed_by`, `reviewed_at` | UQ `(content_item_version_id,locale)` | IX `(locale,review_status)` | Cannot publish a Kinyarwanda row as `reviewed` without a reviewer |
| `content_item_version_assets` | Media attached to a version, per role/locale | `content_item_version_id`, `media_asset_id`, `role` (`image`,`audio`,`card_front`,…), `locale` null, `sort` | UQ `(content_item_version_id,role,locale,sort)` | IX `media_asset_id` | Audio assets require locale |
| `content_item_skills` | Curriculum link | `content_item_id`, `skill_id` | PK both | IX `skill_id` | — |
| `content_packs` | Named bundle (kit/pack) | `public_id`, `pack_code`, `kind` (`digital`,`printable`,`both`), `grade_level_id` null, `status` | UQ `pack_code` | IX `kind` | — |
| `content_pack_versions` | Immutable pack release | `content_pack_id`, `version_no`, `locale`, `term_label`, `published_at`, `status`, `supersedes_id` null | UQ `(content_pack_id,version_no,locale)` | IX `status` | Printed packs show code+version+language+level+term (from these columns) |
| `content_pack_items` | Items in a pack version | `content_pack_version_id`, `content_item_version_id`, `sort` | PK `(content_pack_version_id,content_item_version_id)` | IX `content_item_version_id` | Items must be published |

## 8. Learning activity engine

| Table | Purpose | Important columns | Keys / Unique | Indexes | Validation rules |
|-------|---------|-------------------|---------------|---------|------------------|
| `activity_types` | Registry of engine types (letter-sound match, listen-and-choose, tracing, counting, sentence builder, sequencing…) | `key`, `handler` (PHP class), `config_schema_version`, `is_active` | UQ `key` | — | Each type owns a JSON schema validating `config` |
| `activities` **SD** | Playable activity | `public_id`, `activity_code`, `activity_type_id`, `learning_area_id`, `grade_level_id`, `difficulty`, `estimated_minutes`, `school_id` null, `status`, `current_version_id` null | UQ `activity_code` | IX `(learning_area_id,grade_level_id,status)` | Platform activities need approval |
| `activity_versions` | Immutable version | `activity_id`, `version_no`, `config` JSON (validated against type schema), `status`, `published_at`, `created_by`, `approved_by` | UQ `(activity_id,version_no)` | IX `(activity_id,status)` | Published read-only. Config validated on save |
| `activity_version_translations` | Instructions per language | `activity_version_id` CASCADE, `locale`, `title`, `instructions`, `instruction_audio_asset_id` null, `review_status` | UQ `(activity_version_id,locale)` | — | Same review rules as content |
| `activity_version_items` | Content used by a version | `activity_version_id`, `content_item_version_id`, `role`, `sort` | UQ `(activity_version_id,role,sort)` | IX `content_item_version_id` | — |
| `activity_skills` | Skills practised | `activity_id`, `skill_id` | PK both | IX `skill_id` | ≥1 skill to publish |
| `activity_attempts` | One play-through | `public_id`, `client_uuid`, `learner_id`, `activity_version_id`, `assignment_learner_id` null, `device_id` null, `content_language_id` FK null (language the content was presented in), `occurred_at`, `started_at`, `completed_at` null, `duration_seconds`, `outcome` (`completed`,`abandoned`), `support_level` (`independent`,`prompted`,`assisted`) null, `received_at` | UQ `client_uuid` | IX `(learner_id,occurred_at)`, IX `(activity_version_id)`, IX `assignment_learner_id` | **Append-only.** No score ranking. Idempotent upsert by `client_uuid` |
| `activity_attempt_responses` | Per-item responses (optional detail) | `activity_attempt_id` CASCADE, `item_key`, `response` JSON, `is_correct` null, `response_ms`, `sequence` | UQ `(activity_attempt_id,sequence)` | — | Stored only if the activity type needs analysis |
| `assignments` **SD** | Teacher-created task | `public_id`, `school_id`, `created_by_membership_id`, `title`, `instructions`, `kind` (`class`,`home`), `due_on` null, `suggested_minutes` null, `published_at` null | Composite FK `(created_by_membership_id,school_id)` | IX `(school_id,published_at)` | Teacher must be assigned to targeted classes |
| `assignment_targets` | Who it targets | `assignment_id`, `school_id`, `school_class_id` null, `learner_id` null | Composite FK `(school_class_id,school_id)` | IX `school_class_id`, IX `learner_id` | Exactly one of class or learner set (CHECK constraint) |
| `assignment_items` | What to do | `assignment_id`, `activity_id` null, `content_pack_version_id` null, `sort` | — | — | Exactly one of activity/pack |
| `assignment_learners` | Materialised per-learner copy (needed for sync and progress) | `public_id`, `client_uuid` null, `assignment_id`, `learner_id`, `status` (`assigned`,`in_progress`,`done`,`excused`), `assigned_at`, `completed_at` | UQ `(assignment_id,learner_id)` | IX `(learner_id,status)` | Created at publish and when a learner joins the class |
| `assignment_feedback` | Guardian feedback on home practice | `public_id`, `client_uuid`, `assignment_learner_id`, `guardian_user_id`, `completion_mode` (`independent`,`needed_help`,`not_done`), `minutes_spent` null, `note` null, `occurred_at` | UQ `client_uuid` | IX `assignment_learner_id` | Guardian must hold active guardianship with `can_view_progress` |
| `learner_notes` **SD** | Teacher→guardian feedback or observation notes | `public_id`, `learner_id`, `author_user_id`, `school_id` null, `visibility` (`staff`,`guardians`), `body` | UQ `public_id` | IX `(learner_id,visibility,created_at)` | **No diagnostic or labelling language** (guidance text and moderation prompt). Staff-only notes never shown to parents |

## 9. Assessment and progress

| Table | Purpose | Important columns | Keys / Unique | Indexes | Validation rules |
|-------|---------|-------------------|---------------|---------|------------------|
| `rating_scales` | Configurable descriptive scale | `code`, `framework_id` null | UQ `code` | — | — |
| `rating_scale_levels` | Levels (e.g. "not yet / developing / secure"; names via `translations`) | `rating_scale_id`, `code`, `sequence`, `is_meeting_expectation` | UQ `(rating_scale_id,code)`, UQ `(rating_scale_id,sequence)` | — | Seeds are **placeholders**, pending curriculum advisor. No numeric ranking exposed to parents |
| `assessments` **SD** | Assessment definition | `public_id`, `title`, `kind` (`baseline`,`formative`,`termly`,`observation`), `framework_id`, `grade_level_id`, `learning_area_id` null, `rating_scale_id`, `school_id` null, `created_by_user_id`, `status` | UQ `public_id` | IX `(school_id,status)`, IX `(grade_level_id,learning_area_id)` | Platform templates copied (not shared) when a school customises them |
| `assessment_criteria` | What is observed | `assessment_id`, `skill_id`, `outcome_id` null, `descriptor` (translations), `sequence` | UQ `(assessment_id,skill_id)` | IX `skill_id` | Skill must belong to the assessment's framework |
| `assessment_sessions` | One learner assessed on one occasion | `public_id`, `client_uuid`, `assessment_id`, `learner_id`, `school_id` null, `school_class_id` null, `term_id` null, `assessed_by_user_id`, `assessed_on`, `assessment_language_id` FK null (language the assessment was **conducted** in, so results are interpreted in context), `status` (`draft`,`final`), `notes` null | UQ `client_uuid`. Composite FK `(school_class_id,school_id)` | IX `(learner_id,assessed_on)`, IX `(school_id,school_class_id,term_id)` | Assessor must have access via the learner-visibility rule at save time. `final` is immutable |
| `assessment_results` | Rating per criterion | `assessment_session_id`, `assessment_criterion_id`, `rating_scale_level_id`, `evidence_note` null, `supersedes_id` null | UQ `(assessment_session_id,assessment_criterion_id)` | IX `assessment_criterion_id` | Corrections create a **new session** (or `supersedes_id`). History is never overwritten |
| `learner_skill_progress` | **Derived** current state | `learner_id`, `skill_id`, `rating_scale_level_id`, `last_assessed_at`, `last_practised_at`, `evidence_count`, `source_result_id` | UQ `(learner_id,skill_id)` | IX `(skill_id,rating_scale_level_id)` | Rebuildable from results + attempts at any time (a command exists). Competency-level views aggregate at query time |

## 10. Kits, QR, notifications, audit, sync

| Table | Purpose | Important columns | Keys / Unique | Indexes | Validation rules |
|-------|---------|-------------------|---------------|---------|------------------|
| `kit_templates` | Card layouts (page size, grid, branding) | `code`, `name`, `layout` JSON, `status` | UQ `code` | — | Renders through `PdfRenderer` |
| `generated_kits` | A rendered personalised PDF package | `public_id`, `requested_by_user_id`, `learner_id` null, `school_class_id` null, `school_id` null, `content_pack_version_id`, `kit_template_id`, `content_language_id` FK, `status` (`queued`,`generated`,`failed`), `media_asset_id` null (PDF), `recommendation_snapshot` JSON (skills + reasons), `generated_at`, `expires_at` | UQ `public_id` | IX `(learner_id,generated_at)`, IX `status` | Teacher reviews before status `generated`. Download links are signed and expire |
| `generated_kit_items` | Exact items included | `generated_kit_id` CASCADE, `content_item_version_id`, `sort` | PK both | IX `content_item_version_id` | — |
| `kit_issues` | Printed-copy ledger (so superseded cards can be notified) | `generated_kit_id`, `issued_to_user_id` null, `school_id` null, `quantity`, `issued_on` | — | IX `generated_kit_id` | Powers "replacement recommended" notices |
| `qr_tokens` | Opaque QR targets | `token` (random, 12+ chars, UQ), `target_type` (`content_item`,`content_pack_version`), `target_id`, `revoked_at` null, `created_at` | UQ `token` | IX `(target_type,target_id)` | **Contains no personal data**; redirects to the latest published version. Revocable |
| `notification_preferences` | Channel opt-ins | `user_id`, `type`, `channel`, `enabled` | UQ `(user_id,type,channel)` | — | Safeguarding and legal notices cannot be disabled |
| `audit_logs` | Append-only security/privacy log | `id`, `occurred_at`, `actor_user_id` null, `actor_role`, `school_id` null, `action`, `subject_type`, `subject_id`, `learner_id` null, `ip_hash`, `user_agent`, `changes` JSON (sanitised, no secrets) | PK id | IX `(learner_id,occurred_at)`, IX `(actor_user_id,occurred_at)`, IX `(action,occurred_at)`, IX `school_id` | The application DB user has **INSERT/SELECT only**. No update/delete. Retention separate from learner data |
| `sync_batches` | Idempotency and diagnostics for offline pushes | `device_id`, `batch_uuid`, `received_at`, `status`, `counts` JSON | UQ `(device_id,batch_uuid)` | — | Phase 8 |

**Events to audit (minimum):** sign-in/out and 2FA changes, role/membership changes, guardianship and consent changes, **every read of a learner record by a user who is not a guardian of that learner** (staff access, admins), exports, deletion requests, content publication, kit generation, impersonation (if ever allowed), failed access attempts.

## 11. Later phases (sketch only, not frozen)

| Group | Tables | Notes |
|-------|--------|-------|
| Billing (Phase 10) | `plans`, `plan_entitlements`, `subscriptions` (polymorphic: school or user), `invoices`, `payments`, `payment_events` | Entitlements are **feature flags and limits**, not hardcoded plan names. Core foundational learning remains free |
| Rewards and marketplace (Phase 11) | `contributions`, `coin_ledger_entries` (**append-only**, balance derived), `reward_policies`, `redemptions`, `marketplace_listings`, `marketplace_sales`, `creator_payouts` | Ledger, audit and fraud signals designed before launch. Internal points only |
| Reporting | Start with queries/views over existing tables. Add summary tables (`daily_learner_activity`, `class_skill_snapshot`) **only when measured need appears** | Avoids premature denormalisation |

## 12. Cross-cutting rules

1. **School isolation:** every `school_id` table is scoped, and composite FKs prevent cross-school references (see 01 §5).
2. **No duplication:** progress is derived. School/class names come from their tables. Content text lives only in translation rows.
3. **Retention:** soft delete first, then scheduled purge per policy (03 §3). `audit_logs` outlive learner data but hold only IDs, not names.
4. **Indexing discipline:** every FK is indexed (explicitly or as the leading column of a composite). Reporting indexes are added only after `EXPLAIN` on real query shapes.
5. **Seeders:** reference data only (roles, locations when sourced, placeholder scales marked `is_placeholder`). **No invented curriculum, no language-of-instruction defaults, no assumed launch languages.** Language rows are created by an administrator after Q2 is answered.
6. **Nothing identifiable about a child exists before authorisation (D14).** Enforced by schema (no child-detail columns on `provisional_enrollments` or `class_join_requests`, no `pending` learner state) and by an Action-level guard plus a test that attempts to create a learner without consent and expects failure.
7. **Language fields are never reused across concepts.** `users.locale` = interface. `learners.content_language_id`, translation rows, attempts, assessments, kits = content. `language_of_instruction_settings` = instruction.
