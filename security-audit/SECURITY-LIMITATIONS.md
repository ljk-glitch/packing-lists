# Security limitations and accepted risks

Historical baseline observations below. For the isolated 1.3.81 candidate see [current notes](../docs/stabilization.md). The supplied WordPress suites were rerun locally, including image handoff with and without Imagick. Production remains unverified.

Nothing here is claimed secure. This file is written to be safe in a public repository: it names classes of limitations, not account details. Owner-specific follow-up (credential history, rotation steps) is delivered privately.

## Accepted or open
1. **The sync token lives in browser storage**, readable by any script on the shared web origin. Debrief and the sync page have a strict CSP; the other apps still allow inline scripts and have a partial CSP. A separate origin per app would be the real fix.
2. **CSP `connect-src https:` on Debrief** is broad because the Nolio file host is not fixed. Narrow it once the host is confirmed.
3. **Photo bytes stay in the inbox branch history** after cleanup until the branch is deleted.
4. **Photo acknowledgement**: someone holding the exact original photo bytes and a photo id can confirm that it reached the site.
5. **Other apps** (packing, gels, race notes, hub) were reviewed and escaped where needed, not rebuilt.
6. **WordPress photo stripping**: JPEG, PNG and WebP are cleaned in plain PHP (executed in tests). Stripping of other formats (HEIC, AVIF, GIF) and all Imagick behaviour is **not tested**; without Imagick, photos whose position cannot be removed are refused.
7. 31 `phpcs:ignore EscapeOutput` suppressions in the plugin are covered by dynamic tests (17 output surfaces) but were not each reviewed one by one.
8. Static pages cannot hold secrets; anyone with an unlocked device can use the apps.

## Added for the second audit (2026-12-14, debrief-v36 / plugin 1.3.79)
9. **Pass and summit look-up sends track coordinates** (windows of the route, bbox) from the browser to swisstopo and to public Overpass servers. This is a deliberate privacy trade-off of the owner; the data leaves the device only when the look-up runs. Debrief CSP `connect-src https:` stays broad.
10. **Old app versions on a second device** can sync a stripped copy. Since `debrief-v34` the copy with more data wins on an equal timestamp; a device that never updates can still drop fields. One such device is not identified.
11. **Layout changes** need owner review. Insert the report widget manually in a legacy layout. The clean-layout backup is conditional and can be discarded after later edits. Keep verified external backups.
12. **New admin actions** (`clean-page.php`, `elementor.php`) check capability and nonce in the code (read by hand), but have no dynamic security test in `tests/`.
13. **Plugin 1.3.79 was never run in a real WordPress by the author's tests**: its checks are plain php with stubs (`clean-page-checks`, `cycling-checks`, `multiday-checks`, `photo-ack-checks`). The WordPress-based suites (security 51, privacy 27, webp 15, handoff 33 checks, run on 1.3.44-1.3.45 with WordPress 6.7.12) were **not re-run** because this sandbox has no WordPress, database or Imagick.
14. Photo and track privacy stripping in PHP is unchanged from the first audit; Imagick paths remain untested.

## Not tested
- WebKit/Safari (no binary in the sandbox) and any real iOS device.
- HEIC photos (no decoder). The app re-encodes through a canvas, so behaviour depends on the browser.
- Real GitHub (rate limits, conflicts) and real Nolio: simulated by in-memory fakes only.
- Elementor-rendered pages, Wordfence, real hosting, the live site, real credentials and real records (by instruction).
- A full multi-browser matrix; GPX import in Debrief (the feature does not exist).
- Live swisstopo, Overpass and Nolio answers (sources stubbed; sandbox network blocks them).
