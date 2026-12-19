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

## Authenticated portals

Portals reuse these tokens with calmer, role-appropriate layouts (parent: warm and simple; teacher: efficient; school and content admin: denser tables). Learner mode uses larger targets and audio-first screens.

The signed-in shell (`x-layouts.portal`) is a collapsible sidebar with role-grouped navigation. Dashboard and reports widgets live under `resources/views/components/ui/` (`x-ui.stat`, `x-ui.panel`, `x-ui.bars`, `x-ui.columns`, `x-ui.empty`, `x-ui.avatar`) and Lucide icons via `x-icon`. Charts are CSP-safe SVG, not Chart.js.

## Phones (signed-in screens)

Verified with `scripts/e2e-mobile.mjs` (headless Chrome with mobile emulation; `E2E_WIDTH=390` or `320`). It visits 21 screens as a guardian, school administrator, teacher and platform administrator and checks: **no sideways scrolling**, **every control at least about 38px in both directions**, no console errors and no 5xx responses. Last run: 41 of 41 checks at 390px and at 320px.

- Plain text links inside cards and lists get extra vertical padding at 640px and below (one rule at the end of `resources/css/app.css`). Buttons and navigation pills already have `min-h-11` or more and are excluded.
- The portal logo link is 44px tall.
- Not covered by the script: very long names and emails (they wrap with `break-all` where it matters), landscape phones, and real devices. A script cannot judge whether a screen *feels* easy to use; the screenshots from `SHOTS_DIR` are for a human to review.

## Portal shell and sign-in (UI modernisation)

One shared shell for every signed-in role (`resources/views/components/layouts/portal.blade.php`), built from the same tokens and the official palette. No new colours were introduced.

