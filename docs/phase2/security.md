# Security (Phase 2A and 2B)

Extends `docs/phase1/security.md`. Phase 2A now stores real account data (names, emails, password hashes) and school structure. **Phase 2B adds child profiles**, so the points below marked 2B matter most. In production they are locked behind an approved privacy notice (see `legal-review.md`).

## Added and tested

| Control | Where | Tested by |
|---------|-------|-----------|
| School isolation in five layers (scope, visibility, policy, service layer, database) | `app/Support/Tenancy`, `app/Modules/Schools` | `IsolationMatrixTest`, `SchoolScopeTest`, `ClassVisibilityTest`, `SchoolActionsTest`, `DatabaseIntegrityTest`, `LivewirePagesTest` |
| Fail-closed tenancy: no active school means no rows | `SchoolScope` | `SchoolScopeTest` |
| Active school re-validated on every request. Tampered session values ignored | `ActiveSchoolResolver` | `IsolationMatrixTest::…session_names_school_b`, `SwitchSchoolTest` |
| Livewire tamper resistance: ids from the browser are resolved through scoped queries | Actions, `ClassesPage` | `LivewirePagesTest` |
| Login throttling (5 per minute per email and IP) | `IdentityServiceProvider` | `AuthenticationTest::test_repeated_failures_are_throttled` |
| Constant-time sign in, identical error for unknown email, wrong password and suspended account | `Fortify::authenticateUsing` | `AuthenticationTest` |
| No public registration | Fortify features | `test_there_is_no_public_registration` |
| Password reveals nothing about account existence on reset | Fortify + `passwords.php` | `test_the_forgot_password_screen_never_reveals…` |
| Passwords: minimum 12 characters (production also: mixed case, numbers, not in known breaches) | `AppServiceProvider` | `test_a_password_can_be_reset…` |
| Suspended user signed out immediately | `SetCurrentSchool` | `test_a_suspended_account_is_signed_out…` |
| Append-only audit trail with hashed IPs and stripped secrets | `AuditLogger`, `AuditLog` | `AuditLogTest`, `AuthenticationTest` |
| Sensitive attributes never serialised | `User` `#[Hidden]` | `test_sensitive_attributes_are_never_serialised` |
| Unguessable public identifiers (ULID) in URLs | `HasPublicId` | `test_public_ids_are_ulids…` |
| Safe language redirect (same-site only) | `LanguagePreferenceController` | `test_the_language_switch_rejects…` |
| Console-only creation of administrators, no password shown | `CreateSuperAdmin` | `CreateAdminCommandTest` |
| Demo data cannot be created outside local/testing | `DevelopmentSeeder` | `SeedingSafetyTest` |

## Added in 2B

| Control | Where | Tested by |
|---------|-------|-----------|
| No child data before consent: provisional enrolment has a fixed column list | `ProvisionalEnrollment::ALLOWED_COLUMNS` | `ProvisionalEnrollmentTest` |
| Activation is atomic and single-use, under a row lock | `ActivateLearner` | `ActivationTest` (injected failure, reuse, expiry) |
| Every required consent individually ticked, none pre-selected | `ActivateLearner`, view | `ActivationTest`, `InvitationPageTest` |
| Invitation token stored only as a hash, compared in one place, never logged | `InvitationResolver` | `ProvisionalEnrollmentTest` |
| Guardian email encrypted at rest, erased when the invitation closes, masked for staff | `ProvisionalEnrollment`, actions | `ProvisionalEnrollmentTest`, `ActivationTest`, `ClassRosterTest` |
| Single sanctioned learner query with defined access paths | `Learner::visibleTo` | `LearnerAccessTest` (full matrix) |
| Guardian page is guardian-only and returns 404 to everyone else | `ChildPage` | `GuardianRightsTest` |
| Withdrawal removes staff access immediately. Deletion erases the profile and keeps anonymous consent proof | `WithdrawConsent`, `DeleteLearner` | `GuardianRightsTest` |
| Consent records cannot be rewritten | `ConsentRecord` | `LearnerAccessTest` |
| Children's names never enter the audit log. Roster views are logged by count | `AuditLogger` callers | `ClassRosterTest`, `ActivationTest`, `GuardianRightsTest` |
| Livewire ids and tokens are locked against tampering | `#[Locked]` properties | `InvitationPageTest`, `GuardianRightsTest` |
| Invitation links throttled (30/min) | `routes.php` | `InvitationPageTest::test_guessing_invitation_links_is_throttled` |
| Retention job scheduled daily | `PurgeProvisionalEnrollments` | `RetentionTest` |
| Drafts cannot register children in production | `ConsentService` | `ActivationTest`, `InvitationPageTest` |

