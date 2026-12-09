# Security documentation

Describes `main` (plugin 1.3.43) and marks **Open PR 32** differences. Status tags: see [README](README.md#status-legend). This file must never contain real tokens, keys, passwords or personal debrief data.

## 1. Assets and threat model

| Asset | Sensitivity | Where |
|---|---|---|
| Personal reflections, partners, group, decisions, notes, lessons | High (privacy of Loris and third parties) | Phone, `app-data` (private) |
| GPS tracks with start/end (home, parking) | High | Phone, `app-data`, WordPress `_tb_raw` |
| Photos incl. possible GPS | High until stripped | Phone (original), inbox |
| GitHub sync token (write), plugin token (read) | High | Phone `localStorage`; `wp-config.php`/DB option |
| Nolio PAT | Medium-high (training history; `real:read`) | Phone, server |
| WordPress admin accounts | High (full site, can read tokens in options) | WordPress |
| Published tours, maps, GPX | Public by design | WordPress |
| Source code | Public (repo `packing-lists`) | GitHub |

Realistic threats and current mitigation:

| Threat | Mitigation on `main` | Gap |
|---|---|---|
| Accidental publication of private debrief text | Allowlist importer; drafts only; name check before publish (default on) | The raw JSON is still read into server memory; names check is heuristic |
| Home/parking location revealed by track or photos | Summer tracks trimmed 200 m + radius around start/end, private places cut for all activities, ski tours untrimmed by choice; photos re-encoded on phone and location-stripped again on server, fail closed | Ski tours expose the full route including start (Loris's decision). Without Imagick the plain-PHP cleaner is used |
| `app-data` made public or token leaked | `/sync/` refuses a public repo at setup; fine-grained token limited to one repo | `main` never re-checks visibility; setup text suggests "No expiration" |
| Secrets in git history of the **public** repo | Tokens are only in `localStorage`/`wp-config.php` | Earlier Nolio key and possibly a sync token were reported in the **private** `app-data` history; rotate (see below) |
| Malicious or corrupted cloud file / import | Plugin: strict per-field cleaning, 20 MB cap, depth limit, regex-checked ids and track | App: no schema validation, trusts the cloud file on `main` (PR 32 fixes) |
| XSS in the apps | `esc()` for rendered values; no third-party scripts | Inline handlers, no CSP on `main` (PR 32 adds CSP) |
| WordPress compromise (plugin vuln, weak admin password) | Wordfence (per notes), capability checks (`manage_options`/`edit_post`), nonces on admin forms, output escaping, two external security reviews addressed (1.3.31, 1.3.34) | 2FA, updates, file permissions, shared hosting are Unverified |
| SSRF/redirect abuse via import settings | Fixed host `api.github.com`/`www.nolio.io`, `wp_safe_remote_get`, no redirects, repo regex | – |
| Public REST data leak | `/tourbook/v1/photo-ids` returns opaque ids only; drafts/password tours hidden from REST and sitemap | Reveals count and ids of imported photos (PR 32 replaces with `photo-ack`) |
| Loss of data | Cloud sync, exports | No tested restore, WordPress backups Unverified |
| Third-party tile/API availability or tracking | Maps load swisstopo/OpenTopoMap tiles directly in visitors' browsers (IP address visible to those services) | Mention in Datenschutz (Loris maintains it) |

Out of scope: nation-state attackers, physical device theft beyond normal iOS protections.

## 2. Public versus private data

- **Private forever**: partners, group, gut feeling, decisions, reasons, human factors, outcome, story, hindsight, lessons, signs, aspects, Nolio ids, full raw track.
- **Public after Loris publishes**: allowlisted fields ([data-formats.md](data-formats.md#4-importer-public-field-allowlist)), his written report, selected photos, privacy-cut GPX/map line, summits, season totals from Nolio (numbers only).
- The rule is enforced in code in `tourbook_debrief_public()`. Do not add a field without updating the allowlist, the tests and this documentation.
- The public GitHub Pages site contains only code. Anyone can read it; do not put real data or secrets in the repo or in test fixtures.

## 3. API credential storage

| Credential | Where stored | Notes |
|---|---|---|
| GitHub sync token (phone) | `localStorage["sync.cfg"]` per browser origin | Never synced; Safari password manager optional. Protected only by the device |
| GitHub token (plugin) | **Preferred**: `define('TOURBOOK_GITHUB_TOKEN','…')` in `wp-config.php`. **Fallback**: option `tourbook_auto` in the database (plain text) | When the constant exists the DB copy is never written. Deleted at plugin uninstall |
| Nolio token (plugin) | **Preferred**: `TOURBOOK_NOLIO_TOKEN` in `wp-config.php`; fallback option `tourbook_nolio` | Same |
| Nolio PAT (app) | `localStorage["avy.nolio.key"]`, **synced to `app-data` on `main`** | Open PR 32: device-only `nolio.key` and purged from cloud file |
| Dropbox tokens (Race Notes) | `localStorage["dbx.auth"]` | Device-only |
| WordPress admin passwords | WordPress DB (hashed) | Use unique long passwords + 2FA (Unverified) |

Tokens are sent only as `Authorization: Bearer` over HTTPS to `api.github.com`, `www.nolio.io`, Dropbox. The plugin sets `User-Agent: tourbook-wordpress-plugin`. Never put a token into a URL, log, screenshot, issue, PR or doc.

## 4. Required GitHub token permissions

Use **fine-grained personal access tokens**, repository access **only `ljk-glitch/app-data`**.

| Token | Used by | Permission | Why |
|---|---|---|---|
| **A: app token** | Phone (`/sync/`, photo upload) | Repository permissions: **Contents: Read and write** (Metadata: read is implicit) | Save JSON files, create branch `photo-inbox`, upload and delete photos |
| **B: plugin token** | WordPress | **Contents: Read-only** only | Read `debrief.json` and the `photo-inbox` tree and files |

Never give token B write access. Never use a classic token (full account scope). Never reuse A on the server. A leaked B exposes private debriefs and tracks; a leaked A additionally allows overwriting or deleting the data (git history lets you restore).

Open PR 32 sets the setup page to ask for a 90-day token, rejects classic tokens and shows the expiry; `main` still suggests "No expiration".

## 5. Required Nolio token permissions

- A personal access token with **`real:read`** only (realised trainings, FIT files). The tour book plugin needs `real:read` and says so in its error message. The debrief app only reads. No planned/write scope is needed or wanted.
- Create it in Nolio (Loris could not find the page in the Nolio app, so the first one was created through the Nolio connector). One was created for the debrief app on 2026-12-08 through the Nolio connector in a Claude session; it is "Tour debrief", slot 1.
- Use separate tokens for the phone app and for the server so they can be revoked independently (currently the server token's state is Unverified).
- Nolio data minimisation in the plugin: only totals are stored.

## 6. Read-only versus read/write summary

| Actor | GitHub | Nolio |
|---|---|---|
| Phone apps | read/write on `app-data` | read |
| WordPress plugin | **read-only** on `app-data` | read |
| Claude sessions in this project | repo access to `packing-lists`, `app-data` through the session's integration; do not store data in outputs | via the Nolio connector (can create/modify; use with explicit permission) |

## 7. Token expiration and rotation

- Fine-grained GitHub tokens can expire (max 1 year, or no expiry if the org allows). Choose 90 days and put the expiry in a calendar. On expiry: the phone shows "Token not accepted", the plugin shows "GitHub did not accept the token. It may have expired".
- Rotate immediately if a device is lost, a token appeared in a log/screenshot, or after the Nolio key was synced into Git history.
- **Pending rotations (per project notes, 2026-12-09):** the Nolio PAT used by the debrief app (it was stored in `app-data` history on `main`), and probably the sync token (replace with an expiring one). Both should be rotated when PR 32 is merged.
- Step-by-step: [runbook.md](runbook.md#rotate-tokens).
- GitHub history of `app-data` still contains old content; rotating the token is the fix, not rewriting history, unless the repo was ever public (the setup refuses that).

## 8. Application security controls in the plugin (Implemented)

Capabilities: `manage_options` for settings/import pages; `edit_post` per tour for meta (REST and UI); `manage_categories` for peak term meta. Output escaped (`esc_html`, `esc_attr`, `esc_url`, `wp_kses_post`). One sanitizer per field with numeric ranges and `checkdate`. GPX: no DTD, size and point caps, files rewritten, atomic writes, owner marker so library files are never deleted. Uploads: location cleaned or refused. Concurrency: import lock, inbox lock, ETag. No front-end work parses files or calls APIs. Password-protected tours excluded from sitemap, REST meta and public GPX. Names check before publish. `uninstall.php` removes tokens. Tests under `tourbook-wp/tests/`.

## 9. Shared hosting risks

(The original brief was cut off at "Shared…"; this section assumes it asked about shared hosting.) Status: whether the account is shared is Unverified.

- Other sites in the same Plesk subscription or server may be able to read files if permissions are loose or one site is compromised. Keep `wp-config.php` at `600/640`, one system user per site, no world-readable files, and don't store the GitHub/Nolio tokens in the DB if the constant can be used.
- A compromised neighbour site or outdated plugin can read database credentials from `wp-config.php` and therefore the token options. Prefer the `wp-config.php` constants **and** keep the token read-only so impact is limited to private data in `app-data`, not writes.
- Shared limits (PHP memory/time, outbound firewall, cron) break the importer silently; the import batches work for that reason. Check them ([hosting.md](hosting.md#manual-verification-checklist)).
- The friend who owns the hosting can read everything on the server. The privacy design does not hide private debrief text from the server operator **while the importer reads the file**; only the plugin's discard step does.
- Ask the host for: isolated PHP-FPM pool per site, ModSecurity/Wordfence status, automatic backups, malware scan, Plesk 2FA.

## 10. WordPress hardening checklist (Unverified)

2FA for all admins, unique admin names, limit login attempts (Wordfence), automatic minor updates, remove unused plugins/themes, `DISALLOW_FILE_EDIT`, no PHP execution in `uploads`, XML-RPC off if unused, REST user enumeration limited, file permissions 755/644, backups offsite, update Elementor/Elementor Pro and the Tour Book plugin only after a backup.

## 11. Dependencies and supply chain

Bundled and vendored (no CDN): Leaflet 1.9.4 (BSD-2), Space Grotesk fonts (SIL OFL). No npm/composer in the repo. Runtime third parties: GitHub (API, Pages), Nolio, swisstopo, OpenTopoMap/OSM, Overpass mirrors, Dropbox, Google (Search Console, Rich Results validation). Update Leaflet by replacing `vendor/leaflet` and re-testing maps. Cloud test sessions can't reach most of these, so live behaviour is only tested by Loris.

## 12. Incident response

1. **Suspected token leak**: revoke the token on GitHub/Nolio first, create a new one, update `wp-config.php` or the phone, run "Check now".
2. **Private data published by mistake**: set the tour to draft (or delete), purge cache, check search engines (Search Console removals), check `uploads` for public GPX/photos and delete them; notify affected people.
3. **Site compromise**: put the site in maintenance, restore from a known-good backup, rotate all tokens and WordPress passwords, check admin users and plugins, review hosting logs.
4. **`app-data` made public**: make private immediately, rotate tokens, assume content was read.
5. Record what happened in `CHANGELOG.md` (without sensitive detail).

## 13. Open PR 32 summary (security)

Schema validation for all inbound data, no inline scripts + CSP on `/debrief/` and `/sync/`, other apps limit where data can go, credentials device-only and keys with token/secret/password names never synced, untrusted cloud copy, record-level merge, repo visibility re-check, photo ack by fingerprint with no force-push, size limits, `DATA-TRANSFERS.md`, tests. Unmerged: none of this protects the live app until merged and deployed (and the plugin 1.3.44 updated at the same time).
