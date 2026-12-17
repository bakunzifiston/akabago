# Other adults (additional caregivers)

A child's guardian can let one more trusted adult help look after the child. Nothing here is available to schools.

## How it works

1. On the child page ("Other adults") a guardian who holds the `can_manage_caregivers` permission (the primary guardian) enters the person's email and relationship.
2. The person gets an email (queued, encrypted, translated). It names **who invited them**, never the child.
3. The link opens a page that shows who invited them and exactly what access they would get. **The child's name is not shown until they accept.**
4. A new person creates an account with the invited address; an existing account signs in first. **The signed-in account's address must match the invitation**, so a forwarded link is useless to anyone else.
5. On accepting, they get **limited access**; the primary guardian is notified (no child name in the notification).

## What a caregiver can and cannot do

| Can | Cannot |
|-----|--------|
| See the child's profile and class | Agree to anything on the child's behalf, or see the consent records |
| See practice history (`can_view_progress`) | Withdraw agreement, correct or delete the profile |
| Use learner mode with the child | Download the child's data (export needs `can_consent`) |
| Stop helping at any time | Invite or remove other adults |

Enforced in the policy (`LearnerPolicy::manageCaregivers`, `withdrawConsent`, `delete`, `correctProfile`), the data export query, the practice query and the page; tested in `tests/Feature/People/CaregiversTest.php` (23 tests), including a caregiver trying every guardian-only action.

## Rules and limits

- At most **5 adults per child**, counting open invitations. At most 10 invitations per child per day. Invitations last 7 days.
- The primary guardian cannot be removed or leave this way (they can delete or withdraw instead). Nobody can remove themselves via the remove button.
- A new invitation to the same address replaces the old one. An address that already has access cannot be invited again.
- A removed caregiver who is invited again gets back only the limited access, never more.
- A withdrawn (archived) profile cannot get new caregivers; deleting the child deletes pending invitations and their addresses.
- **Privacy of the invitation:** the address is encrypted at rest, erased the moment the invitation is accepted, declined, cancelled or expired, and the link secret is stored only as a hash. Expired invitations are closed and long-closed rows deleted by `akabago:purge-provisional` (daily).
- Audit: `caregiver.invited`, `caregiver.accepted`, `caregiver.removed`, `caregiver.left`, `caregiver.invitation_cancelled` with ids and relationship only; never addresses or names.

## Decisions taken (recorded)

1. **The privacy notice mentions additional caregivers.** The draft notice (`draft-1`, English and Kinyarwanda, in `ConsentReferenceSeeder`) now has an "Other adults you authorise" section: who they are, what they can see, what they cannot do, that each is shown the notice first, that access can be withdrawn at any time, and what happens if the primary guardian's account is closed. `draft-0` is retired, not deleted, because consent records point at it. **The text is still a draft: counsel must approve the wording before production** (the application already refuses a draft notice in production).
2. **The invited adult sees the notice and confirms they read it before access starts.** The notice is shown on the invitation page (signed in or not) and accepting requires a tick-box. No access row exists until they do. If no usable notice exists, nobody can accept. Each acknowledgement is stored in `notice_acknowledgements` (user, child, notice version, time, hashed IP): append-only, kept without a link to the child if the child is deleted, and listed (without names) in the guardian's data export.
3. **If the primary guardian's account is closed, caregivers' access is paused, not transferred.** "Closed" means suspended or deleted. `Guardianship::scopeEffective()` is used by every access check (child page, practice, learner mode and the attempts API, policies, visibility, data export, navigation, dashboard); a non-primary guardianship only counts while an active primary guardianship with an **active** account exists. Nothing is promoted: the guardianship rows are untouched. Reactivating the primary restores access at once. A paused caregiver sees a count-only notice ("Your access to one child is paused…"), never the child's name, and no new invitation can be accepted meanwhile.

**Authority review is a manual platform process** (nothing builds a transfer): AkabaGO staff decide, with documentation, whether to reactivate the primary guardian or handle the case outside the app. There is deliberately no button that makes a caregiver the primary guardian.

## Not done

- Giving a caregiver extra permissions (for example consent) or making them a second primary guardian.
- A staff tool to review and document a case where the primary guardian's account is closed (today the only action is reactivating the primary).
- Telling a paused caregiver by email or notification (they see the notice on their next visit).
- Resending an invitation (invite again instead).
- Kinyarwanda text is a draft.

Browser check: `scripts/e2e-caregivers.mjs` (13 checks; needs the demo guardian, creates and removes a temporary account).
