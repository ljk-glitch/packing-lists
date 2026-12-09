# Test results

Environment: Linux sandbox, Node 22, Playwright Chromium (desktop and a 390x844 phone viewport), PHP + real WordPress 6.7.12 on MariaDB, ExifTool, phpcs with WordPress-Extra security sniffs. All data synthetic, dummy credentials only. No real credential, live site or real tour record was touched.
Raw outputs: `artifacts/`. Commands: `tests/README.md`.

| Suite | Command | Result | Label |
|---|---|---|---|
| Schema, merge, FIT | `node tests/schema.test.js` | 64 PASS, 0 FAIL | EXEC |
| Browser (debrief, sync, photos, offline, XSS from every entry, other apps smoke) | `node tests/browser.test.js` | 80 PASS | EXEC for the browser; GitHub is the in-memory `FakeGitHub` = MOCK |
| Browser extra (phone UI create/edit/delete/export/import/offline-persistence, sync 401/403/429/500 + recovery, quota full, hostile Nolio, 31 MB FIT, PNG/JPEG/corrupt photo + ExifTool) | `node tests/browser-extra.test.js` | 39 PASS | EXEC; Nolio and GitHub MOCK |
| WordPress handoff (draft import from mocked GitHub, no duplicates, drafts stay drafts, capabilities admin vs subscriber, escaping on 17 surfaces, private GPS absent from REST/sitemap/GPX of drafts, concurrent import lock, GitHub outage) | `php tourbook-wp/tests/wp-handoff-checks.php` | 33 PASS | EXEC on real WP; GitHub MOCK |
| Photo ack endpoint | `tourbook-wp/tests/photo-ack-checks.php` | all passed | EXEC |
| Existing plugin: security (49), privacy, webp | `security-checks.php`, `privacy-checks.php`, `webp-checks.php` | security 51 PASS, privacy 27 PASS, webp 15 PASS, 0 FAIL | EXEC |
| Static | PHP lint, `node --check`, phpcs | lint clean; 3 phpcs hits explained in SECURITY-AUDIT.md #23-24 | EXEC |
| Secret scan (tree + 83 commits) | grep patterns | only dummy strings | EXEC |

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
