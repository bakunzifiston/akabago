# Local demo environment

A complete, connected, **fictional** environment for trying every role on your own machine. It contains no real person, no real child and
no official curriculum. The credentials live in `docs/demo-accounts.md`, which the seeder writes and **git ignores**.

```bash
php artisan migrate
php artisan db:seed --class=DemoSeeder      # repeatable and non-destructive
npm run build
php artisan serve --port=8001               # keep APP_URL in .env equal to this address
```

## What it creates

| Area | Contents |
|------|----------|
| People | 19 accounts: super administrator, platform administrator, two content administrators, a school administrator and two teachers per school, guardians, additional caregivers, one suspended guardian with a paused caregiver, and one person who is a teacher at School A **and** a parent at School B |
| Schools | `DEMO Inyange Nursery School` (A) and `DEMO Umurava Primary School` (B), each with an academic year, two classes and a main teacher per class |
| Children | 8 fictional children (a nickname and birth month only), each with their guardian's recorded agreement and a place in a class |
| Caregivers | Two accepted with limited access, one **paused**, one pending invitation with a working link, plus one pending guardian invitation |
| Content | Six everyday words with English and Kinyarwanda wording, a simple picture and a tone, published through the **real** two-person review; one item waiting for review, one draft |
| Activities | Three published activities (two picture-to-word, one listen-and-choose) |
| History | 22 generated activity attempts, visible only to each child's guardian and caregiver |
| Notifications | Eleven, some read and some unread, for staff, guardians and content administrators |

## Safety rules (all tested in `tests/Feature/Demo`)

- **Blocked outside `local` and `testing`.** In any other environment, including `production`, it throws before writing a single row.
- **Repeatable.** A second run changes nothing: no duplicates, no deletions. It creates only what is missing.
- **Never touches real data.** Every demo person uses the reserved `demo.akabago.test` address domain, every school has a `DEMO-` code, classes
  carry "(demo)". Real accounts, schools and passwords are neither read nor changed (a test creates a real account and school and checks them after two runs).
- **Unique credentials.** Each account has its own strong password; adults who use learner mode also have their own PIN. They are derived from a
  fixed label in code, so they are reproducible but never shared between accounts. Because they can be derived from this repository, the seeder must
  never run anywhere that matters.
- **No invented curriculum.** Levels are labelled placeholders. The Kinyarwanda words are everyday nouns that no native speaker has reviewed, and the
  "audio" is a plain tone.

## Verifying it

`php artisan test --filter=Demo` runs 18 tests: every role signs in with its own password and no other; lands on the right home page; sees exactly its own
menu and can open every link in it; is refused everything else; cannot see the other school; caregivers have limited access and a paused caregiver none; a
child plays an activity end to end and the history stays in the family. `node scripts/e2e-demo.mjs` repeats the sign-in, home page, menu and isolation checks in a
real browser (needs the app running and Chrome).

## Notifications and email need a queue worker

Notifications (for example "a caregiver accepted your invitation") and emails are queued (`QUEUE_CONNECTION=database`). While you try the demo, keep a worker running in a
second terminal: `php artisan queue:work`. Without it they wait in the `jobs` table and nothing appears. Emails only go to `storage/logs/laravel.log` (`MAIL_MAILER=log`),
never to a real address. To process what is waiting once: `php artisan queue:work --stop-when-empty`.

## Registering a child locally (end to end)

A parent registers a child by accepting a school's invitation. To try it by hand: `php artisan akabago:dev-invite "Sunflowers (demo)" --email=you@example.test`
prints the invitation link (local only); open it, read the notice, create the account, enter the child's details and tick the two consents. The child then
appears on the parent's home page and, by name only, on the class list. The privacy notice used locally is a **draft**, so the page shows a draft warning;
production refuses registration until a lawyer-approved notice exists (`docs/phase2/legal-review.md`).

`node scripts/e2e-register.mjs` runs the whole journey in a real browser (13 checks, needs the app on port 8001 and Chrome) and deletes the child profile at the
end. It leaves one throw-away parent account (`register-e2e-…@example.test`) per run.

Who may do what, who is responsible for what and how the roles relate: `docs/roles-and-capabilities.md`.

## What it deliberately does not do

It does not send email (queued mail only reaches the log), does not create teacher or parent views of children's progress (blocked on a legal decision), and
does not include any real REB curriculum.
