# Tests

## Stabilization tests

Run `node tests/schema.test.js`, `node tests/browser.test.js`, `node tests/browser-extra.test.js` and `node tests/stabilization.test.js` from the source root. The last uses a local HTTP server, synthetic records, a two-segment route, a silent WAV and isolated Chromium profiles. Keep the fixture paths unchanged.

**Disposable local WordPress only.** Several PHP tests delete posts, files or options. Never point `/tmp/wp` at a real installation. The evidence archive contains setup and replay instructions, source hashes, fixture generators, mocks, the upgrade check and the two PHP configurations. Run `legacy-init-checks.php setup on` and `check on` in distinct PHP processes, then repeat with `off` on a fresh copy. Run `stabilization-checks.php` against a fresh database. `gallery.test.js` needs the loopback June traverse fixture, the gallery block, cleared synthetic images and an active local server. The evidence runner sets these up. Use `php -n -d memory_limit=512M` with all required extensions built in or a matching local configuration. Keep generated traces and local logins out of distribution.

Synthetic records and dummy credentials only. Nothing here touches real tours, the real `app-data` repo or real tokens
(GitHub is replaced by `fakegithub.js`, an in-memory copy of the few API calls the apps use).

```sh
node tests/schema.test.js                 # validation, merge rules, FIT parser (no browser)
node tests/browser.test.js                # Chromium via Playwright: XSS, CSP, credentials, two-device sync,
                                          # interrupted sync, repo visibility, photos, offline, image metadata
php tourbook-wp/tests/multiday-checks.php    # multi-day stages: no joining, sums, importer allowlist (plain php, no WordPress)
php tourbook-wp/tests/cycling-checks.php      # rides, passes, labels, day list, profile map points, every includes file is loaded, versions agree (plain php)
php tourbook-wp/tests/photo-ack-checks.php   # website side of the photo acknowledgement
```

The browser test needs `playwright` (Chromium) and `exiftool` (`apt install libimage-exiftool-perl`) for the image
metadata check.
