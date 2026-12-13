# Known Limitations and Unresolved Decisions (end of Phase 1)

## What does not exist yet (do not describe it as available)

- Accounts, login, roles, schools, classes, learners, guardians, consent, enrolment, assessments, activities, curriculum, content management, kits, QR codes, notifications, reports, subscriptions, rewards.
- **Offline support.** Nothing is cached or stored on devices. The schema and conventions are prepared for it (Phase 0 §8), but no service worker, local storage or sync exists. The website states offline learning is *planned*.
- Blog, Why AkabaGO page, Partner with Us page and form, Log In. The home page's "Partner with Us" button scrolls to a section that says the form is coming soon. No contact email or phone is published because none was supplied.
- Real illustrations, photography, official logo file (a text wordmark stands in), sample printable cards.
- Privacy policy, child-safety policy, terms, cookie notice (the footer says they will be published before any child data is collected).

## Quality limits

- **Kinyarwanda copy is an unreviewed AI draft.** A native-speaker review is required before launch (`localization.md`).
- Accessibility: structure and contrast are designed and checked, but there has been **no screen-reader pass and no automated axe run**.
- Browser checks were done in headless Chrome only (desktop, 320/360/390 mobile widths, 768 tablet width). Not tested on real low-end Android devices, Safari or Firefox.
- Performance: the home page ships about 7 kB gzipped CSS, no custom JavaScript, plus Livewire's runtime and a self-hosted variable font. **No Lighthouse or real-network measurement has been made.**
- The Livewire interaction was verified in headless Chrome. The no-JavaScript path (plain `?step=N` links) is covered by a feature test, not by a browser test with JavaScript disabled.
- Larastan is at level 6. It should rise (target 8) when the model layer exists.
- The CI workflow is untested on a real runner.
- The skeleton `users` table and `App\Models\User` are placeholders to be replaced in Phase 2.

## Deviations from Phase 0

See `docs/phase0/07-phase1-amendments.md` (PHPUnit instead of Pest, local MySQL via official binary instead of Docker, port 3307, four language concepts, deferred packages).

## Decisions still open

| # | Decision | Needed by | Note |
|---|----------|-----------|------|
| Q3 | Hosting region and data residency | First production deploy | Open by instruction. Infrastructure and legal review |
| Q4 | What a provisional enrolment may contain, what counts as sufficient authorisation, whether schools must verify the activating adult | **Before any learner-creating code (Phase 2)** | Needs counsel. The strictest design is the default (guardian contact + opaque code only) |
| Q12 | Whether a learner has a home-language field | Phase 2 migration | Needs counsel. Omitted by default |
| Q11 | How language of instruction is recorded | Phase 2 | Recommended mechanism in `docs/phase0/02-database.md` §6 |
| Q5–Q10 | Home-only use, parent–teacher messaging, content-admin domain, learner PIN, SMS OTP, curriculum documents on hand | Phase 2–3 | Defaults chosen are in Phase 0 `00` §7 |
| — | Official REB curriculum documents and reuse permission | Phase 3 | Not yet obtained or reviewed. No curriculum codes exist in the system |
| — | Official logo and brand assets | Before launch | A text wordmark is a placeholder |
| — | Contact details for partnership enquiries | Before launch | None supplied, so none published |
| — | Cookie notice requirement | Before launch | Legal question |
| — | Production MySQL hosting and exact 8.4.x patch policy | Hosting decision | Dev uses 8.4.11. Newer patch releases should be tracked |
