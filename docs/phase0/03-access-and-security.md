# 03 Roles, Permissions, Security and Privacy

## 1. Authorisation model

Two mechanisms, each used for what it does well:

| Mechanism | Used for | Example |
|-----------|----------|---------|
| **Roles/permissions** (spatie/laravel-permission, teams = school) | *What kind of actor are you, and where?* | `teacher` in School A; `content_admin` globally |
| **Policies + relationship scopes** | *Can you touch this specific record?* | Parent may view learner 123 only through an active guardianship |

Rule: **a permission never grants access to a record by itself.** The Policy also verifies the relationship (school, class assignment, guardianship). *Why:* roles alone cannot express "parent of this child", which is the highest-risk access rule in the system.

Permission naming: `module.resource.action` (e.g. `assessment.results.create`, `content.versions.publish`).

## 2. Roles and permissions matrix

Legend: **●** allowed within scope · **○** read-only within scope · **—** no access. "Scope" is shown in the notes column.

| Capability | Super Admin | Platform Admin | Content Admin | School Admin | Teacher | Parent | Scope notes |
|-----------|:--:|:--:|:--:|:--:|:--:|:--:|-------------|
| Create/manage Super Admins | ● | — | — | — | — | — | CLI/seeded only |
| Manage platform admins & content admins | ● | ● | — | — | — | — | |
| Onboard/suspend schools | ● | ● | — | — | — | — | |
| Manage own school profile, years, terms | ● | ● | — | ● | — | — | School Admin: own school |
| Manage classes | ● | ● | — | ● | ○ | — | Teacher sees assigned classes |
| Invite/manage teachers | ● | ● | — | ● | — | — | Own school |
| Assign teachers to classes | ● | ● | — | ● | — | — | |
| Create **provisional enrolment** (school-initiated; no child data) | ● | ● | — | ● | ● | — | Teacher: own classes. Holds class + guardian contact + opaque code only |
| Activate a learner profile (create child details) | — | — | — | — | — | ● | **Only the authorising guardian**, in the same step as giving consent. Staff cannot create an identifiable learner before this (D14) |
| Add an already-active learner to a class (staff-side) | ● | ● | — | ● | ● | — | Only after the guardian has approved the link (join request or invitation) |
| Create learner (home) | — | — | — | — | — | ● | Own family |
| View learner profile | ● (audited) | ● (audited) | — | ● | ● | ● | Admin: school learners. Teacher: assigned classes. Parent: own children |
| Edit learner profile | ● (audited) | ● (audited) | — | ● | ○ | ● | Parent needs `can_manage_profile` |
| Manage guardianships/caregivers | ● (audited) | ● (audited) | — | ○ | — | ● | Parent needs `can_manage_caregivers` |
| Give/withdraw consent | — | — | — | — | — | ● | Needs `can_consent` |
| Approve class join request | — | — | — | ● | ● | — | Teacher: own classes |
| Manage curriculum frameworks | ● | ● | ● | — | — | — | Publish needs reviewed source |
| View curriculum | ● | ● | ● | ○ | ○ | ○ | Parents see skill names in plain language |
| Create/edit content (platform library) | ● | ○ | ● | — | — | — | |
| Review/approve/publish content | ● | ○ | ● | — | — | — | Author ≠ approver |
| Create school-private content | — | — | — | ● | ● | — | Own school. Approval policy per school |
| Create activities | ● | ○ | ● | ● | ● | — | School ones are school-scoped |
| Play activities (learner mode) | — | — | — | — | ● | ● | Via adult session + learner profile |
| Create assessments (own) | ● | ○ | ● | ● | ● | — | |
| Record assessment results | — | — | — | ● | ● | — | Assigned learners only |
| View assessment history | ● (audited) | ● (audited) | — | ● | ● | ● | Parent: plain-language summary, own child, `can_view_progress` |
| Create/publish assignments | — | — | — | ● | ● | — | Own classes |
| Submit home-practice feedback | — | — | — | — | — | ● | Own child |
| Generate personalised kit PDF | ● | ○ | ○ | ● | ● | ○ | Parent: pre-approved/sample kits only |
| Manage QR tokens | ● | ● | ● | — | — | — | |
| School reports/dashboards | ● | ● | — | ● | ○ | — | Teacher: own classes |
| Platform analytics (aggregate only) | ● | ● | ○ | — | — | — | No learner-level data |
| View audit logs | ● | ● | — | ○ | — | — | School Admin: own school only |
| Export / delete learner data | ● (on request) | ● (on request) | — | ○ | — | ● | Deletion needs primary guardian re-auth |
| Manage subscriptions / billing | ● | ● | — | ● (school) | ● (own, later) | ● (family, later) | Phase 10 |
| Rewards / marketplace | ● | ● | ○ | ○ | ● | — | Phase 11 |

