# Email delivery (operations)

AkabaGO sends two emails: the **guardian enrolment invitation** and the **password reset**. Both are sent from the queue, encrypted in the queue (each holds a live one-time link), translated into the recipient's interface language, and use the brand-coloured mail theme in `resources/views/vendor/mail`.

## What is implemented and tested

- `GuardianEnrolmentInvitation` and `ResetPasswordNotification` implement `ShouldQueue` and `ShouldBeEncrypted`, with 5 tries and back-off (1, 5, 15, 30 minutes). A mail outage no longer breaks a school's action or a user's request.
- Emails are in the user's `locale` (`User::preferredLocale()`); invitations use the school's default language. The footer is translated too.
- The "forgot password" page gives the same answer for known and unknown addresses (no account enumeration), and sends nothing for unknown ones.
- `php artisan akabago:mail-test you@your-domain` sends one plain test message and reports whether the server accepted it. It refuses the placeholder sender, and in production it fails when `MAIL_MAILER` is `log` or `array`.
- `queue:prune-failed --hours=72` is scheduled daily, so failed messages (which hold an address) are not kept long.
- Tests: `tests/Feature/Auth/EmailDeliveryTest.php` (8). **Verified manually through a real SMTP conversation:** a local SMTP sink received the reset email after `queue:work` ran, with the correct sender, recipient, subject and multipart body.

## What an operator must do before real guardians are invited

1. Choose a provider (not decided; a hosting-region and data-protection question, see the legal review) and set `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`.
2. Set up **SPF, DKIM and DMARC** for the sending domain, or messages will land in spam.
3. Run a supervised **queue worker** (`php artisan queue:work --tries=5`) and the **scheduler** (`php artisan schedule:run` every minute). Without a worker, nothing is sent.
4. Run `php artisan akabago:mail-test` against a real mailbox and confirm it arrives outside spam.

## Not done

- No bounce or complaint handling, and no delivery dashboard.
- No provider chosen or contracted; a provider is a processor of guardians' email addresses and needs the same review as hosting.
- Kinyarwanda email text is a draft awaiting native review.
- The password-reset email is the only account email: there is no email-verification or "security alert" email yet.
