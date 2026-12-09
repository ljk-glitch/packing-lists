# Security limitations and accepted risks

Nothing here is claimed secure. Open items, most important first:

1. **Old Nolio key probably in Git history of `ljk-glitch/app-data`** (inferred from PR #25 code; I deliberately did not read real data). Rotate it. Also rotate the sync token if it was ever stored in the repo.
2. **Sync token lives in localStorage**, readable by any script on the origin `ljk-glitch.github.io`. All apps share it. Debrief and sync have a strict CSP, the other apps still allow inline scripts, so an XSS in one of them could read the token. Mitigation: narrow, expiring token; a separate origin (own domain) would be the real fix.
3. **CSP `connect-src https:` on debrief** is broad, because the Nolio file host is not known. Narrow it once the host is confirmed.
4. **Photo bytes remain in the `photo-inbox` branch history** after cleanup until the branch is deleted on GitHub.
5. **Photo ack**: someone holding the exact original photo bytes and an id can confirm the file reached the site.
6. **Other apps** (packing, gels, race notes, hub) were only reviewed and escaped where found; they have inline scripts and a partial CSP.
7. **WordPress EXIF stripping needs Imagick.** Without it, tour photos with GPS are refused (fail closed) but this path was not exercised with Imagick.
8. 31 `phpcs:ignore EscapeOutput` suppressions in the plugin are covered by dynamic tests (17 output surfaces) but were not each reviewed one by one.
9. Static pages cannot hold secrets; anyone with the device and unlock can use the apps and tokens.

## Not tested
- WebKit/Safari (binary unavailable in the sandbox) and any iOS device.
- HEIC photos (no decoder). The app re-encodes via canvas, so behaviour depends on Safari.
- Real GitHub (rate limits, conflicts, 422s) and real Nolio: simulated with a fake only.
- Elementor-rendered pages, real Wordfence, real hosting.
- The live website, real credentials, real tour records (by instruction).
- Full multi-browser matrix, GIF/trace per scenario, GPX import in debrief (feature does not exist).
