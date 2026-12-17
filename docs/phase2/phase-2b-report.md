# Phase 2B: Guardians, Provisional Enrolment, Consent and Learner Activation

Builds on `phase-2a-report.md`. **Everything here is implemented and tested, but real children must not be registered until the legal review in `legal-review.md` is complete.** In production the application enforces that (see below).

## What exists

| Area | Delivered |
|------|-----------|
| Invitation | A teacher (of that class) or school admin invites a guardian by **email only**. No child information is accepted or stored. The record holds class, an opaque reference code, the encrypted guardian email and a hashed one-time token. An email with the school, class and private link is sent |
| Guardian journey | Opens the link, sees school and class only, **reads the privacy notice before anything is asked**, creates an account (or signs in if one exists), enters the child's details, ticks **each** required consent, submits |
| Activation | **One transaction** creates the child profile, the guardianship, the consent records (with the notice version), the class enrolment and closes the invitation, erasing the guardian email. Any failure leaves nothing behind. A row lock stops a double click creating two children |
| Access | `Learner::visibleTo()` is the only sanctioned query. Guardians see their children. Admins and teachers see **display names only** of children enrolled in their active school, and teachers only for classes they currently teach. Platform staff and content admins see nothing |
| Guardian rights | Withdraw consent (child leaves classes at once, staff lose access) and permanently delete (typed confirmation; consent proof kept without the link to the child) |
| Retention | Daily scheduled job expires old invitations, erases contacts, deletes rows 30 days after closing |
| Audit | Child activation, consent withdrawal, deletion, roster views (count only), invitations. Names never enter the audit log |
| Dev tooling | `akabago:dev-invite` (local only), `scripts/e2e-people.mjs` (browser check) |

**Deferred to 2C:** class join codes and join requests, language-of-instruction settings and the `languages` registry (Q11), staff management screens (**school staff screen delivered later:** see `docs/phase2/staff-management.md`). **Data export was delivered later:** a guardian can download everything held about their child as JSON from the child page (password confirmation first; other adults not named; each download audited). Test: `ChildDataExportTest`; browser check: `scripts/e2e-export.mjs`. **Correction was delivered later too:** the guardian edits the child's name and birth month/year directly on the child page (active profiles only, `can_manage_profile` required; the audit entry lists the changed fields, never the values). Tests: `CorrectProfileTest` (6); browser check: `scripts/e2e-correct.mjs`.

## The production safeguard

`ConsentService` uses only `approved` privacy notices when `APP_ENV=production`. The seeded notices are `draft`, so the invitation page shows "not available yet" and `ActivateLearner` refuses. Approving a notice is a data change, not a code change.

## Decisions

| # | Decision | Reason |
|---|----------|--------|
| H1 | **The invitation is not a separate table.** Token hash, expiry and status live on `provisional_enrollments` (amends Phase 0 `invitations` for this flow) | One fewer table and no way for them to drift apart |
| H2 | **Learners are not school-scoped; enrolments are.** Staff access flows through `LearnerEnrollment` plus current class assignment | Children can move schools and exist without one |
| H3 | **The guardian page is guardian-only.** Staff reach a child only through a roster and see a display name | Found in testing: the first version reused the general visibility rule and let staff open the guardian page |
| H4 | **Birth year and month only**, both optional, never a full date | Data minimisation |
| H5 | **The privacy notice is shown before account creation** | A guardian should read it before giving a name and password. Found in review |
| H6 | **`InvitationResolver` is the single place** that reads school-scoped rows without a school context, comparing a hashed high-entropy token | The person following a link is not signed in yet |
| H7 | **Consent records can only change to record a withdrawal** (model guard) | Evidence must not be rewritable |
| H8 | **Email stored encrypted, plus a keyed hash** for duplicate detection, and erased when the invitation closes | Contacts of adults are personal data too |
| H9 | **Production lock on draft notices** (above) | Honours gate A8 in code, not by pausing |

## Testing

- **216 PHPUnit tests, 2,676 assertions** (all passing). Pint and Larastan level 6 clean.
- Highlights: exact-column test for `provisional_enrollments`; the activation transaction rolled back by an injected failure; each consent required individually; a full learner-access matrix (guardian, admin, teacher, other school, platform staff, content admin, suspended user, ended assignment, left class, archived child, suspended school, dual-role user); only-the-guardian rights; production draft-notice lock; token never stored; contact erased; retention job.
- **Browser end-to-end** (`scripts/e2e-people.mjs`, real Livewire requests): 16 checks across guardian, teacher and withdrawal/deletion. No JavaScript errors, no 5xx.
- **Findings from testing that became fixes:** staff could open the guardian page for a child; notice appeared only after account creation; birth month accepted without a year; leaked template text in a view (caught by review, now a regression test); notification property clashed with Laravel's own.

## Running it

```bash
php artisan migrate
php artisan db:seed
php artisan db:seed --class=DevelopmentSeeder
php artisan akabago:dev-invite "DEMO Class One-A" --email=parent@example.test
```

Open the printed link. Sign in as `teacher-one@example.test` (password `demo-password-123`) and open **My classes** to see the roster.