Special rules:

- **Content Admin never sees learners.** Their portal has no learner data and the learner-visibility scope returns nothing for them.
- **Super Admin and Platform Admin** access to learner data is permitted for support but **audited on every read**, requires a recorded reason, and is a time-boxed "support session". Day-to-day work needs none.
- **Teachers** see only learners with an active enrolment in a class they are currently assigned to. When the assignment ends, access ends.
- **Parents** see only their children, and only fields allowed by their guardianship flags. A caregiver with `can_view_progress=false` sees the profile but not progress.
- **Learners** have no account. Learner mode is a restricted session under an adult.

## 3. Security and privacy architecture

### 3.1 Authentication and sessions
See 01 §6. Key controls: mandatory 2FA for Super/Platform/Content admins, Fortify throttling, uncompromised-password check, re-auth for sensitive actions, adult PIN for leaving learner mode, device list and revocation.

### 3.2 Authorisation
Layered isolation (01 §5), Policies on every model, route-model binding via `public_id`, `Learner::visibleTo()` as the only learner query entry point, mass-assignment protection, and CI isolation tests.

### 3.3 Child privacy by design

| Principle | Implementation |
|-----------|----------------|
| Data minimisation | Child profile = display name, optional names, birth date/year, content-language preference, preset avatar. No photo, address, phone, national ID, health or disability fields. Home language withheld until legal review (Q12). Provisional enrolments hold **no child data at all** |
| Purpose limitation | `consent_purposes` and policy versions. Research use only in aggregate and only with a separate purpose |
| No profiling language | Rating scale is descriptive ("not yet / developing / secure"). No ranking of children. No diagnostic labels. Teacher notes carry guidance text and a no-diagnosis reminder |
| Children not tracked | No third-party analytics, ads, or fingerprinting in portals or learner mode. Marketing site analytics are privacy-friendly and cookie-light |
| Teacher/school accountability | Staff reads of learner data are audit-logged. Schools can see their own audit trail |
| QR and links | QR tokens are opaque and contain no personal data. Kit PDFs show the learner's **first name or nickname only**, optionally none |
| Never monetise identifiable data | Policy plus technical control: aggregate-only analytics views for platform use |

### 3.4 Consent and guardian authorisation
- Versioned notices (`policy_documents`) shown in the user's language. Acceptance stored in `consent_records` with version, time and method.
- **Authorisation before identification (D14).** No identifiable child information is collected until the authorising guardian has been identified, has reviewed the notice, and has recorded consent. Concretely: the learner profile is created **inside the same transaction** as the guardianship and consent record. A school-initiated enrolment is a `provisional_enrollment` containing only class, an opaque code and the guardian's contact. The child's details are entered **by the guardian** at activation.
- **What counts as sufficient authorisation, which consent basis applies, and whether the school must verify the activating adult are legal questions (Q4).** The schema supports guardian consent and school notice as separate bases and a per-school verification flag. **Nothing is enabled beyond the strictest option until counsel advises.**
- Provisional enrolments that are declined, expired or cancelled are closed and **purged on a short schedule**, including the guardian's contact details. No learner record ever existed to delete.
- Withdrawal is one click for the guardian and triggers the documented consequence (e.g. progress tracking stops, profile archived).
- Learners are never visible to school staff until an enrolment is `active`. A guardian's class join request shows staff only the guardian's name and the child's display name (a nickname is allowed) until approved.
- Before the legal position is settled, **staging and development use synthetic data only**, and no production learner data is collected.

