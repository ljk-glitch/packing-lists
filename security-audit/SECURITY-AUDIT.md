# Security audit report: Tour Debrief, sync and Tour Book plugin

Base commit (before hardening): `b3895eb`. Hardening commits: `d49885a`, `5766b84`, `ae41246`, `6d7b0ba` (branch `claude/project-thread-2v8cwl`, PR #32, **not merged**). The audited head is the `6d7b0ba` content; later commits only add this folder.

This report is written by the same party that made the fixes. It is not an independent audit, and passing tests do not show the apps are secure. See `SECURITY-LIMITATIONS.md`.

Evidence labels: **[EXEC]** passed through actual execution, **[SRC]** verified by source inspection only, **[MOCK]** executed against a mock/simulation, **[NOT]** not tested.
Line numbers refer to head `6d7b0ba`.

## Findings

| # | Sev | Finding | Root cause | Fix (files:lines) | Tests | Status |
|---|---|---|---|---|---|---|
| 1 | P0 | Stored XSS via tour ids / text | Ids and fields put into `innerHTML` and inline `onclick` | Inline handlers removed, delegated `data-act`/`data-arg` with validated ids (`debrief/app.js` ~959-964, `esc()` on every interpolation); schema whitelist (`debrief/schema.js:97 cleanTour`); id regex + prototype keys rejected (`schema.js:43`) | schema tests, browser tests: hostile ids/strings from backup, cloud, localStorage, Nolio; no `onclick`; `window.__x` never set [EXEC] | Resolved |
| 2 | P0 | Imported/synced/stored data trusted | No validation | `parseBackup` (`schema.js:136`), `cleanTours`, cloud copy validated in `sync.js:137 cleanRemote`, 25 MB cap, damaged file pauses sync and is never overwritten; unreadable local records set aside (`app.js:18 loadTours`) | schema 64 checks, browser 78+36 [EXEC] | Resolved |
| 3 | P0 | Prototype-pollution keys | Generic merge of untrusted objects | `hasDangerousKey` (`schema.js:48`); `isId` rejects `__proto__`, `constructor`, `prototype` (found by the new test: a Nolio workout with id `__proto__` was still offered; fixed in `ae41246`) | schema, browser-extra [EXEC] | Resolved |
| 4 | P0 | Nolio key synced to the cloud | Key stored as `avy.nolio.key` and tracked | Key is device-only `nolio.key`; `SECRET_RE` (`sync.js:24`) excludes any key/token/secret/password-named key; migration removes the synced copy (`app.js:626`) | browser: key absent from backup, cloud file, logs, errors [EXEC] | Resolved in code. **Old key is in git history of the private repo: rotate (see DEPLOY-AND-ROTATION.md)** |
| 5 | P0 | No CSP | n/a | CSP `<meta>` on debrief and sync (no inline script); other apps get a partial policy (connect-src, base-uri, etc.) | CSP present on each page [EXEC]; effectiveness against real attacks [NOT] | Partially resolved: other apps still need `'unsafe-inline'` |
| 6 | P0 | Other apps on same origin | Shared origin and localStorage | Reviewed gels, voice-notes, packing, apps, sync: id/phase escaping fixed, CSP added; `sync/sync-page.js` escapes output | browser smoke [EXEC]; review [SRC] | Partially resolved: same-origin sharing remains (accepted risk) |
| 7 | P1 | Repo might become public | No check | `sync.js:94 checkPrivate` before reads/writes, 10-min cache; photo upload also checks; failed check blocks upload | browser with fake GitHub switching visibility [MOCK] | Resolved (against mock) |
| 8 | P1 | Whole-file overwrite loses concurrent edits | Last writer wins | Record-level tour merge with tombstones (`schema.js:171 mergeTours`, `avy.tombs.v1`), recoverable history (`schema.js:303`), cloud write before local apply (`sync.js:222`) | two devices, edit vs delete, interrupted sync, corrupt remote [MOCK] | Resolved (against mock) |
| 9 | P1 | Dirty state lost on failed sync | Cleared too early | Restored in `finally`; error shown in app chip | 401/403/429/500 and recovery [MOCK] | Resolved |
| 10 | P1 | Photo upload 422 handling | Any 422 treated as "already exists" | Only a real exists-conflict is treated as duplicate (`photos.js:98 putPhoto`) | unrelated 422 [MOCK] | Resolved |
| 11 | P1 | Inbox cleanup could drop concurrent uploads; force reset | Parentless commit + force update | Normal commit deleting only acknowledged paths, pinned head, `force:false` (`photos.js:152 cleanup`) | concurrent upload during cleanup [MOCK] | Resolved |
| 12 | P1 | Deleting before WordPress confirmed | Public id list | `GET /photo-ack?ids=` returns a fingerprint (git blob SHA-1) only for asked ids; app deletes only id+SHA matches (`photo-inbox.php` route ~46, `photos.js:139 ackFetch`) | PHP 4 checks on real WP [EXEC]; app side [MOCK] | Resolved. Plugin 1.3.44 and app must be deployed together |
| 13 | P1 | Ack endpoint leaked metadata | Public list of ids | Replaced by per-id fingerprint; no list | PHP checks [EXEC] | Resolved. Residual: someone who has the original bytes and an id can confirm a photo exists |
| 14 | P1 | Photo bytes stay in Git history | Deleting a file does not remove history | Docs corrected (Data screen, DATA-TRANSFERS.md): deleting `photo-inbox` branch removes them | wording [SRC] | Accepted risk, documented |
| 15 | P2 | Size/number limits | None | 25 MB backup, 30 MB FIT, 40 MB / 120 MP photo, 20,000 points, 5,000 tours (`schema.js LIM`) | oversized FIT 31 MB refused; oversized photo [EXEC] | Resolved |
| 16 | P2 | FIT parser | Unchecked | Bounds, range checks, point cap (`schema.js:240 parseFit`) | 300 random inputs, truncated, wild coordinates [EXEC] | Resolved. Real-world FIT variety [NOT] |
| 17 | P2 | Summit lookup concurrency/caching/errors | Unbounded parallel requests | `pool` limit, cache, visible quota/API errors (`app.js:822 getJSON`, `831 pool`) | simulated errors [MOCK] | Resolved. Live geo.admin.ch/Overpass [NOT] |
| 18 | P2 | Metadata in canvas photos | Assumed | Canvas redraw; ExifTool run on JPEG and PNG outputs | ExifTool [EXEC] (ICC profile excluded: not personal data) | Resolved for JPEG, PNG. HEIC [NOT] (no decoder) |
| 19 | P2 | Misleading privacy wording | Docs | Data screen + `DATA-TRANSFERS.md` rewritten | [SRC] | Resolved |
| 20 | P2 | Storage quota failure invisible | Success toast overwrote the failure message | `save()` returns status; "Debrief saved" only on success (`app.js:34, ~270`, found by new test) | browser-extra quota test [EXEC] | Resolved |
| 21 | Med | WordPress: photos without Imagick | Type check relied on file extension | Content-based fallback, fails closed (`tourbook-wp/tourbook/includes/photos.php` ~207) | wp-handoff [EXEC]; Imagick EXIF stripping itself [NOT] | Resolved (fail-closed). Stripping needs Imagick on the server |
| 22 | Med | Earlier plugin findings M01-M09, L07, R2 (outside reviews) | See `tourbook-wp/tests/security-checks.php` | Fixed in plugin 1.3.31-1.3.34 | security-checks 49 checks, 3 environment failures (see TEST-RESULTS.md) | Resolved per tests; original report text not available to me, so mapping to ids is by test names only |
| 23 | Info | phpcs `seo.php:270` EscapeOutput error | `$attr` is the literal `name` or `property`; values go through `esc_attr` | none needed | [SRC] | Accepted: false positive |
| 24 | Info | phpcs NonceVerification warnings `elementor.php:420`, `privacy.php:242` | Read-only GET parameters in admin views, no state change | none | [SRC] | Accepted: false positive, not individually tested |
| 25 | Info | GPX import in debrief app | Does not exist (only GPX export) | n/a | n/a | Not applicable. WordPress GPX parsing is tested (security-checks, XXE/DTD, size, ranges) [EXEC] |

## Not independently verified

See `SECURITY-LIMITATIONS.md`: WebKit, HEIC, real GitHub and Nolio behaviour, Imagick, Elementor, the live site.
