# Legal Review Brief: Children's Data, Consent and Enrolment

**Purpose:** a precise list of what Phase 2B built, what it assumes, and the questions counsel must answer before any real child is registered. Nothing here is legal advice, and nothing here has been reviewed by a lawyer.

## 1. The safeguard that is already in force

In **production**, registering a child is **refused** unless an **approved** privacy notice exists. The only notices in the system are seeded as `draft` placeholders (`ConsentReferenceSeeder`), and `ConsentService` refuses drafts when `APP_ENV=production`. The invitation page then says registration is unavailable. This is covered by `ActivationTest::test_in_production_a_draft_notice_blocks_registration_but_an_approved_one_allows_it` and `InvitationPageTest::test_in_production_with_only_a_draft_notice_the_page_refuses_to_collect_anything`.

To lift it, counsel approves wording, someone publishes it as a `policy_documents` row with `status = approved` for each language, and no code change is needed.

## 2. What is collected, and when

| Moment | Data held | About the child? |
|--------|-----------|------------------|
| School invites a guardian | Class, school, an AkabaGO-generated opaque reference code, the guardian's **email** (encrypted at rest; a keyed hash is kept for duplicate checks), expiry date. The invitation token is stored only as a hash | **No.** The table is guarded by a test that fixes its exact column list |
| Guardian opens the link | Nothing new. The page shows only school and class name | No |
| Guardian creates an account | Name, email (the invited address), password hash | No |
| Guardian ticks both consents and submits | **One transaction** creates: the child profile (display name, optional birth **year and month**, no other field), the guardianship, two consent records (notice version, time, keyed IP hash), the class enrolment, and erases the guardian email from the invitation | **Yes, supplied by the guardian after consenting** |
| Guardian declines, ignores, or the link expires | Invitation closed and the email **erased**. Rows deleted 30 days after closing | Never existed |

Not collected anywhere: photograph, address, phone number, national ID, health or disability information, exact date of birth, language of the child (home language is deliberately absent, see Q12).

## 3. Who can see a child

| Who | Sees | Mechanism |
|-----|------|-----------|
| Guardian | Their own children: details, consents, enrolments. Can withdraw and delete | Active guardianship (`Learner::visibleTo`) |
| School administrator | **Display names only**, of children actively enrolled in classes of their school | Roster page. Every roster view is audit-logged (count only) |
| Teacher | Display names only, of children actively enrolled in classes they currently teach | Same |
| Platform staff, content administrators | **Nothing** (deliberately none in 2B) | |
| Anyone else | Nothing. A guardian page for someone else's child returns 404 | Tested access matrix |

## 4. Guardian rights as built

- **Withdraw consent:** the child leaves every class immediately, the profile is archived, staff lose all access, the guardian keeps access.
- **Delete permanently:** erases the profile, guardianships and class places. A typed confirmation is required. Consent records are **kept as proof** but lose their link to the child (`learner_id` becomes null). The audit trail keeps only a numeric id.
- **Built since:** data export and direct guardian correction of the child's name and birth month/year (right to rectification; audit stores field names only).
- **Built since:** additional caregivers with limited access (`docs/phase2/caregivers.md`). **Decisions taken:** the notice mentions additional caregivers; the invited adult must see and acknowledge the notice before access starts; if the primary guardian's account is closed, caregivers' access is paused and never transferred automatically. **Still for counsel:** approve the notice wording (the new section is a draft), and confirm retention of acknowledgements.
- **Not built:** restoring an archived profile.

## 5. Questions for counsel (answers needed)

| # | Question | Current default | Where to change it |
|---|----------|-----------------|--------------------|
| L1 | Is **guardian consent** the right lawful basis for a profile, and is a **separate** consent for sharing the name with class staff right? Or is the school the controller for enrolment? | Two separate required consents | `consent_purposes` |
| L2 | **Must the school verify** the person who accepts the invitation is the child's parent or guardian? Today the **link is the credential**: whoever has it can accept | No verification. Single-use, 14-day expiry (max 30), hashed token, rate-limited | `ActivateLearner`, per-school flag possible |
| L3 | Is it acceptable that the **school-assigned opaque reference code** exists, given the school may keep their own mapping from code to child outside AkabaGO? | Code exists, shown to staff only | `ProvisionalEnrollment` |
| L4 | **Retention:** invitations deleted 30 days after closing; archived profiles kept until the guardian deletes (no automatic expiry today); consent records kept indefinitely; audit log kept indefinitely. What periods apply? | As stated | `akabago:purge-provisional`, future jobs |
| L5 | **Age of the person consenting**, and whether a child's own wishes need to be recorded | Not checked | `ActivateLearner` |
| L6 | **Data location and cross-border transfer** (hosting region is still undecided). Does Rwandan law require local storage or registration with the data-protection authority? | Undecided | Hosting decision |
| L7 | **Birth year and month** and a display name: is this acceptable minimisation, or should even this be optional or removed? | Both optional/free-form | `learners` |
| L8 | Are **teacher/administrator reads of a child's name** adequately handled by an audit entry per roster view? | Count only, no names | `ClassRosterPage` |
| L9 | Wording of the notice and consent statements in **English and Kinyarwanda**. The Kinyarwanda drafts have also not been reviewed by a native speaker | Drafts | `ConsentReferenceSeeder`, `lang/*/people.php` |
| L10 | Breach notification duties and who the data controller is for each flow | Not defined | Operations runbook |
| L11 | Cookie notice requirements for the public site and portal | None shown | Public layout |
| L12 | Whether **home language** may be recorded about a child (Q12) and whether **language of instruction** settings (2C) raise any issue | Not collected | 2C |

## 6. What counsel should be shown

`docs/phase0/03-access-and-security.md`, `docs/phase2/security.md`, this file, the seeded draft notices, the invitation email text (`lang/en/people.php` → `invitation_mail`), and a live walkthrough using `scripts/e2e-people.mjs` against the demo data.

## L13. Activity attempts (added in Phase 3C)
Attempts (which activity, language, duration, per-question correctness) are stored against a learner. Needs confirmation of purpose, lawful basis, retention, and deletion on withdrawal. Currently deleted with the learner; no separate retention job. See docs/phase3/phase-3c-report.md.
