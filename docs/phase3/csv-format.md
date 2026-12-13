# Curriculum CSV Import Format

A curriculum framework is loaded from **one CSV file** into an **empty draft framework**. The import is all-or-nothing: if any line has a problem, nothing is imported and every problem is listed with its line number. The file is read from memory and **never stored**.

A **fictional** example lives at `docs/phase3/examples/fictional-sample.csv`. It is not curriculum. Do not copy its codes.

## Rules that protect against invented content

- **Nothing is generated.** `official_code` is stored only if the file contains it. Leave it empty unless the verified source document gives one.
- **Class levels are never created by an import.** `grade_level_code` must already exist (they are configured from verified documents).
- **Names start as unreviewed drafts.** Every imported name is flagged `reviewed = false` and shown in the interface as "draft wording" until a native speaker approves it.
- A framework cannot go live without a source document that a **second person** has reviewed.

## Columns

| Column | Required for | Meaning |
|--------|-------------|---------|
| `type` | every row | `learning_area`, `competency`, `skill` or `outcome` |
| `code` | every row | Your stable internal key, 1 to 60 characters: letters, digits, `.`, `-`, `_`. Unique per type within the file |
| `name_<language>` | at least one per row | The name in that language, for example `name_en`, `name_rw`. Only languages in the platform's language registry that are interface or content languages are accepted |
| `official_code` | optional | The code printed in the source document, if any. Never guessed |
| `parent_code` | optional | The `code` of another row of the **same type** this one sits under |
| `domain` | `learning_area` | `literacy`, `numeracy` or `other` |
| `kind` | `competency` | `subject` or `generic` |
| `area_code` | `outcome`; optional for `competency` | The `code` of a learning area |
| `competency_code` | `skill` | The `code` of the competency the skill belongs to |
| `grade_level_code` | `outcome` | The `code` of an existing class level |
| `outcome_type` | `outcome` | The kind of outcome, in the words of the source (free text up to 40 characters) |
| `skill_codes` | optional | Skills this outcome develops, separated by `;` |
| `source_reference` | strongly recommended | Page or section of the source document, up to 255 characters |
| `sequence` | optional | A whole number for ordering |

Unknown columns are rejected. Empty cells are allowed where a column is not required for the row's type.

## Limits

2 MB, 5,000 data rows, UTF-8 text (a byte-order mark is fine), comma-separated, double quotes for cells containing commas.

## What gets checked

Valid type and code format; a name in at least one language; domain/kind values; every reference (`parent_code`, `area_code`, `competency_code`, `skill_codes`) points at a row in the file; the grade level exists; no duplicate codes; no row is its own parent; length limits; control characters are stripped.

## Workflow

1. Register the source document (Manage curriculum).
2. A **different** content administrator or super administrator marks it as reviewed.
3. Create a draft framework (national curriculum = primary; international or internal = supplementary) and attach the source document.
4. Import the CSV.
5. Check it in the browser (drafts are visible to curriculum managers only).
6. A content administrator or super administrator makes it live. Only one primary framework can be live per education level.
7. Have native speakers review the wording. *(There is no screen for this yet. See limitations.)*
