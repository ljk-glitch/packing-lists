# Reviewer brief: full audit of TourBook (security, privacy, correctness, style, quality)

Package version: see `COMMIT.txt` (`1.3.80-<commit>`; debrief-v36, plugin 1.3.80). Repository: `ljk-glitch/packing-lists`. Code under review: the commit named in `COMMIT.txt`, which is PR 60 on top of `main` (PR 57). The source is in `source/` of the package; you do not need repository access.

## Rules for you (read-only)
- Do not merge, push, comment on, or change any branch or pull request, especially not `main`. Work on the unzipped package or a local copy.
- Do not use or ask for credentials. Everything needed is synthetic. If you find a credential or personal data in code, docs or history, report it, do not use it.
- The owner's private data repository (`app-data`) and the live website are out of reach. Do not try to access them.

## What this is
A personal mountain-documentation system for one owner. No build step, no framework.
1. **Static apps** (GitHub Pages, one origin): `debrief/` (Tour Debrief, the main app), `sync.js`, plus small apps (`/`, `gels/`, `voice-notes/`, `apps/`, `sync/`).
2. **WordPress plugin** `tourbook-wp/tourbook/` (PHP 7.4+): imports debriefs as drafts, renders public tour pages; optional Elementor integration; Gutenberg is the main writing editor, Elementor stays for advanced layout.
3. **Private data repo** `app-data` (not provided).

Read first: `CLAUDE.md` (rules), `ARCHITECTURE.md`, `SECURITY-LIMITATIONS.md`, `docs/README.md`, `docs/security.md`, `docs/data-formats.md`, `STYLE_GUIDE.md`.

## Scope: audit all of the following
1. **Security**: XSS and injection in the apps and the plugin, CSP, credential handling, sync, photo and GPX handling, REST route `photo-ack`, admin-post actions (capability and nonce), escaping, Elementor layout edits (`clean-page.php`, `elementor.php`).
2. **Privacy**: private debrief fields (partners, group, decisions, reasons, story, lessons) must never reach the public site; the importer allowlist `tourbook_debrief_public()`; GPS trimming rules; photo metadata; data sent to third parties (swisstopo, Overpass, Nolio).
3. **Correctness and data safety**: merge and sync rules in `schema.js`, import and re-import (`tourbook_seen`), multi-day stages, passes and summit detection, FIT parsing, anything that can lose or corrupt user data.
4. **Style and design consistency** against `STYLE_GUIDE.md`: typography, spacing, colours, widths (640 / 850), patterns, captions, day label. Compare the CSS (`assets/tourbook.css`, `tourbook-editor.css`, `tourbook-tokens.css`) and the pattern markup (`includes/clean-page.php`, JSON in `patterns/`) with the guide, across Gutenberg editor, Elementor widget and published page, desktop and phone. Report every inconsistency, dead or conflicting rule, and every guide value that the CSS contradicts.
5. **Accessibility**: heading structure, alt text, contrast (for example `#6B6B6B` on white), keyboard use and focus in the lightbox and filters, touch targets, reduced motion.
6. **SEO and structured data**: titles, descriptions, canonicals, schema.org output, sitemap, headings (`includes/seo.php`, `docs/seo.md`).
7. **Performance**: assets, fonts, images, front-end scripts, map and profile rendering.
8. **Backward compatibility**: existing Elementor-based tours must keep working (the plugin must not change them unexpectedly; the clean page and report widget are opt-in or additive).
9. **Documentation accuracy**: check `CLAUDE.md`, `docs/`, runbook, `CHANGELOG.md`, `STYLE_GUIDE.md` and `security-audit/` against the code. Report every claim the code contradicts and every missing documentation of behaviour.
10. **Tests**: what they prove, what they miss, flaky or misleading checks, gaps.
11. **Maintainability**: duplicated rules, fragile selectors (`!important` chains), dead code, risky couplings, the plugin load order.
12. **Deployment, rotation and hosting assumptions**: `docs/runbook.md`, `docs/security.md`, `docs/hosting.md` (mostly unverified by design), rotation order, the zip build steps.

## Out of scope (intentional or accepted)
- The sync token in browser storage on a shared origin (`SECURITY-LIMITATIONS.md` 1); broad CSP `connect-src https:`; sending track windows to swisstopo and Overpass; ski tours shown untrimmed (owner's choices). Do not report these again unless worse than described.
- WordPress core, Elementor and theme code, hosting, DNS, denial of service, social engineering. Strava is deliberately not used.
- Styling decisions are the owner's: report inconsistencies and options, do not present a new design as a defect.

## What can be checked statically and what needs a live WordPress
| Area | Static (code, tests, docs) | Needs a live WordPress / browser |
|---|---|---|
| Security, privacy, escaping, capability checks | yes, by reading and by the tests | exploit attempts against real WordPress, Wordfence, Imagick paths |
| Importer allowlist, merge rules | yes (tests) | real GitHub, real Nolio |
| Style vs `STYLE_GUIDE.md` | CSS and pattern markup | actual rendering in the Gutenberg editor, Elementor and the published page, themes |
| Accessibility, SEO, performance | markup and CSS | contrast and Lighthouse on the real page |
| Backward compatibility | layout-edit code and fixtures | real old Elementor tours |
If you cannot verify something, say so: do not present a guess as a finding.

## How to run the tests
```sh
node tests/schema.test.js
node tests/browser.test.js            # needs playwright + chromium + exiftool
node tests/browser-extra.test.js
php tourbook-wp/tests/clean-page-checks.php
php tourbook-wp/tests/cycling-checks.php
php tourbook-wp/tests/multiday-checks.php
php tourbook-wp/tests/photo-ack-checks.php
```
Results at the reviewed commit (raw output in `artifacts/`): schema 102, browser 80, browser-extra 56, plugin plain-php checks 44 / 40 / 20 / 4, all 0 FAIL; `php -l` clean on all 23 plugin files. Not run (need a real WordPress with a database at `/tmp/wp/wp-load.php`): `security-checks.php`, `privacy-checks.php`, `webp-checks.php`, `wp-handoff-checks.php`, `seo-fixtures.php`, `seo-checks.py`. If you can provide WordPress 6.2+, run them and say so.

## Known limitations
`SECURITY-LIMITATIONS.md` (items 1-14 and "Not tested"), and `STYLE_GUIDE.md` sections "Unresolved values" and "Report elements and patterns".

## What to report
Rank every finding and mark it **Verified** (you reproduced or proved it from the code) or **Inferred** (reasoned, not proven).
- **Severity**: Critical (private data or credential exposure, code execution), High, Medium, Low, Info.
- **Category**: one of the 12 scope items.
- **Location**: `path:line` at the reviewed commit.
- **Evidence or reproduction**: exact steps, snippet or failing test with synthetic data; for a style finding the rule and the guide value it contradicts.
- **Impact** and a one or two line **suggested fix**.
Also list what you reviewed and what you did not. Deliver one Markdown file, ranked, with a summary table at the top. Do not open issues or pull requests.
