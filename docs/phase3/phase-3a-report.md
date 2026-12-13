# Phase 3A: Curriculum Machinery

Phase 3 is split. **3A (this document): the structure, governance and import for curriculum.** 3B (content items, media upload, translations workflow, review and publishing, content packs) has not been started.

## The central rule

**The system ships with no curriculum.** A freshly installed production database contains no frameworks, no learning areas, no skills, no outcomes, no class levels and no education levels. A test asserts this. Content arrives only through an import from a **source document that a second person has reviewed**, and goes live only through an explicit activation.

## What exists

| Area | Delivered |
|------|-----------|
| Language registry | `languages` table with four independent flags (interface, content, instruction, audio). Seeded with English and Kinyarwanda as **interface** languages only. No language is enabled for content, instruction or audio: no policy is assumed |
| Source documents | Registered with title, issuer, edition, year, link, licence notes. Must be **reviewed by a different person** (two-person rule) |
| Frameworks | Versioned, with jurisdiction (`national`, `international_reference`, `internal`) and precedence (`primary`, `supplementary`). **Only a national framework can be primary.** The database allows only one active primary framework per education level |
| Structure | Learning areas, competencies, skills, learning outcomes, and outcome-to-skill links. Composite foreign keys make it **impossible to link records of two different frameworks**, even with raw SQL |
| Labels | `translations` table with a `reviewed` flag. Display falls back from the user's language to English to any language to the internal code. Unreviewed wording is shown with a visible "draft wording" marker |
| Import | Strict CSV import (`docs/phase3/csv-format.md`): validated completely first, every error with its line number, all-or-nothing, never stores the file, never invents codes, refuses unknown languages and grade levels |
| Governance | Content administrators and the super administrator publish and retire. Platform administrators can prepare but not publish. Activation needs a reviewed source, real content, and a name on every record |
| Screens | Curriculum browser (everyone signed in sees **active** frameworks; managers also see drafts) and a management page |
| Audit | Source created and reviewed, framework created, imported, activated, retired |

Not delivered (deferred): topics and subtopics, skill prerequisites, age groups, rating scales, assessment structures, editing individual records after import, and a screen to manage the language registry. *(The screens to create levels and to review wording were added in the follow-up described below.)*

## Decisions

| # | Decision | Reason |
|---|----------|--------|
| I1 | **Import into an empty draft only**, never merge | Merging two documents silently is how wrong curriculum happens |
| I2 | **Two-person rule on source documents** | Someone other than the author confirms the document is genuine and reusable |
| I3 | **`source_reference` on every record** | Every skill can be traced to a page of its source |
| I4 | **Labels start unreviewed and say so on screen** | Machine-assisted or first-draft Kinyarwanda must never look settled |
| I5 | **`active_primary_slot` generated column** makes "one active primary framework per level" a database rule | An application bug cannot create two competing authorities |
| I6 | **Platform administrators cannot publish** | Preparing and approving are different duties |
| I7 | **Imported files are parsed in memory and discarded** | No uploaded file is ever kept, so nothing to scan, serve or leak |

## Testing

- **263 PHPUnit tests, 3,401 assertions**, Pint and Larastan level 6 clean.
- New in 3A (46 tests): database integrity across frameworks, the permission matrix, every import validation and its line number, all-or-nothing import, the two-person review rule, each activation gate, primary-framework uniqueness, "reference seeders create no curriculum", page access, file-type and size limits, label fallback.
- **Browser end-to-end** (`scripts/e2e-curriculum.mjs`): 17 checks with a **real file upload**, two administrators, the review rule, activation, an ordinary user browsing, language fallback and retirement. Exit code 0, no JavaScript errors.

## Running it

```bash
php artisan migrate
php artisan db:seed
php artisan db:seed --class=DevelopmentSeeder
php artisan serve --port=8765
node scripts/e2e-curriculum.mjs
```

Sign in as `content-one@example.test` or `content-two@example.test` (password `demo-password-123`), open **Manage curriculum**, and upload `docs/phase3/examples/fictional-sample.csv`.

## Follow-up: levels and wording review (closing the gaps that blocked real use)

| Delivered | Detail |
|-----------|--------|
| **Levels screen** (`/app/curriculum/levels`) | Create education levels and class levels (code, name, order, optional typical age in months). Never pre-filled, never flagged as placeholders. Class levels created here are what the CSV import's `grade_level_code` refers to. Platform admins, content admins and the super admin may use it |
| **Wording review screen** (`/app/curriculum/wording`) | Per framework and language: correct any label, approve it, approve in bulk (up to 25 at a time), and **add wording where a language has none** (with the English text shown as reference). Content admins and the super admin only |
| **Two-person rule for wording** | `translations` now records who last wrote or changed a label and who approved it. **The last editor can never approve it**, and **any edit withdraws an existing approval**. Imported labels count as written by the importer. Bulk approval skips anything the reviewer wrote |
| **Visible validation errors** | Found in browser testing: errors from the management and levels forms were produced but never shown (the action validates `code`, the input is `grade_code`). A shared error summary now appears on those pages, with a regression test that checks the **rendered page** |

Approving wording means the reviewer **attests that a native speaker of that language checked it**. The system records who attested, but it cannot verify that a native speaker was involved. That remains a process control.

Testing: **278 PHPUnit tests, 3,673 assertions**, Pint and Larastan clean. A 16-check real-browser run covered both screens with two administrators (it lives outside the repository for now). It found the invisible-errors bug and a hang caused by `wire:confirm` opening a native dialog, which only affected the test harness.

## What must happen before real curriculum is loaded

1. Obtain the official documents listed in `docs/phase0/04-curriculum-and-ux.md` §2 and check their reuse terms.
2. Create the education levels and class levels **from those documents** on the Levels screen.
3. Prepare the CSV with an education specialist, with a page reference on every row.
4. Register the source, get it reviewed by a second person, import, and have a curriculum advisor review the draft in the browser.
5. Have native speakers review every label, then have a content administrator **who did not write the wording** approve it on the Review wording screen.
