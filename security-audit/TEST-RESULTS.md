# Test results

Environment: Linux sandbox, Node 22, Playwright Chromium (desktop and a 390x844 phone viewport), PHP + real WordPress 6.7.12 on MariaDB, ExifTool, phpcs with WordPress-Extra security sniffs. All data synthetic, dummy credentials only. No real credential, live site or real tour record was touched.
Raw outputs: `artifacts/`. Commands: `tests/README.md`.

| Suite | Command | Result | Label |
|---|---|---|---|
| Schema, merge, FIT | `node tests/schema.test.js` | 64 PASS, 0 FAIL | EXEC |
| Browser (debrief, sync, photos, offline, XSS from every entry, other apps smoke) | `node tests/browser.test.js` | 78 PASS | EXEC for the browser; GitHub is the in-memory `FakeGitHub` = MOCK |
| Browser extra (phone UI create/edit/delete/export/import/offline-persistence, sync 401/403/429/500 + recovery, quota full, hostile Nolio, 31 MB FIT, PNG/JPEG/corrupt photo + ExifTool) | `node tests/browser-extra.test.js` | 36 PASS | EXEC; Nolio and GitHub MOCK |
| WordPress handoff (draft import from mocked GitHub, no duplicates, drafts stay drafts, capabilities admin vs subscriber, escaping on 17 surfaces, private GPS absent from REST/sitemap/GPX of drafts, concurrent import lock, GitHub outage) | `php tourbook-wp/tests/wp-handoff-checks.php` | 33 PASS | EXEC on real WP; GitHub MOCK |
| Photo ack endpoint | `tourbook-wp/tests/photo-ack-checks.php` | all passed | EXEC |
| Existing plugin: security (49), privacy, webp | `security-checks.php`, `privacy-checks.php`, `webp-checks.php` | webp 0 failed; security **3 failed**; privacy **2 failed** | EXEC |
| Static | PHP lint, `node --check`, phpcs | lint clean; 3 phpcs hits explained in SECURITY-AUDIT.md #23-24 | EXEC |
| Secret scan (tree + 83 commits) | grep patterns | only dummy strings | EXEC |

## Known failures (5), all environmental, not hidden
- security-checks "Older tour migrated: private copy made, public file without times": hard-coded post id in the fixture.
- security-checks "M05 photo with GPS refused for a tour (no Imagick here)" and "M05 tour lists the unsafe photo": need Imagick, absent in the sandbox. Not exercised.
- privacy-checks "png fixture has GPS data": the generated PNG fixture has no eXIf chunk in this build.
- privacy-checks "date format default": locale date format differs in the sandbox.
I did not verify these on a server with Imagick.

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
