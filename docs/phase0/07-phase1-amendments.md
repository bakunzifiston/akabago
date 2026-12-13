# 07 Phase 1 Amendments to Phase 0

Written during Phase 1 under the Technical Lead's authority to revise Phase 0 decisions. **Phase 0 files 00–06 were left unchanged** so the history of reasoning stays intact. Where they differ from this file, **this file wins**. Full context: `docs/phase1/architecture-and-decisions.md`.

| Phase 0 item | Amendment | Reason |
|--------------|-----------|--------|
| 00 §2, 01 §3: Laravel 13, Livewire 4.x, MySQL 8.4 | **Confirmed and installed**: Laravel 13.46.0, Livewire 4.4.12, MySQL 8.4.11, Tailwind 4.3.5 | Verified by installation, test run and browser check |
| 01 §3, 05 §2: Pest + Pest plugins | **PHPUnit 12** with Livewire's own test helpers | Pest 4 conflicts with the skeleton's `symfony/process` 8 and PHPUnit 12.5. Pest 5 requires PHPUnit 13. No loss of capability |
| 00 §4 A7, 05 §2–3: Docker for local MySQL | **Official MySQL 8.4 binary via `scripts/dev-mysql.sh`**, port **3307**. Docker remains an acceptable alternative | Docker daemon not available here. Port 3306 was occupied by another service |
| 01 §4 (D15): three language concepts | **Four**: interface, content, **instruction, audio**. `App\Support\Locale\LanguageRole` | The Technical Lead brief names audio/pronunciation language separately. Phase 0 already stored audio locale on assets, now it is a named concept |
| 00 Q2 (interface languages) | **Resolved: English and Kinyarwanda**, extensible | Product Owner instruction |
| 01 §3: Fortify, Sanctum, Spatie, DomPDF, QR installed in Phase 1 | **Deferred** to the phases that use them. All dry-run verified compatible with Laravel 13 | "Avoid unnecessary dependencies" and "do not implement business modules prematurely" |
| 05 Phase 1 scope (auth, tenancy classes, audit logger) | Auth, tenancy support classes and the audit logger moved to **Phase 2**, built together with the first school-scoped models and their isolation tests | A tenancy layer with no models cannot be meaningfully tested |
| 01 §4: `/{locale}` URLs | Implemented as designed, with a session memory of the last choice | — |
| 01 §6 / 03: CSP | **Not implemented in Phase 1**, recorded as a blocking item before real data | Needs nonce work and testing with Livewire |
| 00 D12: marketing site in the same app | Implemented as the `Public` module | — |
| Local "AGENTS.md / CLAUDE.md" files in the Laravel skeleton | Not included in the repository | Not part of the product |

New decisions F1–F14 are in `docs/phase1/architecture-and-decisions.md` §2.
