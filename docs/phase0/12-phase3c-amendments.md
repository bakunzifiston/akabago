# Phase 3C amendments

- New module `Activities` (depends on Identity, Content, Curriculum, People); Portal may depend on it. Enforced in `ModuleBoundariesTest`.
- Learner mode is adult session state + PIN, not a child account. Children have no login, email or password.
- Attempts store only ids, language, duration, outcome and per-question correctness; a test fixes the column list so additions need privacy review.
- Content language is chosen per play session by the adult, resolved strictly with no fallback.
- Open: attempt retention and lawful basis (legal-review L13); no offline support; no staff-facing progress reports.

## Amendment: two-factor authentication (after 3C)
- Fortify's two-factor feature is on with `confirm`; staff must enrol (Portal module: `TwoFactorRequirement`, `RequireTwoFactorForStaff`, `SecurityPage`). Config: `akabago.two_factor.enforce`.
- A Content-Security-Policy with per-request nonces is sent on every page; Livewire runs its CSP-safe build.
