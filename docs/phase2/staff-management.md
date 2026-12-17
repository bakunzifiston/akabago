# Staff management (school administrators)

Screen: **Staff** (`/app/school/staff`, menu item "Staff" for school administrators and platform staff acting in a school).

## What it does

- Lists everyone with an in-force role at the active school (name, email, role).
- **Add a teacher:** the administrator enters a name and the teacher's own email address. A new account is created with a random password nobody sees, a teacher membership starts today, and the person receives an email (queued, encrypted, translated) with a one-time link to choose their own password. Their first sign-in forces authenticator-app setup (staff two-factor).
- **Remove from school:** ends the membership today. Access stops immediately and the person's open class assignments end the same day. Nothing is deleted, so the history stays truthful.
- Assigning a teacher to a class is on the existing **Classes** page.

## Rules that protect people (all tested: `tests/Feature/Schools/StaffManagementTest.php`)

| Rule | Why |
|------|-----|
| Only a school administrator of the school, or platform staff, may add or remove staff. Teachers and other schools' administrators cannot. | Least privilege and tenant isolation |
| Only **platform staff** can create a school administrator. | A school cannot mint more administrators of itself |
| A school administrator can only invite a **new** address. An address that already has an account is refused ("cannot be invited here"). | A school must never be able to attach an existing person, for example a parent, to its staff. The "exists" answer is only given to a signed-in, authorised administrator |
| Platform staff may attach an existing account; that person is emailed (no link). | Multi-school teachers, handled by trusted staff |
| Nobody can remove themselves; a school administrator cannot remove another administrator. | No accidental lock-out; admin roles are controlled by platform staff |
| Membership ids are looked up inside the active school. | Another school's id is "not found" |
| Every add/remove is audited with ids and role type, never names or emails. | Audit log holds no personal data |

## Not done

- Platform-wide user management (list, suspend, reset two-factor from the web): the CLI commands still do this.
- Editing a staff member's name or email, and a "resend invitation" button (the person can use "Forgot your password?").
- Inviting a teacher who already has an account (parent/teacher) goes through platform staff.
- The invitation link lasts 60 minutes (the standard reset window); after that the person uses "Forgot your password?".
- Kinyarwanda text is a draft awaiting native review.
