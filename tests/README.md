# Tests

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
