# Design System (Phase 1)

Warm, playful, modern, trustworthy: friendly enough for families, professional enough for schools and partners. Not a cartoon game, not a generic admin dashboard. The living reference is `/en/design-system` (local and testing environments only).

## Colour

**Official palette (approved by the brand owner; source of truth).** It replaces the earlier green-led working palette (`#159B62`, `#F5BD45`, `#F28C68`, `#5C80C9`, `#17352B`, `#FFF9EC`), which was superseded when the official values were supplied. Several official values do not pass WCAG AA as text on every background, so each colour has a scale and a role. Contrast was calculated (WCAG 2.x relative luminance), not estimated.

| Role | Token | Hex | Contrast | Use |
|------|-------|-----|----------|-----|
| Primary Blue | `brand-500` / `brand-600` | `#2563EB` / `#1D4ED8` | white on `#2563EB` 5.17:1; on `#1D4ED8` 6.70:1 | Buttons (`brand-600` = the official blue), links, active states; `brand-700` hover |
| Success Green | `grow-500` | `#16A34A` | ink on it 5.42:1; **white only 3.30:1** | Progress and growth. Fill with dark text; `grow-700` `#166534` (7.13:1 white) is the text shade |
| Discovery Yellow | `sun-500` | `#F59E0B` | ink on it 8.31:1 | **Fill only**, dark text. `sun-700` `#92400E` is the text shade |
| Energy Orange | `coral-500` | `#F97316` | ink on it 6.37:1 | **Fill only**, dark text. `coral-700` `#9A3412` is the text shade |
| Deep Navy | `ink` | `#0F172A` | 17.85:1 on white | Text and dark surfaces |
| Sky Blue | `learn-500` | `#38BDF8` | ink on it 8.33:1 | Fill; `learn-700` `#0369A1` (5.93:1 white) for text and buttons |
| Creative Purple | `magic-500` / `magic-600` | `#8B5CF6` / `#7C3AED` | white on 500 **4.23:1**; on 600 5.70:1 | Imagination and stories. Text and buttons from `magic-600` |
| Soft Pink | `bloom-300` | `#F9A8D4` | ink on it 9.84:1 | Fill only; `bloom-700` `#BE185D` is the text shade |
| Warm Cream | `cream` | `#FFF7E6` | n/a | Warm section surface |
| Main Background | `surface` | `#F8FAFC` | n/a | Neutral page surface |
| Secondary Text | `secondary` | `#64748B` | 4.76:1 on white, 4.55:1 on surface, **4.46:1 on cream** | Official secondary text for white/surface backgrounds and large text |
| Body copy (derived) | `ink-muted` | `#475569` | 7.6:1 on white, 7.1:1 on cream | **Deliberate deviation:** a darker slate of the same hue, used for body copy on cream and tinted areas where `#64748B` falls just under AA |
| Borders | `line` | `#E2E8F0` | decorative | Borders and dividers (never the only cue) |

Rules: never use `sun-*`, `coral-*` or `bloom-*` (500 and lighter) as text on a light background. Never signal status by colour alone. Green means progress, blue means action. Tokens live in `resources/css/app.css` (`@theme`); illustrations use the same hex values (the only off-palette colours are Kanyana's skin and hair).

## Typography

Nunito Variable (rounded, highly legible, supports Latin Extended for Kinyarwanda), **self-hosted** through npm. Headings 800 weight with balanced wrapping. Body 16 to 18px, line-height relaxed, line length limited by layout. System rounded fonts are the fallback.

## Components (`resources/views/components`)

`x-layouts.public`, `x-site-header`, `x-site-footer`, `x-logo` (text wordmark until the official logo file is supplied), `x-container`, `x-section` (tones: plain, cream, soft, deep), `x-button` (primary, secondary, accent, ghost), `x-card` (accent bar), `x-badge`, `x-notice`, `x-letter-tile` (decorative letter/number motif), `x-language-switcher`.

## Interaction and motion

- Minimum touch target 44px (`min-h-11` / `min-h-12`). A single high-contrast focus ring for every focusable element.
- Motion is limited to small transitions and tile rotation, wrapped in `motion-safe:`. A global `prefers-reduced-motion` rule shortens animations to near zero.
- No carousels, parallax or heavy effects. No JavaScript is needed to read or navigate the page.

## Accessibility measures in place

Landmarks (`header`, `nav`, `main`, `footer`), skip link, one `h1`, `lang` on `<html>` and on language links, `aria-current` on the current language and journey stage, `aria-live` on the journey panel, labelled navigation regions, decorative graphics hidden from assistive technology, visible text alternatives. Verified in automated tests (structure) and by browser inspection. **Not yet done:** a full screen-reader pass and an automated axe run. Both are scheduled in Phase 2 before authenticated screens exist.

## Imagery

No photographs or illustrations are used yet. The hero uses CSS letter tiles. Authentic illustrations of African children learning (per the brief) must be commissioned. The Kanyana story is text only for now and is labelled **"An illustrative story"** with a disclaimer that she is fictional.

## Authenticated portals (later phases)

Portals reuse these tokens and components but with calmer, role-appropriate layouts (parent: warm and simple; teacher: efficient; school and content admin: denser tables). Learner mode uses larger targets and audio-first screens. None of this exists yet.

## Phones (signed-in screens)

Verified with `scripts/e2e-mobile.mjs` (headless Chrome with mobile emulation; `E2E_WIDTH=390` or `320`). It visits 21 screens as a guardian, school administrator, teacher and platform administrator and checks: **no sideways scrolling**, **every control at least about 38px in both directions**, no console errors and no 5xx responses. Last run: 41 of 41 checks at 390px and at 320px.

- Plain text links inside cards and lists get extra vertical padding at 640px and below (one rule at the end of `resources/css/app.css`). Buttons and navigation pills already have `min-h-11` or more and are excluded.
- The portal logo link is 44px tall.
- Not covered by the script: very long names and emails (they wrap with `break-all` where it matters), landscape phones, and real devices. A script cannot judge whether a screen *feels* easy to use; the screenshots from `SHOTS_DIR` are for a human to review.