### 3.5 Secure file uploads
1. Only roles with upload permission. Size limits by kind.
2. Allow-list by extension, declared MIME **and** server-side sniffed type. Reject archives, scripts, SVG with scripts (SVG sanitised or disallowed in v1).
3. Random storage names on the **private** disk. Never served from `public/`.
4. Images re-encoded (strips EXIF/GPS). Audio validated and transcoded to a standard low-bitrate format by a queued job.
5. `scan_status` gate: a `Scanner` interface (ClamAV when hosting allows). Until `clean`, the asset cannot be attached or served.
6. Delivery via signed, expiring URLs or an authorised controller stream. Check the asset's visibility (platform vs school) each time.

### 3.6 Application security baseline
CSRF (Laravel default), output escaping in Blade, Livewire hydration protections (no sensitive data in public properties, use locked properties/IDs only), strict CSP (no inline scripts except nonced), security headers (HSTS, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`), SQL via Eloquent/bindings only, rate limiting, dependency audit (`composer audit`, `npm audit`) in CI, secrets only in environment/secret manager, encrypted DB backups, TLS everywhere, least-privilege DB users (the app user cannot alter schema or modify `audit_logs`).

### 3.7 Audit logging
See 02 §10. Logged by a central `AuditLogger` called from Actions, not scattered. Includes read-access logging for staff viewing learner records. Logs contain IDs and action metadata, not names or free-text notes. Tamper resistance: append-only DB permissions, plus periodic hash chaining or shipping to external storage (Phase 9 hardening).

### 3.8 Retention and deletion (proposed, to be set with counsel)

| Data | Proposed retention | Mechanism |
|------|-------------------|-----------|
| Provisional enrolment (adult contact + opaque code) | Until activation, decline, cancellation or expiry (default ≤ 30 days), then purged within a short period | Scheduled `PurgeClosedProvisionalEnrollments` |
| Class join requests | Until decided or expired, then purged after 30 days | Scheduler |
| Active learner profile and progress | While a guardianship is active or a school enrolment is active | — |
| Archived learner (left platform) | 12 months, then deleted or anonymised | Scheduled `PurgeArchivedLearners` job |
| Guardian-requested deletion | Within a stated number of days (target 30) | `data_requests` workflow, hard delete + learner-linked rows, audit entry retained without personal data |
| Assessment and attempt history | Deleted with the learner. Aggregated, non-identifiable statistics may be retained | Cascade via an Action in a transaction |
| Consent records | Retained for the legal limitation period as proof | Separate retention |
| Audit logs | A fixed period (e.g. 2 years), IDs only | Scheduled purge |
| Generated kit PDFs | 90 days or until superseded | Expiry job |
| Invitations | Purged 30 days after expiry/acceptance | Scheduler |
| Backups | Rolling window (e.g. 30 days). Deletions propagate on restore through a re-apply log | Documented procedure |

Teachers' departure does not delete learner history. It ends access.

### 3.9 Incident response
Documented runbook before the first pilot: detection (alerts on mass reads, repeated denied accesses), containment (session revocation, school suspension), notification duties under the applicable data-protection law, and post-incident review.

## 4. Privacy and security review gates

| Gate | When |
|------|------|
| Legal review of consent model and notices | Before Phase 2 stores any child data |
| Isolation test suite green | Every merge from Phase 2 |
| Threat-model workshop (STRIDE on learner data flows) | End of Phase 2 |
| Independent security review / penetration test | Before pilot go-live (end of Phase 6) |
| Data-protection impact assessment | Before pilot go-live |
