# Reviewer brief: TourBook security and correctness review

Version: audit package `1.3.79-85f0f1d` (debrief-v36, plugin 1.3.79). Commit under review: `85f0f1deb53dcfc2e99026d5e6484523861848e2` on `main` of `ljk-glitch/packing-lists`.

## Rules for you (read-only)
- Do not merge, push, comment on or change any branch, especially not `main`. Work in a local checkout or the unzipped package.
- Do not use or ask for credentials. Everything needed is synthetic. If you find a credential, a token or personal data in the code, docs or history, report it, do not use it.
- The owner's private data repository (`app-data`) and the live website are out of your reach and out of scope.

## What this is
A personal mountain-documentation system for one owner. No build step, no framework.
1. **Static apps** (GitHub Pages, one origin): `debrief/` (Tour Debrief, the main app: `app.js`, `schema.js`, `photos.js`, `sw.js`), `sync.js` (shared cloud sync), plus small apps (`/`, `gels/`, `voice-notes/`, `apps/`, `sync/`).
2. **WordPress plugin** `tourbook-wp/tourbook/` (PHP 7.4+): imports debriefs from the private repo as drafts, renders public tour pages. Optional Elementor integration.
3. **Private data repo** `app-data` (not provided). Holds synced JSON and a photo inbox branch.

Start with `ARCHITECTURE.md`, `SECURITY-LIMITATIONS.md`, `docs/security.md`, `docs/data-formats.md` (the importer allowlist).

## Threat model
Assets: private debrief fields (partners, group, decisions, reasons, story, lessons), GPS start/end near home, photo EXIF/GPS, the sync token (write access to the private repo), the Nolio read key, the WordPress read-only GitHub token.
Attackers considered: (a) hostile content arriving in the apps (JSON backup, cloud copy, localStorage written by another app on the same origin, Nolio answers, FIT files, pass-lookup answers); (b) an anonymous visitor of the public website; (c) a low-privilege WordPress user; (d) a stolen or lost phone is only partly covered (see limitations).
Main questions: can private fields, exact GPS or credentials reach the public site, the repo, a backup, logs or a third party? Can hostile input execute script or corrupt data? Can the WordPress side be made to do more than read, validate and create drafts?

## In scope
- `debrief/*.js`, `debrief/index.html` (CSP), `sync.js`, `sw.js` files (cache handling).
- All of `tourbook-wp/tourbook/` (importer allowlist `tourbook_debrief_public()`, photo handling, GPX output, REST route `photo-ack`, admin-post actions, escaping, capability and nonce checks, Elementor layout edits in `clean-page.php` and `elementor.php`).
- Privacy rules in `CLAUDE.md` rule 3, `docs/privacy.md`.
- Correctness bugs that lose or corrupt user data (merge rules in `schema.js`, sync).

## Out of scope (intentional or accepted)
- The sync token living in browser storage on a shared origin (accepted, `SECURITY-LIMITATIONS.md` 1). Separate origins are a known fix, not planned.
- `connect-src https:` on the debrief CSP; sending track windows to swisstopo and Overpass (owner's choice).
- Ski tours shown untrimmed (owner's choice); other small apps (packing, gels, race notes) beyond what the limitations file says.
- Hosting, DNS, Plesk, WordPress core, Elementor and theme code, the live site, denial of service, social engineering.
- Strava is deliberately not used.

## How to run the tests
```sh
node tests/schema.test.js                  # no browser
node tests/browser.test.js                 # needs playwright + chromium + exiftool
node tests/browser-extra.test.js
php tourbook-wp/tests/clean-page-checks.php
php tourbook-wp/tests/cycling-checks.php
php tourbook-wp/tests/multiday-checks.php
php tourbook-wp/tests/photo-ack-checks.php
```
Results at the audited commit: schema 102 PASS, browser 80, browser-extra 56, plugin plain-php checks 21 / 40 / 20 / 4, all with 0 FAIL (`TEST-RESULTS.md`, raw output in `artifacts/`).
Not run here, because they need a real WordPress with a database (`/tmp/wp/wp-load.php`): `security-checks.php`, `privacy-checks.php`, `webp-checks.php`, `wp-handoff-checks.php`, `seo-fixtures.php`. If you can provide WordPress 6.2+ you may run them; say so in your report. Imagick, HEIC, WebKit/Safari and live services are untested.

## Known limitations
See `SECURITY-LIMITATIONS.md` (items 1-14 and "Not tested"). Do not report those again unless you can show they are worse than described.

## What to report
For every finding:
- **Severity**: Critical (private data or credential exposure, remote code execution), High, Medium, Low, Info.
- **Location**: file and line (`path:line`) at the audited commit.
- **Reproduction**: exact steps or a failing test/snippet using synthetic data.
- **Impact** and a **suggested fix** (one or two lines).
- Mark each as **Verified** (you reproduced it) or **Suspected**.
Also list what you reviewed and did not review. Keep the report as a single Markdown file; do not open issues or pull requests.
