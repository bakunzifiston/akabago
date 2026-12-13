# Localization (Phase 1)

## Four different meanings of "language"

| Role (`App\Support\Locale\LanguageRole`) | Meaning | Owner | Where it lives | Phase 1 status |
|------------------------------------------|---------|-------|----------------|----------------|
| `Interface` | Language of menus, buttons, notices an **adult** sees | The user | URL prefix + session now, `users.locale` from Phase 2 | **English and Kinyarwanda**, implemented |
| `Content` | Language of learning content shown to a **learner** | Guardian or teacher choice, per content version | `languages` table + translation rows (Phase 2/3) | Nothing configured, no default |
| `Instruction` | Language in which a class is **taught** | The school (recorded, never inferred) | `language_of_instruction_settings` (Phase 2) | Nothing configured, no default |
| `Audio` | Language and pronunciation of recorded audio | The audio asset | `content_item_version_assets.locale` (Phase 3) | Nothing configured, no default |

Rules enforced in code and tests (`tests/Feature/Public/LanguageSeparationTest.php`):

1. Changing the interface language changes **only** the interface language.
2. Content, instruction and audio languages have **no defaults**. An empty list means "not configured", never "fall back to English".
3. A language that is valid for one role is not automatically valid for another (`supports(Content, 'rw')` is false until content languages are configured).
4. No language-of-instruction or language policy is encoded anywhere. Schools record their own setting. Policy documents are to be obtained and verified (see `docs/phase0/04-curriculum-and-ux.md` §2).

## Interface language: how it works

- Public URLs are `/{locale}/…` (`/en`, `/rw`). Unknown prefixes are 404. Search engines get `hreflang` alternates and a `canonical` link.
- `/` redirects to: the visitor's remembered choice, then the browser's `Accept-Language` (explicit matching, so the configured default really applies), then the configured default (`APP_LOCALE`).
- `SetInterfaceLocale` middleware validates the prefix against `config('akabago.languages.interface.supported')` and sets `app()->setLocale()`.
- Livewire components keep the locale in component state and re-apply it on each update, because update requests do not re-run route middleware.
- Strings: `lang/<code>/<file>.php`, nested keys, `:placeholder` parameters. **No hardcoded text in Blade.**

## Adding a language

1. Add the code and its native name to `config/akabago.php` (`native_names`, `interface.supported`).
2. Add `lang/<code>/site.php` and `home.php` (and any future files). `TranslationParityTest` fails if files, keys or placeholders differ from English, or if a string is identical to English.
3. Have a native speaker review it. Keep the review warning in each file until they approve.
4. Check plural and number rules, font coverage and text expansion in the layouts.

## Kinyarwanda status: DRAFT

The Kinyarwanda strings were written by an AI assistant and are **not reviewed by a native speaker**. They must be reviewed for wording, tone, orthography and cultural fit before public launch. Specific points for the reviewer:

- The brand interpretation of "Akaba aragiye" (a hopeful meaning, not a literal translation).
- The tagline translation ("Intambwe nto. Ibyavumbuwe bikomeye. Ejo hazaza heza.").
- Educational terms (literacy/numeracy phrasing, "nursery", "lower primary").
- Tone: warm for parents, respectful for teachers.

Each `lang/rw` file carries a header saying so, and a test requires that header to stay until someone removes it deliberately.

## Not yet localized or decided

Number and date formatting beyond Laravel defaults, right-to-left support (not needed for these languages), locale-specific SEO metadata beyond title/description, content translation workflow (Phase 3), the signed-in user's saved preference (Phase 2).
