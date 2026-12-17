# Reports, staff editing and the Account page

## Reports (`/app/reports`)

- **Platform staff** see every school side by side: school administrators, teachers, active classes, learners in classes, families (primary guardians)
  and invitations waiting, with totals, plus the number of active and suspended accounts.
- **A school administrator** sees their own school in detail: counts, learners per class (with capacity and teachers), guardian invitations by status
  and learners joining by month for the last six months.
- **CSV download** of each table (`/app/reports/export/{platform|school}`), throttled, `no-store`, with spreadsheet-formula characters neutralised
  and a byte-order mark so Kinyarwanda letters open correctly. Every view and download is audited (counts only, never names).
- **Counts only.** There is nothing about any child's answers, scores or progress, and no per-child figure. Sharing that with school staff is blocked on a
  legal decision. Every number is a plain count of real records, never an estimate. Tests: `tests/Feature/Portal/ReportsAndAccountTest.php`.

## Editing staff (`Staff` page, "Edit details")

A school administrator can change a **teacher's** name and staff number. The email address (the sign-in) is not editable here.
A person's name belongs to their whole account, so a school administrator may change it only when this school is that person's *only* connection to the
platform: not another school, not a platform role, not a parent or caregiver (the check goes through `KnowsGuardians`, so the Schools module never touches
children). Otherwise only the staff number can change, and platform staff handle the name. School administrators are edited by platform staff only. The
audit entry lists the changed field names, never values.

## Account page (`/app/account`), for everyone

Own name, interface language, and password. The password change needs the current password, is throttled (5 attempts a minute), enforces the password
rules, signs the person out on every other device, and is audited without the password. The email address cannot be changed from the page.

## Not done

- Changing an email address (needs a verification flow), per-teacher assignment reports, any report on children's progress, scheduled report emails.
- Kinyarwanda text is a draft.
