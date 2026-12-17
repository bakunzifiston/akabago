# In-app notifications

Where: a **Notifications** link with an unread badge in the portal header, and the page `/app/notifications`. Delivery is in-app only (Laravel's database channel); email stays for invitations and password resets (`docs/phase2/email-delivery.md`).

## Events

| Kind | Sent to | Never sent to |
|------|---------|---------------|
| `content.review_requested` | Content administrators and super administrators who **could** review the version | The author, the submitter and anyone who edited the wording (they may not approve) |
| `content.approved` | The author and submitter | The approver |
| `content.returned` | The author and submitter | The person who sent it back |
| `class.teacher_assigned` | The teacher assigned | The administrator who did it |
| `school.guardian_enrolled` | The school's administrators | Teachers, the guardian |

## Privacy rules (tested: `tests/Feature/Auth/NotificationsTest.php`)

- **No child data, ever.** The enrolment notification carries the class name only; a test enrols a child called "Secret Childname" and checks the name appears nowhere in the notification.
- Only a `kind` code and a few short parameters (ids, class or item names, capped at 200 characters) are stored. The **words are built when shown**, in the viewer's current language, so a language change applies to old notifications too.
- Unknown kinds are refused (`Notifier::KINDS`). A notification failing can never break the action that caused it (reported, swallowed).
- The page reads only through the signed-in user's own notifications: someone else's id is "not found". "Mark all read" touches only your own.
- Retention: read notifications are deleted after 90 days, unread after 180 (scheduled daily job `prune-notifications`).

## Not done

- No email or push for notifications, and no per-person settings to turn kinds off.
- No notification for: invitation accepted (only the class-level "guardian enrolled"), content published or retired, suspension. Add a kind to `Notifier::KINDS`, a text in `lang/*/portal.php` (`notifications.kinds`) and a link in `NotificationsPage::urlFor`.
- Real-time updating: the badge refreshes on the next page load.
- Kinyarwanda text is a draft.

Browser check: `scripts/e2e-notifications.mjs` (7 checks; seed one notification first, see the script header).
