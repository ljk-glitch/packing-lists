# Architecture and trust boundaries

```
Phone browser (one web origin, GitHub Pages, static files)
 ├─ /debrief/  Tour Debrief (app.js, schema.js, photos.js, own service worker, currently debrief-v36)
 ├─ /gels/ /voice-notes/ /  /apps/  /sync/   other apps, same origin, shared localStorage
 └─ /sync.js   shared sync; hooks per app (validate, merge, secrets)
      │ HTTPS, fine-grained token from the user
      ▼
Private GitHub data repository  (debrief.json, packing.json, gel-lab.json, race-notes.json)
      branch photo-inbox: inbox/<debriefId>/<sort>-<id>.webp|jpg
      │ read-only token, WP-cron hourly + after import
      ▼
WordPress (the tour book website), plugin Tour Book 1.3.80 (1.3.80 is installed on the live site, owner-confirmed 2026-12-14; 1.3.81 is merged but not installed)
      import → tours as DRAFT → photos added to draft → human publishes
      public: tour pages, GPX (published only), GET /photo-ack?ids=… (fingerprints for asked ids)
Nolio API (www.nolio.io/api/v2) ← browser, PAT of the user; FIT file host (unknown, https)
swisstopo (api3.geo.admin.ch), Overpass mirrors (overpass-api.de, maps.mail.ru) ← browser, track windows around high points (summit and pass look-up); no key
```

## Trust boundaries
1. Anything arriving from outside the page is untrusted: JSON backup, cloud copy, Nolio answers, FIT files, localStorage (other apps on the same origin can write it).
2. Each is reduced to a whitelist (`schema.js`) before it reaches the app, or set aside as text.
3. The GitHub repo is private by assumption and is re-checked every 10 minutes and before sensitive writes.
4. WordPress never trusts the repo contents: it re-validates, trims, strips location data and keeps new tours as drafts.

## Added since the first audit (up to debrief-v36 / plugin 1.3.79)
- Debrief: multi-day `stages[]`, ride type, pass look-up (swisstopo + OpenStreetMap, `passesNote` is debrief-only), `regions[]`, Nolio competitions, app version line (`APP_VER` = cache name), merge tie-break (equal `updated`: the copy with more data wins).
- Plugin: stage and ride import, passes for every activity, Tour report widget (renders post content with `do_blocks`, shortcodes and image tags filtered), clean tour page (`includes/clean-page.php`, `templates/tour-clean.php`, admin-post toggle with capability and nonce checks), editor script `assets/tourbook-blocks.js`, shared typography tokens, Elementor layout edits by the plugin on explicit admin action (`elementor.php`, `clean-page.php`; original saved and restorable).
- No new public endpoint: the only REST route is still the photo acknowledgement (`photo-inbox.php`). New admin-post actions: `tourbook_clean_toggle`, `tourbook_el_apply`, `tourbook_el_export` (each capability and nonce checked in code; not dynamically tested, see SECURITY-LIMITATIONS).

- Plugin 1.3.80: block patterns for reports registered with `register_block_pattern` (static markup, no user input), extra CSS for the plugin's own template. No new endpoint, no new option.

## Credentials
| Credential | Where | Why | Scope |
|---|---|---|---|
| Sync token (`sync.cfg` in localStorage) | Device | Needed to read/write the private repo and photo branch from a static page | Fine-grained, one repo, Contents read/write, 90 days. Readable by any script on the origin (see limitations) |
| Nolio key (`nolio.key`) | Device only, never synced | Browser calls Nolio directly | Nolio `real:read` |
| WordPress read-only GitHub token | WP option or `TOURBOOK_GITHUB_TOKEN` constant | Daily import | Contents read only |
| Nolio key for website stats | WP option or constant | Season numbers | `real:read`, separate key |

No credential is in this repository (secret scan of the tree and its history: only dummy test strings).

## Data flows (full list: `DATA-TRANSFERS.md`)
Debrief → GitHub (debrief.json, photos) → WordPress (drafts, photos) → public (only what the editor publishes; private fields are never imported).
