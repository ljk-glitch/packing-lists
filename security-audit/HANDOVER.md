# Release-candidate handover for the independent audit

> **Historical (1.3.80 audit).** Versions and "live" statements below describe 2026-12-14 before 1.3.81. Current state: [docs/CURRENT_STATE.md](../docs/CURRENT_STATE.md).

Read `CODEX-BRIEF-*.md` first (entry point and report format), then this file. Tags: **Implemented** (found in the code), **Planned**, **Unverified** (cannot be seen from the repository), **Executed** (a test was run), **Mocked**, **Static** (read only), **Owner-confirmed** (Loris observed it on the live site).

## 1. The release candidate

| Item | State |
|---|---|
| Repositories | `ljk-glitch/packing-lists` (public: apps, plugin, tests, docs). `ljk-glitch/app-data` (private data repo: **not provided and out of scope**) |
| Reviewed state | `main` at `bbf0193` (squash of PR 60) plus one docs-only pull request that adds `AGENTS.md`, `docs/invariants.md` and `security-audit/*.md`. The exact commit is in `COMMIT.txt`; the source zip in the package is that tree. No code differs from `bbf0193`. |
| Plugin | Tour Book **1.3.80** (`tourbook.php`, `readme.txt`, zip `tourbook-1.3.80.zip` in the package, built from the same files, `php -l` clean on all 23 PHP files) |
| Service-worker caches (read from each `sw.js`) | Debrief `debrief-v36` (equals `APP_VER` in `app.js`), Packing Lists `packing-v10`, Gel Lab `gel-lab-v7`, Race Notes `race-notes-v6`, Apps hub `apps-hub-v4`. `/sync/` has no service worker |
| Runtime | Apps: static files, no build, a modern browser (Safari on iPhone is the owner's device). Plugin: WordPress 6.2+, PHP 7.4+; Elementor (Pro on the live site) optional; PHP extensions listed in `docs/hosting.md` (Imagick optional, XMLReader, mbstring, zlib, exif) |
| Open pull requests | none (PR 47 closed unmerged, PR 58-60 merged) |
| Repository vs production | Plugin: live site runs **1.3.80** (**Owner-confirmed** by Loris, 2026-12-14); 1.3.81 is merged to `main` but **not installed**. Apps: GitHub Pages serves `main`; the owner reports debrief-v36 live; whether Pages finished building the last merge is **Unverified** from here. Devices may hold older cached app versions (the service worker is network-first; one device on an old version is unidentified). WordPress host, PHP version, cron, Plesk, DNS, backups: **Unverified** |
| Unfinished / unverified functionality | See section 7. In short: the plugin changes since 1.3.45 have never run under the WordPress test suites; live swisstopo/Overpass pass look-up is unverified; XS size is missing in the Gutenberg picker on the live site; public separate-origin tools are **Planned** |

## 2. System overview (verified against the code, 2026-12-14)

| Component | Where | What exists | Evidence / status |
|---|---|---|---|
| Tour Book plugin | `tourbook-wp/tourbook/` | Post types and rewrites (`post-types.php`), GitHub import as drafts (`auto.php`, `import.php`), GPX/track handling and trimming (`gpx.php`, `privacy.php`), photos incl. metadata removal (`photos.php`, `media.php`, `photo-inbox.php`), rendering and widgets (`render.php`, `shortcodes.php`, `elementor-widgets.php`, `elementor.php`, `layout.php`), SEO and schema.org (`seo.php`), Nolio season numbers (`nolio.php`), sharing (`share.php`), admin (`admin.php`), editor typography/patterns (`typography.php`, `clean-page.php`, `assets/tourbook-blocks.js`) | Static + plain-php tests. Live on 1.3.79 (import of tours and photos **Owner-confirmed**) |
| Gutenberg integration | `typography.php`, `clean-page.php`, `tourbook-editor.css`, `tourbook-blocks.js` | Size presets XS-XXL, Day label block style, 8 patterns (Intro, Stage, Section, Image, Wide image, Gallery 2/3, Quote), clean page, lock check | Markup tested with stubs; never run in a real editor by the author. XS missing in the live picker (**Owner-confirmed**) |
| Elementor integration | `elementor.php`, `elementor-widgets.php`, `clean-page.php` | Widgets (header, stats, report, photos, ...), Tour report widget showing Gutenberg text, one-time layout edits on explicit admin action with backup in post meta | Fixtures only; old tours untouched by default |
| Tour Debrief | `debrief/` (`app.js`, `schema.js`, `photos.js`, `regions.json`) | Tour records (ski, run/hike, ride), avalanche fields, patterns, Nolio import incl. historical browser and races (`nolioPatch`, `fetchFit`), FIT parser (`parseFit`), multi-day `stages[]` with `sup` for supplementary training, summit and pass look-up (`passTops`, `passWindows`, swisstopo + Overpass), regions, backup/restore, photos | schema/browser tests (Executed, Nolio/GitHub/pass sources Mocked) |
| Packing Lists | `index.html`, `sw.js` | Checklist app, offline | smoke test only (`browser.test.js`) |
| Gel Lab | `gels/` | Fuel calculator and race fueling plan | smoke test only |
| Race Notes | `voice-notes/` | Voice journal | smoke test only |
| Apps hub | `apps/` | Launcher page | smoke test only |
| Shared sync | `sync.js`, `sync/` | Record-level merge, tombstones, private-repo check, secret exclusion, strict local writes | Executed against an in-memory fake GitHub (Mocked) |
| Private data repo | `ljk-glitch/app-data` (not provided) | `debrief.json`, `packing.json`, `gel-lab.json`, `race-notes.json`, branch `photo-inbox` | Out of scope |
| Nolio integration | browser: `debrief/app.js`; server: `includes/nolio.php` | Read-only key; device-only in the app; constant or option in WordPress | Mocked |
| Multi-day, cycling, supplementary | `schema.js cleanTour`, `import.php tourbook_attach_stages`, `render.php` | `stages[]`, `kind:"ride"`, `sup:1`, per-stage tracks (`_tb_segs`), day list | `multiday-checks.php`, `cycling-checks.php`, `schema.test.js` |
| FIT / multi-segment GPX | `schema.js parseFit`; `includes/gpx.php` | FIT in the app (no GPX import in the app); GPX parsing and segment handling in WordPress | FIT: fuzz and size tests; GPX: security-checks (need WordPress) |
| Photography | `debrief/photos.js`; `photos.php`, `photo-inbox.php` | Canvas re-encode, inbox branch, WP metadata stripping, fingerprint acknowledgement | `browser.test.js` (ExifTool), `photo-ack-checks.php` (Executed); WP stripping suites need WordPress |
| Public vs personal deployment | one origin: `ljk-glitch.github.io/packing-lists/` | All apps share it. A public Packing Lists / Gel Lab on a separate origin is **Planned** (not built) | `SECURITY-LIMITATIONS.md` 1 |
| SEO / structured data | `includes/seo.php`, `docs/seo.md` | Titles, descriptions, canonicals, Open Graph, schema.org, sitemap | `seo-checks.py` needs fixtures (not run); Lighthouse not measured (optional, manual) |
| Offline | per-app `sw.js` | Network first, cached copy offline; each app deletes only its own cache prefix | `browser.test.js` offline checks (Chromium only) |

**Changes since the previous documented baseline** (debrief-v23 / plugin 1.3.46): races and a historical activity browser (v25), rides, passes, regions, time in use (v26), pass look-up in several iterations (v27-v36: high-point windows, swisstopo + OpenStreetMap, road passes, retries), stage track reload and error messages (v32-v33), app version line (v31), sync tie-break keeps the fuller copy (v34); plugin 1.3.47-1.3.80: supplementary stages, stats scaling, Tour report widget, shared typography, clean page, stage pattern, editor diagnostics, cycling stage list, passes for every activity (1.3.79), real stage heading and report patterns (1.3.80). Full history: `CHANGELOG.md`.

## 3. Invariants
`docs/invariants.md` (25 numbered rules with the file or test that enforces each).

## 4. Design and editor compatibility
Authoritative: `STYLE_GUIDE.md` (typography, spacing, colours, widths, patterns, captions, a per-element table for Gutenberg / Elementor / published page, and the list of unresolved values). Design rules: `docs/design-system.md`. Statements in it are marked as confirmed by the owner, read from code, or measured live (Safari inspector, 2026-12-14, one old Elementor tour).

Known intentional or tolerated differences: the editor look approximates the published page (editor CSS mirrors the front-end rules, theme styles still leak in); the theme adds `h2` letter spacing (-0.02rem) that the plugin does not set; an old Elementor tour keeps its own values (for example intro 21 px, caption `#666`) next to the plugin's (intro 20 px, caption `#6B6B6B`); other muted greys in the plugin are still `#6e6e6e`; older Elementor reports are kept working by leaving them untouched unless the owner turns the clean page or the report widget on.

Visual evidence: **none exists for 1.3.80.** The project files hold earlier mockups (`tourbook-wp/*-mockup/`, `handoff/`) that are design proposals, not renderings. For 1.3.80 only the stage markup was measured in headless Chromium against the plugin CSS (not saved as a test).

## 5. Security handover
Full finding table (27 rows: finding, severity, root cause, fix with file and line, tests, status): `SECURITY-AUDIT.md`. It describes the first audit (plugin 1.3.44). Summary of what remains true, and what is new since:

| Area | Remediation (file / function) | Regression test | Verification | Remaining limitation |
|---|---|---|---|---|
| Stored XSS, untrusted data (findings 1-3) | delegated events, `esc()`, `schema.js cleanTour/parseBackup`, `hasDangerousKey` | `schema.test.js`, `browser.test.js`, `browser-extra.test.js` | Executed (Chromium) | WebKit/Safari not tested |
| Credentials in sync (4) | `sync.js SECRET_RE`, device-only `nolio.key` | `browser.test.js` | Executed | Token in browser storage on a shared origin (accepted) |
| CSP, shared origin (5-6) | CSP meta on debrief and sync; partial on other apps | CSP presence | Executed | other apps need `unsafe-inline`; separate origin Planned |
| Private-repo check, merge, retries (7-9, 26-27) | `sync.js checkPrivate`, `mergeTours`, strict writes | `browser*.test.js` | Mocked (fake GitHub) | real GitHub rate limits and conflicts untested |
| Photos (10-14, 18, 21) | `photos.js`, `photos.php`, `photo-inbox.php` | `browser.test.js`, `photo-ack-checks.php`; `security-checks.php`, `webp-checks.php` | Executed; WP suites last run on 1.3.44-45 | Imagick, HEIC/AVIF/GIF untested; bytes stay in Git history until the branch is deleted |
| Limits, FIT (15-16) | `schema.js LIM`, `parseFit` | `schema.test.js` | Executed | real-world FIT variety |
| Plugin findings M01-M09 etc. (22) | plugin 1.3.31-1.3.34 | `security-checks.php` (51), `privacy-checks.php` (27) | Executed once on real WordPress 6.7.12; **not re-run** on 1.3.46-1.3.80 | |
| **New since the first audit** | pass look-up sends track windows to swisstopo and Overpass; `clean-page.php` and `elementor.php` admin-post actions (capability + nonce read by hand); patterns (static markup); report widget renders post content with `do_blocks` | plain-php checks only | **Static** | no dynamic security test for the new admin actions |

Accepted risks: `SECURITY-LIMITATIONS.md` (browser-stored token, shared origin, broad `connect-src`, photo bytes in Git history, acknowledgement oracle, untested Imagick, suppressed escaping warnings, new items 9-14).

Personal data and WordPress: only the importer allowlist crosses (`import.php:24 tourbook_debrief_public`; field table in `docs/data-formats.md`, rules in `docs/privacy.md`). Private and never imported: partners, group, decisions, reasons, story, lessons, notes, `passesNote`, raw private places. Track points near private places are trimmed (summer); ski tours are shown untrimmed by the owner's choice. Passing tests does not prove security.

## 6. Testing and evidence
Run from the repository root. Latest raw outputs: `artifacts/` in the package (run 2026-12-14 on the reviewed state). Fixtures are synthetic; GitHub is `tests/fakegithub.js`.

| Suite | Command | Needs | Result | Class |
|---|---|---|---|---|
| Schema, merge, FIT | `node tests/schema.test.js` | Node 22 | 102 pass | Executed |
| Browser (XSS, CSP, credentials, sync, photos, offline) | `node tests/browser.test.js` | Playwright + Chromium, ExifTool | 80 pass | Executed; GitHub/Nolio Mocked |
| Browser extra (phone UI, sync errors, quota, hostile Nolio, big FIT) | `node tests/browser-extra.test.js` | same | 56 pass | Executed; Mocked sources |
| Clean page, patterns | `php tourbook-wp/tests/clean-page-checks.php` | php | 44 pass | plain php, WordPress stubbed |
| Cycling, passes, includes loaded, versions agree | `php tourbook-wp/tests/cycling-checks.php` | php | 40 pass | plain php |
| Multi-day | `php tourbook-wp/tests/multiday-checks.php` | php | 20 pass | plain php |
| Photo acknowledgement | `php tourbook-wp/tests/photo-ack-checks.php` | php | 4 pass | plain php |
| Lint | `php -l` on every plugin file; `node --check debrief/*.js sync.js` | php, node | clean | Static |
| Security, privacy, webp, handoff (importer, escaping on 17 surfaces, capabilities) | `php tourbook-wp/tests/{security,privacy,webp,wp-handoff}-checks.php` | WordPress 6.2+ at `/tmp/wp/wp-load.php` with a database (Imagick optional) | **Not run** here. Last run on plugin 1.3.44-1.3.45: 51 / 27 / 15 / 33 pass (`artifacts-first-audit/`) | Executed once on real WordPress |
| SEO | `seo-fixtures.php` then `python3 tourbook-wp/tests/seo-checks.py` | WordPress + fixture HTML | **Not run** (the Python script fails without fixtures; not a product result) | |

Known fixture problems: the first audit fixed five plugin fixtures (see `TEST-RESULTS.md`); no test was loosened to pass. Coverage of recent functionality: passes, stages, rides, clean page and patterns have plain-php checks only; the pass look-up network paths, `Reload track from Nolio` and the sync tie-break have browser or schema tests with stubbed sources. **Untested**: a real WordPress with 1.3.46-1.3.80, real Gutenberg and Elementor rendering, Imagick, Safari/WebKit and iOS, live GitHub/Nolio/swisstopo/Overpass, hosting configuration, scheduled jobs. **Owner-confirmed** only: import of tours and photos works on 1.3.45-1.3.79; plugin 1.3.79 is live; XS is missing in the picker; typography values measured in section 4.

## 7. Known issues and uncertainties (not resolved in this handover)
Rule for every item below and for reviewers: Never dismiss a user-reported bug solely because the source code looks correct or the existing tests pass. Attempt to reproduce the actual user experience first. Several items here exist because the code and tests looked correct while the owner saw a failure.

- **Functional**: XS size missing from the Gutenberg picker on 1.3.79, cause unknown (workaround: Day label style, `tb-date`, `tb-t-xs`). Typing/paragraph problem on an old Elementor tour (cause unverified: Angie plugin or the tall Tour details box). `Reload track from Nolio` on stage 6 of the bikepacking tour failed in the field; cause **unknown**, later versions only add visible errors. Live pass look-up (Stelvio via Overpass, swisstopo pages) **Unverified**; Overpass servers failed intermittently.
- **Data integrity / sync**: one device that ran a debrief version older than v26 synced a stripped copy on 2026-12-14; **owner-confirmed 2026-12-14: all old devices have been updated; issue closed**. Merge is per record; two editors on one record can still lose a field. Two editor tabs (Gutenberg and Elementor) can overwrite each other (documented, no detection).
- **Security**: items in `SECURITY-LIMITATIONS.md`; new admin actions untested dynamically; the WordPress security suites are stale (1.3.45).
- **Backward compatibility**: clean page and report widget rewrite Elementor layouts of old tours on explicit action (restorable); tested on fixtures only. A one-time repair in 1.3.51 replaced content of some Elementor tours (see `runbook.md`); behaviour on every old tour is **Unverified**.
- **Design**: differences listed in section 4; unresolved values in `STYLE_GUIDE.md`; intro and caption values differ between old Elementor layouts and the plugin.
- **Technical debt**: heavy `!important` use and selectors tied to theme/Elementor classes in `tourbook.css`; the plugin has no build step beyond CSS minifying; tests for the plugin depend on stubs or a manual WordPress install; no automated style test.
- **Hosting**: PHP version, extensions, cron, caching, backups, certificates, DNS: **Unverified** (`docs/hosting.md`).
- **Browser**: only Chromium is tested; the owner uses Safari on iPhone and Mac.
- **Backup / recovery**: no automated WordPress backup or restore test is known (Planned); photos are not part of the app backup.
- **Documentation**: historical changelog entries were retagged from "Open PR" to "merged" without PR numbers; `docs/` was reconciled to 1.3.80 only in the sections that changed recently; older sections may lag. Accessibility: the lowest Lighthouse score on 9 Dec 2026 was 88 on the homepage (owner-reported, no fix made).
- **Interactions of recent and older features**: passes for rides vs saddle look-up for other sports; `sup` stages vs headline stats; clean page vs Elementor template; `tb-photos` galleries claiming tour photos vs manual galleries.

## 8. Deployment and recovery
| Procedure | Steps (source) | Confirmed / assumed |
|---|---|---|
| Build and install the plugin | `docs/runbook.md` "Release and install": bump versions, run tests, `python3 tools/minify-css.py ...`, zip folder `tourbook`, `php -l` every file of the unzipped zip, upload via Plugins → Add New → Upload → Replace current | Steps from the repo; installing is **manual by the owner** |
| Deploy static apps | merge to `main` (owner's explicit go); GitHub Pages serves the repo root with `.nojekyll` | Pages enabled (repo reports it); build state **Unverified** |
| Update service workers | bump `CACHE` in the app's `sw.js` (and `APP_VER` for debrief); each app deletes only its own cache prefix; network first | Implemented; checked by `schema.test.js` for debrief |
| Preserve records | never clear Safari website data; app changes only add fields; unreadable records are set aside; use Data → Back up before risky steps | Implemented |
| Rotate credentials | `docs/security.md` 7c and `DEPLOY-AND-ROTATION.md`: revoke old, deploy current app, verify no key in `app-data`, enter new keys; every six months (last 9 Dec 2026) | Manual |
| Backups and restore | `docs/runbook.md` "Back up and restore": app backup `.json`; cloud copy via GitHub history; WordPress database + uploads + plugin folder + `wp-config.php` | WordPress backup mechanism **Unverified**; restore test **Planned** |
| Roll back a failed release | Plugin: upload the previous zip (`tourbook-1.3.79.zip` etc. are kept in the project files), "Replace current". Apps: revert the merge on `main` (owner approval) and let Pages republish; do not go below debrief-v34 on any device that syncs (older versions strip fields) | Procedure from the code; never rehearsed |
| Production smoke test | Plugin: Tour book → Start here shows the version; open a published tour and the overview; Tour book → Check now; WordPress error log empty. Apps: open each app, Data tab shows the expected `App version`, sync chip healthy, one tour opens. the `photo-ack` REST route answers | Proposed list, not scripted |

Manual actions for the owner: approve merges, upload the plugin zip, test in the real editors, hand the package to the reviewer, rotate credentials, supply data the live site needs (computed styles, screenshots, error logs).

## 9. Index of the package
`source/` (repository tree at the reviewed commit, plugin zip), `tests/` (apps tests, `plugin/` PHP and Python checks), `artifacts/` (raw outputs of this run), `artifacts-first-audit/` (history), `docs/`, `patterns/` (8 JSON patterns), `CLAUDE.md`, `AGENTS.md`, `STYLE_GUIDE.md`, `CHANGELOG.md`, `DATA-TRANSFERS.md`, `ARCHITECTURE.md`, `SECURITY-AUDIT.md`, `SECURITY-LIMITATIONS.md`, `TEST-RESULTS.md`, `DEPLOY-AND-ROTATION.md`, `COMMIT.txt`, `HANDOVER.md` (this file), `CODEX-BRIEF-*.md`.
