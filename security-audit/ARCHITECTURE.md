# Architecture and trust boundaries

```
iPhone Safari (one origin: ljk-glitch.github.io, GitHub Pages, static files)
 ├─ /debrief/  Tour Debrief (app.js, schema.js, photos.js, own service worker debrief-v19)
 ├─ /gels/ /voice-notes/ /  /apps/  /sync/   other apps, same origin, shared localStorage
 └─ /sync.js   shared sync; hooks per app (validate, merge, secrets)
      │ HTTPS, fine-grained token from the user
      ▼
GitHub private repo ljk-glitch/app-data  (debrief.json, packing.json, gel-lab.json, race-notes.json)
      branch photo-inbox: inbox/<debriefId>/<sort>-<id>.webp|jpg
      │ read-only token, WP-cron hourly + after import
      ▼
WordPress (loriskaufmann.ch) plugin Tour Book 1.3.44
      import → tours as DRAFT → photos added to draft → human publishes
      public: tour pages, GPX (published only), GET /photo-ack?ids=… (fingerprints for asked ids)
Nolio API (www.nolio.io/api/v2) ← browser, PAT of the user; FIT file host (unknown, https)
swisstopo (api3.geo.admin.ch), Overpass mirrors ← track bbox
```

## Trust boundaries
1. Anything arriving from outside the page is untrusted: JSON backup, cloud copy, Nolio answers, FIT files, localStorage (other apps on the same origin can write it).
2. Each is reduced to a whitelist (`schema.js`) before it reaches the app, or set aside as text.
3. The GitHub repo is private by assumption and is re-checked every 10 minutes and before sensitive writes.
4. WordPress never trusts the repo contents: it re-validates, trims, strips location data and keeps new tours as drafts.

## Credentials
| Credential | Where | Why | Scope |
|---|---|---|---|
| Sync token (`sync.cfg` in localStorage) | Device | Needed to read/write the private repo and photo branch from a static page | Fine-grained, one repo, Contents read/write, 90 days. Readable by any script on the origin (see limitations) |
| Nolio key (`nolio.key`) | Device only, never synced | Browser calls Nolio directly | Nolio `real:read` |
| WordPress read-only GitHub token | WP option or `TOURBOOK_GITHUB_TOKEN` constant | Daily import | Contents read only |
| Nolio key for website stats | WP option or constant | Season numbers | `real:read`, separate key |

No credential is in the repo (secret scan of tree and 83 commits: only dummy test strings).

## Data flows (full list: `DATA-TRANSFERS.md`)
Debrief → GitHub (debrief.json, photos) → WordPress (drafts, photos) → public (only what the editor publishes; private fields are never imported).