| Part | How it works |
|------|--------------|
| **Sidebar** | Grouped navigation with Lucide icons, an active marker and a role badge (Platform administrator, Content administrator, School administrator, Teacher, Parent or guardian, Additional caregiver). A collapsible column from 1024px (icons only, remembered in `localStorage`), a slide-in **drawer** with a backdrop below that. Items come from `PortalNavigation`, which uses the same authorisation rules as before; the server still authorises every page. |
| **Header** | Menu or collapse button, breadcrumb (Home › page), notification bell with a count that is also read out to screen readers, EN/RW switch, and a user menu (account, security, sign out). The user menu is a `<details>` element, so it works without JavaScript. |
| **Dashboards** | Per role, from real records only (`DashboardPanels`): KPI cards, small SVG charts (learners per school or class, learners joining by month, content by stage) drawn with attributes, not inline styles, and plain lists. Nothing about a child's answers or progress is shown to staff. Guardians and caregivers see their own children's practice count and last-played date (their right, and the caregiver only with `can_view_progress`). |
| **Components** | `x-icon`, `x-ui.stat`, `x-ui.panel`, `x-ui.empty`, `x-ui.bars`, `x-ui.columns`, `x-ui.avatar`, `x-ui.alert`, `x-ui.submit`, `x-form.password`. |
| **Icons** | [Lucide](https://lucide.dev) (ISC licence). `scripts/build-icons.mjs` copies only the icons we use from the `lucide-static` dev dependency into `resources/icons/lucide.php`; there is no runtime icon dependency. A test checks that every icon named in a view exists. |
| **Sign-in** | Split screen: form on one side, the Kanyana-and-friend illustration, tagline and partner chips on the other (decorative, hidden on phones and tablets). Show/hide password button, remember-me, forgot-password link, inline error that marks the fields `aria-invalid`, a clear "working" state on submit, EN/RW switch. The same layout serves reset, two-factor, confirm-password and invitation pages. Authentication routes, protections and rules are untouched. |
| **JavaScript** | Plain script on `data-` attributes (`app.js`), because the content security policy forbids inline handlers and Alpine expressions. Drawer: focus moves in and returns, Escape closes, backdrop click closes. Everything degrades without JavaScript. |

Verified by `tests/Feature/Portal/ShellAndAuthUiTest.php` and, in a real browser, `scripts/e2e-ui.mjs` (202 checks: every role at 1280, 820 and 390px; drawer, collapse and remember, user menu, Escape, finger-sized links, no sideways scroll, keyboard skip link, login error and password toggle). Screenshots are written to `docs/ui-review/`.

Not covered: the children's learner area (`components/layouts/learner.blade.php`) keeps its existing friendly design; real devices; a formal contrast audit (colours come from the contrast-checked tokens); screen-reader testing by a person.

## Colour, charts and module pages (second UI pass)

**Tones.** Every colour use in the portal goes through a *tone* class (`tone-brand`, `-grow`, `-sun`, `-coral`, `-learn`, `-magic`, `-bloom`) that sets
`--tn-tint`, `--tn-ink`, `--tn-solid`, `--tn-on` and `--tn-deep` from the official palette. Helpers: `.tn-tint`, `.tn-solid`, `.tn-ink`, `.tn-top`, `.tn-left`.
Nothing outside the palette is introduced. Solid tiles pair `--tn-solid` with `--tn-on` (white or ink) chosen for contrast.

**Sidebar.** Deep-navy gradient; each item has a coloured icon tile (`.nav-icon`, tone per route in `PortalNavigation`); the role badge sits in a card; group labels are tinted.

**Dashboards.** `x-ui.hero` (coloured welcome banner with Kanyana), `x-ui.stat` (tinted icon tile, coloured top edge), `x-ui.panel` (tone edge and icon chip).

**Charts** (all SVG, no inline styles, so the strict CSP holds; each has an `aria-label` and a text alternative):
`x-ui.donut` (pie/donut with a text legend), `x-ui.trend` (line + area, tooltips, screen-reader table), `x-ui.spark` (tiny trend for a card), `x-ui.bars` (`tone="rainbow"` cycles palette colours).
Only real counts are charted. Staff and platform dashboards never chart a child's results; a guardian's weekly practice sparkline appears only where `can_view_progress` is set.

**Module pages and forms.** `x-ui.page-header` (icon tile + h1) opens each page; the page root carries a tone class. `.surface` is a card/form with a tone bar on top;
`.surface-row` is a list row with a tone bar on the left. Fields (`.field-control`) are tinted with a coloured border and a blue focus ring; labels are bolder; errors carry an icon;
tables get tinted headers and striped rows (never applied to `.sr-only` tables). Button variants: primary, secondary, accent (yellow), success (green, for publish), danger (red outline, for end/remove/withdraw), ghost.

Not done: the modal for destructive confirmations (still the browser's own prompt), a formal contrast audit of every tone pairing, real-device and screen-reader testing, and the learner (child) screens, which keep their own design.

## Home page hero (premium playful redesign)

Blue, yellow and green theme from the official palette: layered radial glows (sky, sun, grass) over a pale gradient, a soft wave into the next section, and a bold
deep-blue-to-green headline (both ends dark enough to read; the Kinyarwanda headline is sized one step smaller because the sentence is longer).

- **Depth.** The "3D" look is made from SVG and CSS only: isometric toy blocks (`x-art.cube`, three lit faces), characters with soft shadows standing on the game card, glossy
  spherical journey steps, and a gentle pointer parallax (`.parallax`, set in `app.js`, mouse only, off for reduced motion). No images, libraries or WebGL.
- **Journey.** The three steps (first letter, first sound, first word) are glossy numbered spheres joined by a dotted path; the first one ripples. Still an ordered list.
- **Game.** Blue-to-green header band, a progress track that fills as Kanyana walks, dots that pop with a ripple, answer buttons edged blue, yellow and green, a three-star finale,
  claps and confetti, and sound (`public/sounds`, made by `scripts/make-game-sounds.py`) with a mute button. No JavaScript: the illustrated scene is shown instead.
- **Layout.** At 390px the grid is a single `minmax(0,1fr)` column so nothing can push the page wider than the screen.
