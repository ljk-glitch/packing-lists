# Security limitations and accepted risks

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

## Not tested
- WebKit/Safari (no binary in the sandbox) and any real iOS device.
- HEIC photos (no decoder). The app re-encodes through a canvas, so behaviour depends on the browser.
- Real GitHub (rate limits, conflicts) and real Nolio: simulated by in-memory fakes only.
- Elementor-rendered pages, Wordfence, real hosting, the live site, real credentials and real records (by instruction).
- A full multi-browser matrix; GPX import in Debrief (the feature does not exist).