## Added in 3A (curriculum)

| Control | Where | Tested by |
|---------|-------|-----------|
| No curriculum, class level or language policy exists until deliberately created | `DatabaseSeeder`, `LanguageReferenceSeeder` | `CurriculumGovernanceTest::test_the_default_seeders_create_no_curriculum…` |
| Records of two frameworks can never be linked (composite foreign keys) | Migration | `CurriculumIntegrityTest` |
| Only one active primary framework per level, enforced by the database | `active_primary_slot` | `CurriculumIntegrityTest`, `CurriculumGovernanceTest` |
| Only national frameworks may be primary | `CreateFramework` | `CurriculumGovernanceTest` |
| Two-person rule on source documents. Publishing limited to content admins and the super admin | `SourceDocumentPolicy`, `FrameworkPolicy` | `CurriculumGovernanceTest`, `CurriculumPagesTest` |
| CSV import validated fully before writing, all-or-nothing, size and row limits, control characters stripped, file never stored | `CurriculumCsvParser`, `ImportFrameworkCsv` | `CurriculumImportTest`, `CurriculumPagesTest` |
| Uploaded file type and size restricted | `ManageCurriculumPage` | `CurriculumPagesTest` |
| Unreviewed wording visibly marked | Views | `CurriculumPagesTest` |
| Wording two-person rule: the last editor cannot approve, any edit withdraws approval, bulk approval skips own wording | `EditLabel`, `ReviewLabel` | `LevelsAndWordingTest` |
| Label edits are limited to curriculum record types, scoped to the chosen framework | `EditLabel`, `ReviewWordingPage` | `LevelsAndWordingTest` |
| Validation errors are visible to the user, not only present in the error bag | `x-form.errors` | `LevelsAndWordingTest::test_validation_errors_are_visible…` |

## Added in 3B (content and uploads)

| Control | Where | Tested by |
|---------|-------|-----------|
| File type decided by real bytes. Images re-encoded to WebP (metadata removed, disguised payloads removed). SVG refused | `MediaStorage` | `MediaStorageTest` (12 cases) |
| Size, dimension and pixel limits checked before decoding | `MediaStorage` | `MediaStorageTest` |
| Files stored on the private disk under random names. No public path | `MediaStorage` | `MediaStorageTest`, `MediaAccessTest` |
| Only the media controller serves files. Published media to signed-in users, everything else to content staff. Denials are plain 404 | `MediaController` | `MediaAccessTest` (11 cases) |
| Unpublished media is never cached by the browser. Published media is cacheable privately | `MediaController` | `MediaAccessTest`, browser run |
| Response headers: real content type, `nosniff`, sandboxing CSP, `Vary: Cookie` | `MediaController` | `MediaAccessTest` |
| A failed upload request leaves no orphan file | `ContentItemPage`, `MediaStorage::discardIfUnused` | `ContentPagesTest` |
| Published content is immutable and its history cannot be deleted | Models | `ContentWorkflowTest` |
| Two-person rules on wording review and approval | `AdvanceContentVersion` | `ContentWorkflowTest`, browser run |
| Language registry changes are audited. New languages start with nothing enabled | `UpdateLanguage` | `ContentPagesTest` |

## Gaps that must be closed (updated list)

