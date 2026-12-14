# Test results

Audited commit: `5ccdbc8` (PR 60 branch on top of main `85f0f1d`; debrief-v36, plugin 1.3.80), run 2026-12-14 in a Linux sandbox (Node 22, Playwright Chromium, PHP 8.3.6, ExifTool). All data synthetic. Raw outputs: `artifacts/` in the audit package (`security-audit-package-1.3.80-5ccdbc8.zip`). Commands: `tests/README.md`.

| Suite | Command | Result | Label |
|---|---|---|---|
| Schema, merge, FIT | `node tests/schema.test.js` | 102 PASS, 0 FAIL | EXEC |
| Browser (XSS, CSP, credentials, sync, photos, offline, image metadata) | `node tests/browser.test.js` | 80 PASS, 0 FAIL | EXEC; GitHub and Nolio are fakes (MOCK) |
| Browser extra (phone UI, sync errors, quota, hostile Nolio, big FIT, photos) | `node tests/browser-extra.test.js` | 56 PASS, 0 FAIL | EXEC; MOCK sources |
| Plugin clean page, stage and report patterns | `php tourbook-wp/tests/clean-page-checks.php` | 44 PASS | plain php, stubs |
| Plugin cycling, passes, includes loaded, versions agree | `php tourbook-wp/tests/cycling-checks.php` | 40 PASS | plain php, stubs |
| Plugin multi-day | `php tourbook-wp/tests/multiday-checks.php` | 20 PASS | plain php, stubs |
| Photo acknowledgement | `php tourbook-wp/tests/photo-ack-checks.php` | 4 PASS | plain php |
| PHP lint | `php -l` on all 23 plugin PHP files; `node --check` on `debrief/*.js`, `sync.js` | clean | EXEC |
| **NOT RUN**: `security-checks.php`, `privacy-checks.php`, `webp-checks.php`, `wp-handoff-checks.php`, `seo-fixtures.php` | need WordPress at `/tmp/wp` with a database | not run | no WordPress in the sandbox; last result on 1.3.45: security 51, privacy 27, webp 15, handoff 33 PASS |
| **NOT RUN**: `seo-checks.py` | needs fixture HTML from `seo-fixtures.php` | 4 FAIL because the fixtures were missing; not a product result | |

The earlier results (first audit, commit `ecf9db1`, plugin 1.3.44, WordPress 6.7.12) are kept in the package under `artifacts-first-audit/`; they are history, not evidence for 1.3.79.

## Earlier failing checks (fixed)
Five plugin checks used to fail for fixture reasons. They were fixed in the tests, not by loosening the product:
- "Older tour migrated": the test used a hard-coded post id; it now builds its own older tour with a GPX that has times.
- "M05 photo with GPS refused (no Imagick)": the plugin now strips JPEG/PNG/WebP in plain PHP, so the correct result is "cleaned and accepted". The test checks that, and a separate test checks that a photo whose position cannot be removed is refused and deleted.
- "M05 tour lists the unsafe photo": uses an unstrippable fixture.
- "png fixture has GPS data": also accepts an eXIf chunk marker.
- "date format default": the test now clears the stored design option first (an earlier run had left a date format behind).
The ICC colour profile in canvas output is excluded from the ExifTool check because it holds no personal data.

## What the Imagick gap means
This server has no Imagick. Everything that passes here ran on the plain-PHP path. Behaviour with Imagick (all-format stripping, HEIC/AVIF/GIF, multi-frame images) is **NOT tested**.

## Scenario coverage
| Scenario | Label |
|---|---|
| XSS via backup, cloud copy, localStorage, Nolio, FIT | EXEC |
| Credential exclusion from backup, export, logs, errors, cloud | EXEC |
| Old synced key removed on load | EXEC |
| Public repo rejected on sync setup / before writes | MOCK |
| Concurrent edits, different tours, edit vs delete, interrupted sync, corrupt remote | MOCK |
| 401/403/429/500, recovery without loss | MOCK |
| Storage quota exhausted | EXEC (injected exception) |
| JPEG, PNG metadata removal (ExifTool) | EXEC |
| HEIC | NOT |
| Oversized/corrupt image, unrelated 422, concurrent upload + cleanup, retry duplicates | MOCK |
| WordPress acknowledgements | EXEC (real WP) + MOCK (app) |
| WP: GPX/XXE/size/range, nonces, capabilities, escaping, private access | EXEC (existing + handoff suites) |
| WP EXIF removal via Imagick | NOT |
| WebKit, mobile Safari | NOT (mobile viewport in Chromium only) |
| E2E Debrief → sync → WP draft → photo → publish | Partial: WP half EXEC with mocked GitHub; app half EXEC with fake GitHub; the two are not run in one process |
| Maps / elevation profile rendering | Partial: covered by existing plugin tests, no new screenshots |
| Live site, real credentials | NOT (by instruction) |

Screenshots: `screenshots/`. Traces and screenshots are only written for failing runs; the last runs had none.
