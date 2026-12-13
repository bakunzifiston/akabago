# Phase 3B: Learning Content

Builds on 3A (curriculum machinery). **3B delivers content items, the secure upload pipeline, and the review and publishing workflow.** Not in 3B: activities, content packs and printable kits (3C), school-owned content.

## What exists

| Area | Delivered |
|------|-----------|
| Content items | A unit of learning material (letter, word, picture, number, sentence, story, card) with a generated code (`CI-XXXXXXXX`). The wording lives in **versions**; a version holds wording per language, attached media, and its review state |
| Languages | A language registry screen. A language can be used for wording and audio only after someone **deliberately enables it as a content language**. Nothing is enabled by default. Every change is audited |
| Workflow | `draft`, then `in_review`, `approved`, `published`, later `retired`. One method per transition, each audited |
| Two-person rules | The person who wrote a language's wording cannot review it. The author, the submitter and anyone who wrote wording in the version cannot approve it. Every language must be reviewed before approval |
| Immutability | A published version cannot be changed or deleted; it can only be retired. A retired version is frozen. Enforced in the models and checked against the **stored** status, not the in-memory object. Changing live content means creating a new version |
| New versions | Copy the wording and media forward; copied wording counts as written by the copier, so it must be reviewed again. Publishing a new version retires the old one automatically: exactly one version is live |
| Media pipeline | Real-bytes type detection; PNG/JPEG/WebP re-encoded as WebP (removes metadata and defuses disguised files); SVG refused; size and dimension limits applied before decoding; audio (MP3, OGG, WAV, M4A) structure-checked; stored on the private disk under random names; identical files stored once; a failed request leaves no orphan file |
| Access to files | Only through `/media/{id}`: signed-in users only; media of a **published** version to anyone signed in; everything else to content staff and platform admins; anything else is a plain 404. **Unpublished media is never cacheable** (`no-store`); published media is cacheable privately for an hour |
| Accessibility | Images cannot be attached without alt text. Audio cannot be attached without its language |
| Curriculum link | An item can be linked to curriculum skills from any non-retired framework, only while its newest version is a draft |
| Screens | Library with filters, item editor, language registry |

## Decisions

| # | Decision | Reason |
|---|----------|--------|
| J1 | **Re-encode images, never store the original** | The strongest defence against disguised files and hidden location or device data |
| J2 | **Private disk plus an authorising controller**, no public storage link | There is no URL to guess and no way around the access rules |
| J3 | **Guards read the stored status** | Found in testing: after a blocked edit the in-memory object kept tampered values, and a later `delete()` trusted them |
| J4 | **Cache policy follows publication state** | Found in browser testing: a shared browser served an administrator's cached draft image to the next user |
| J5 | **Wording, media and skills are frozen once a version leaves draft** | Printed material and learner records refer to exact versions |
| J6 | **Orphan cleanup on a failed attach** | Found in testing: a valid file followed by an invalid form left a stored file behind |
| J7 | **Platform admins can read the library but not change it** | Matches the roles matrix |

## Testing

- **338 PHPUnit tests** (up from 279), Pint and Larastan level 6 clean.
- **MediaStorageTest (12):** PHP, SVG, HTML, executable, zip, pdf and plain text disguised as `.png`; hidden metadata stripped; code appended to a valid image does not survive; oversized, empty, truncated and over-dimension images; audio accepted and verified; deduplication; never on a public disk.
- **MediaAccessTest (11):** every viewer type for draft, published and retired media; safe headers; cache policy; malformed and traversal-style ids; pending and rejected files never served.
- **ContentWorkflowTest (20):** every transition, every two-person rule, every immutability attempt, version copying and retirement, skills rules, role matrix.
- **ContentPagesTest (15):** screens and permissions, real uploads through Livewire, language registry.
- **Browser end-to-end** (`scripts/e2e-content.mjs`): 22 checks with real files through the real file picker, two administrators, a disguised script refused, the image actually rendering as WebP, approval blocked for the author, a teacher unable to fetch an unpublished picture, and the cache fix. Exit code 0.

## Not done

- **No antivirus.** `MediaScanner` is an interface with a structural implementation only. Images are rebuilt, so they are safe from disguised payloads, but **audio is stored as received** after header checks. A ClamAV implementation should be added when the hosting allows.
- **No audio re-encoding or length limit** (no ffmpeg available). Only size is limited.
- **No per-item preview as a learner would see it**, no bulk import, no search by text, no item deletion (drafts of unpublished items cannot be removed).
- **Skill picker lists up to 300 skills** without search. Fine for now, not for a large curriculum.
- **School-owned content, content packs, printable cards and QR codes** are 3C or later.
- **Content authors are content admins and the super admin only.** Teachers cannot author yet.

## Running it

```bash
php artisan migrate
php artisan db:seed
php artisan db:seed --class=DevelopmentSeeder
php artisan serve --port=8765
node scripts/e2e-content.mjs
```

Sign in as `content-one@example.test` or `content-two@example.test` (password `demo-password-123`) and open **Learning content**. The demo seeder enables English and Kinyarwanda as content languages for demos only. In a real environment a super administrator must enable them on the **Languages** page.
