# Phase 3C report: activities and the learner player

## What exists (and was tested)
- Two activity types (`picture_to_word`, `listen_and_choose`), authored by Content Admin / Super Admin, versioned (draft → published → retired), two-person publish rule (publisher ≠ author/last editor). Platform Admin: read-only.
- Learner mode: an adult enters it with their own PIN (set with the account password, 4–6 digits, throttled). The child sees only `/learn/*` and media. Leaving needs the PIN. The gate re-validates the child (active, adult still their guardian) on every request.
- Questions use each item's currently published content, strictly in the chosen content language. There is no fallback to another language.
- Attempts: the server takes identity and language from the session, recomputes correctness, requires items to belong to the activity, only accepts the live version, and is idempotent by `client_uuid`. Stored columns are fixed by a test (no free text, no names).
- Guardian sees a plain practice summary (count, last played, recent titles) with no scores or rankings. Deleting a child cascades to attempts.

## Verification actually run
Browser e2e: see below.
`composer check`: Pint passed, Larastan level 6 0 errors, PHPUnit **392 tests / 5,271 assertions passed**; `npm run build` ok.

## Not verified / limitations
- `scripts/e2e-activities.mjs` (headless Chrome, 13 checks) passed for the **picture_to_word** flow: entering learner mode, adult pages closed to the child, pictures load, a wrong tap keeps the question open, an attempt is stored (4/4, one response with tries > 1), no scores shown, wrong PIN refused, right PIN exits, no JS errors or 5xx.
- **Not browser-tested:** the `listen_and_choose` audio button (headless Chrome cannot confirm sound), the retry-on-network-failure path, and small phone screens.
- Not offline. Nothing is cached or queued beyond memory in the open page.
- No antivirus scan on uploaded audio. No class assignments, teacher progress reports, or adaptive logic. Two activity types only.
- Processing of attempt data needs legal review (see legal-review.md; added as L13 below). Kinyarwanda interface text is an unreviewed draft.
- Production remains blocked until an approved privacy notice exists.

### L13 (legal review item)
Activity attempts are child data tied to a learner profile. Confirm purpose, lawful basis under the guardian consent, retention period, and deletion on withdrawal (currently: deleted with the learner).
