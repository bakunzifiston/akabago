# Design System (Phase 1)

Warm, playful, modern, trustworthy: friendly enough for families, professional enough for schools and partners. Not a cartoon game, not a generic admin dashboard. The living reference is `/en/design-system` (local and testing environments only).

## Colour

The brand colours are used as specified, but **their raw values do not all pass WCAG AA for text**, so each has a scale and a role. Contrast was calculated (WCAG 2.x relative luminance), not estimated.

| Role | Token | Hex | Contrast | Use |
|------|-------|-----|----------|-----|
| Growth green (brand) | `brand-500` | `#159B62` | white on it **3.56:1** | Fills, icons, large display text. **Not** body text or small buttons |
| Green (action) | `brand-700` | `#0F7A4D` | white on it 5.37:1 | Buttons, links, active states |
| Dark green | `brand-800/900` | `#0C6B43` / `#0A4E32` | 6.56:1 / higher | Hover, dark sections |
| Discovery yellow | `sun-500` | `#F5BD45` | dark ink on it **7.75:1**; white 1.71:1 | **Fill only**, always with dark text |
| Playful coral | `coral-500` | `#F28C68` | ink on it 5.52:1; white 2.41:1 | **Fill only**, always with dark text. `coral-700` `#B4532F` (4.98:1) is the text-safe shade |
| Learning blue | `learn-500` / `learn-700` | `#5C80C9` / `#3F63AD` | white on 500 **3.90:1**; on 700 5.83:1 | Use `learn-700` for text and buttons |
| Dark text | `ink` | `#17352B` | 13.3:1 on white, 12.7:1 on cream | Body text |
| Muted text | `ink-muted` | `#4A6359` | 6.5:1 on white, 6.2:1 on cream | Secondary text |
| Cream | `cream` | `#FFF9EC` | n/a | Warm page surface |

Rules: never use `sun-*` or `coral-*` (500 and lighter) as text on a light background. Never signal status by colour alone. Tokens live in `resources/css/app.css` (`@theme`).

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