| Gap | Close before |
|-----|--------------|
| ~~Two-factor authentication not enforced~~ **Done**: authenticator-app setup at `/app/security`, sign-in challenge, recovery codes (shown once), and a middleware that confines staff (platform roles, school administrators, teachers) to that page until they enrol. `TWO_FACTOR_ENFORCE` (default true) may be false only locally. Still open: no email/SMS fallback, recovery is by recovery codes, or on the server by `php artisan akabago:reset-two-factor <email> --reason=lost-device` (clears the authenticator, signs the person out everywhere, audited with a reason code; there is deliberately no web screen, and the operator must verify the requester by a trusted channel first), guardians are encouraged but not forced, and a staff member's Livewire update requests are allowed through the gate (they can only reach the setup page's component). | Decide who may run the reset command in production |
| **No Content-Security-Policy** (carried over from Phase 1) | Before any real learner data |
| **Audit table is append-only in the application only.** In production the database user must also lack `UPDATE`/`DELETE` on `audit_logs` (needs a separate privileged migration user) | Production deployment |
| **No email delivery configured** (mail driver is `log`). Password-reset links work only through the log or the console command output | Before staff use real accounts |
| **Rate limiting covers login only.** Password reset requests use Fortify's defaults | Before public exposure |
| **`TrustProxies` not configured** (client IPs and HTTPS detection behind a proxy) | First deployment behind a proxy |
| **Session fixation / concurrent session policy** not reviewed beyond Laravel defaults | Security review before pilot |
| **No account lockout or alerting** beyond throttling and the audit trail | Before pilot |
| **Audit coverage is partial**: reads of learner data will need logging when learners exist (2B). School/year/class edits and deletions are not yet possible, so not yet audited | 2B / when editing is added |
| **Independent security review and penetration test** | Before pilot go-live |
| ~~No antivirus on uploads~~ **Implemented, needs ClamAV deployed:** `ClamAvMediaScanner` (clamd INSTREAM over a unix/TCP socket, structure checked first, **fails closed** if the scanner is down). In production, with no scanner configured, uploads are **refused** (`MEDIA_REQUIRE_ANTIVIRUS` defaults to true there). Verify with `php artisan akabago:media-scan-check` (clean sample passes, EICAR is flagged). Verified against a stand-in daemon and unit tests, **not yet against a real clamd**. Malware hits are audited by hash and signature name only | Run clamd + `freshclam` (signature updates) in production, then `akabago:media-scan-check` |
| **No audio length limit or re-encoding** | Before audio is used by children's activities |
| **Livewire leaves a ~100-byte metadata file** (original name, size, type; no file content) in `storage/app/private/livewire-tmp` for each browser upload until its own 24-hour cleanup. The uploaded bytes themselves are deleted as soon as they are read | Accept (private disk, no content), or add a scheduled purge |
| **The browser cache of PUBLISHED media persists for an hour after sign-out** on a shared device (it is non-personal learning material) | Accept, or shorten the lifetime |
| ~~No screen to mark translations as reviewed~~ **Closed:** wording review screen with a two-person rule | Done |
| ~~No screen to create education or class levels~~ **Closed:** levels screen | Done |
| **Approval of wording is an attestation.** The system cannot verify that a native speaker really checked it | Operational procedure |
| **A single administrator who is both content admin and super admin** can still create and, with a second account, review. The two-person rule needs two distinct people | Operational procedure |
| **Legal review** of consent model, notice wording, retention and data location (`legal-review.md`) | **Before any real child is registered** |
| **Link-holder = guardian.** Whoever has the invitation link can accept it (no identity check). Single use, expiring, hashed and rate limited, but a forwarded email would work | Counsel decision L2 |
| **Platform user administration:** suspend/reactivate/clear authenticator from the web, with re-entered password, fixed reasons, audit by code only. See `docs/phase2/user-administration.md` | Done |
| **Demo seeder** refuses to run outside local/testing, is repeatable and non-destructive, uses a reserved address domain and unique per-account credentials in a git-ignored file. See `docs/demo-environment.md` | Done |
| **Audit log viewer** for platform staff (read-only, filterable, itself audited). See `docs/phase2/user-administration.md` | Done |
| **Security review 2** found and fixed 10 issues including a roster tamper hole and host-header link poisoning; see `docs/phase2/security-review-2.md`. Open: CSP reporting, independent pen test | Review by a third party before launch |
| **Additional caregivers:** limited, revocable, notice acknowledged before access, paused (never transferred) if the primary guardian's account is closed, address erased on close, forwarded links useless; notice wording needs counsel. See `docs/phase2/caregivers.md` | Counsel review |
| **In-app notifications** carry codes and class/item names only, never child data; see `docs/phase2/notifications.md` | Done |
| **Email delivery:** implemented (queued, encrypted, translated); provider not chosen. See `docs/phase2/email-delivery.md` | Provider and DNS before pilot |
| ~~No data export or correction flow for guardians~~ **Done:** export (`ChildDataExport`) and direct correction (`CorrectLearnerProfile`, audited by field name only, never values). Not built: a request queue for school-held records, which is unnecessary while the guardian manages the profile | Done |
| **Sessions of guardians are not separately limited or re-authenticated** before deleting a child (a typed name is required, not the password) | Before pilot |
| **Email delivery** is still the log driver, so invitations are not actually delivered | Before any pilot |
| **No account recovery path for a guardian who loses access to the invited mailbox** | Before pilot |

## Phase 3C additions (learner mode and activities)
- Learner mode is entered only with the adult's PIN (hashed, throttled); leaving needs the PIN. A middleware confines the session to `learn.*`, media and Livewire routes and re-checks the child and guardianship on every request.
- The attempt endpoint takes identity and language from the session, recomputes correctness, accepts only items of the live version, and is idempotent by `client_uuid`.
- Known gaps: PIN is not a strong control against a determined adult-level attacker on a shared device; no antivirus on audio uploads; no CSP yet.
