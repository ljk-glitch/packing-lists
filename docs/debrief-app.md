# Tour Debrief application

Live: `https://ljk-glitch.github.io/packing-lists/debrief/` (GitHub Pages). Private, single-user, English UI, dark/light. Status tags: see [README](README.md#status-legend). Describes `main`; **Open PR 32** changes are listed in the last section.

## Architecture and files

| File | Role |
|---|---|
| `debrief/index.html` | The whole app (HTML, CSS, JS in one file, about 86 KB; no framework, no build, no external libraries). |
| `debrief/photos.js` | Photo capture, re-encoding, IndexedDB store, upload to the inbox. |
| `debrief/regions.json` | Polygons of SLF/EAWS warning micro-regions used to name the region from a GPS point. |
| `debrief/sw.js` | Service worker, cache `debrief-v17`. Network first with `cache:"no-cache"`, cached copy offline. Caches `./`, `index.html`, `regions.json`, `photos.js`, `../sync.js`. Deletes only `debrief-*` caches (other apps keep theirs). |
| `/sync.js`, `/sync/index.html` | Shared cloud sync and its settings page. |

Views: Tours (list, search, backup nudge, Nolio banner), Form (new/edit debrief), Detail, Patterns (statistics and avalanche analysis), Data (export/import/wipe, Nolio, sync).

Rule when changing the service worker: bump the `debrief-vN` cache name; never delete caches of other apps (the root `sw.js` only deletes `packing-*`).

## Local-first and offline

All data is in the browser. The app works offline after the first load (service worker); network features (Nolio, summit lookup, sync, photo upload) fail softly with a toast. `navigator.storage.persist()` is requested so Safari is less likely to evict data. Safari can still clear site data after long non-use: the app nags for a backup when there are ≥ 3 tours, new changes since the last export and the last export is older than 21 days.

## Storage keys and data model

See [data-formats.md](data-formats.md#7-browser-storage-keys-all-apps) for the full key table and the tour record fields. Writes go through `ls.set()` (`localStorage`, JSON). A failed write (quota) shows "Could not save on this device" and nothing else (**no quota check or fallback**).

## Tour documentation workflow

1. App open (online, Nolio key set) → banner lists new candidate workouts from the last 30 days.
2. Tap one → draft filled from Nolio (date, distance, gain, duration, start city, high point, region, GPS track, summits).
3. Loris fills the structured debrief: conditions, SLF level, problems, aspects, decisions, human factors, outcome, notes. The unsaved draft is kept in `avy.draft.v1`.
4. Save → record in `avy.tours.v1` → cloud sync (if configured) → plugin import (draft on the website).
5. Photos can be added on the tour detail screen (Photos card).

Rules (from Loris): "turned back" never means "no summit" (summits are always detected); runs/hikes (`kind:"run"`) hide the avalanche sections and are excluded from the avalanche analysis; treadmill workouts are never offered.

## Nolio integration

- Direct from the browser to `https://www.nolio.io/api/v2/` with `Authorization: Bearer <PAT>` (CORS works, no proxy). Never Strava (API terms).
- Calls: `real/trainings/` (last 30 days, fields id, name, sport, date, duration, distance, elevation_gain, start_city) and the workout's `file_url` (FIT).
- Offered workouts: ski mountaineering (`spt_FtGBUhCPwm4igvW`); XC ski ≥ 600 m gain (the Coros watch has no skimo mode, tours arrive as XC); run/trail/hike with ≥ 1000 m gain, or ≥ 25 km, or high point > 2000 m (high point from the FIT file for ≥ 300 m gain runs, cached in `nolio.hi`).
- Skipped workouts remembered in `avy.nolio.v1` (max 300). Auto-check at most every 10 minutes.
- Key: `localStorage["avy.nolio.key"]`. A PAT with `real:read` was created for the app on 2026-12-08 via the Nolio connector; it should be rotated (see [security.md](security.md#token-expiration-and-rotation)).

## FIT and GPX processing

- `parseFit()`: minimal in-browser FIT reader returning points (lat, lon, altitude, time) from "record" messages. `main` has no explicit size cap or fuzz hardening (**Open PR 32**: FIT ≤ 30 MB, bounds-checked parser).
- Simplified (`simplify`) and stored compactly as `trk = {v:1, t0, p}` where `p` is a polyline-style delta encoding of lat/lon (1e-5), altitude (m) and seconds. `trackStats` gives the high point (5-point smoothed).
- GPX download from the detail page (`gpxFor`, GPX 1.1). Start/end are **not** trimmed in the app; trimming happens in the plugin for public output.
- Region from `regions.json` (point-in-polygon) with legacy region renames (`REGION_RENAMED`).

## Summit detection

`findSummits(trk)`: peak candidates within the track bounding box → distance of each peak to the track (segment-wise). **Reached** if ≤ 80 m (`SUMMIT_M`); `peakNear` = highest unreached peak within 400 m (`NEAR_M`), only when higher than any reached peak. Sources: swisstopo `api3.geo.admin.ch` (identify on swissnames3d "Gipfel", feature detail, height service in LV95) for Swiss tracks; otherwise four Overpass mirrors (`overpass-api.de`, `overpass.kumi.systems`, `maps.mail.ru`, `overpass.private.coffee`) with 15 s timeouts. Result stored as `peaks:[{n,e,lat,lon}]`, `peaksChecked:1`. Runs automatically for any tour with a track and no `peaksChecked`. A cloud session cannot reach these services; they were only tested from Loris's devices.

SummitBag has no API, so it is not used.

## Personal reflections and private fields

Everything in the form is private by default: partners, group, gut feeling, decisions, reasons, human factors, outcome, notes (`story`), hindsight, lessons. They sync to the **private** repo only and are dropped by the importer ([data-formats.md](data-formats.md#4-importer-public-field-allowlist)). The public report is written in WordPress, separately.

## GitHub synchronisation, multi-device and conflicts

Shared `sync.js` (details in [other-apps.md](other-apps.md#shared-cloud-sync-syncjs)). For debrief on `main`:
- Tracked keys: prefix `avy.`, except `avy.draft.v1`.
- **Conflict resolution is per localStorage key, last write wins.** The whole `avy.tours.v1` array is one key, so if two devices edit different tours while offline, the device that syncs later overwrites the other's whole list for that key, unless the remote copy is newer than the local change (then remote wins and local edits to that key are lost). This is a real limitation on `main`. **Open PR 32** replaces it with per-record merge and tombstones (`avy.tombs.v1`) and a "Recently removed" list.
- First sync on a device: the repo wins for keys that exist there; local-only keys are added.
- After pulling remote changes the page reloads (guard: no more than 2 reloads in 30 s).
- 409/422 conflicts on write retry up to 3 times.

## Photo processing, upload and acknowledgement

`photos.js`: each added photo is drawn onto a canvas (all metadata including GPS, camera and time disappear), scaled to 3000 px long edge, saved as WebP quality .88, or JPEG .9 where Safari cannot encode WebP (the server converts to WebP later). A 320 px thumbnail is kept. Stored in IndexedDB `avy-photos`. Upload uses the `sync.cfg` token: `PUT inbox/<debriefId>/<sort>-<12 hex>.<ext>` on branch `photo-inbox` of the sync repo. The branch is created on demand. After upload the app asks the website `GET <site>/wp-json/tourbook/v1/photo-ids`; when **every** photo in the inbox is listed as imported, it empties the inbox with a parentless commit forced over the branch. The plugin imports photos only for tours that already exist on the site (drafts get them in `_tb_photos`; published tours get them in the media library only).

## Backup and restore

- **Backup**: Data → Back up (share sheet or download `tour-debrief-YYYY-MM-DD.json`) or Copy JSON. Updates `meta.lastExport`. Contains private data: store it privately.
- **Restore**: Data → Import (file). Merge by `id`, newer `updated` wins. Invalid JSON is rejected with a toast; records without an object shape are skipped. **No schema validation on `main`** (Open PR 32 adds it).
- **Wipe**: Data → delete all (confirm dialog), local only; cloud copy remains and would sync back.
- Second copy: the cloud-sync file in `app-data` (Git history gives older versions).
- Photos are not part of the JSON backup (IndexedDB, device-only).

## Storage limits and error handling

- `localStorage` limit (~5 MB in Safari) is shared by all `avy.*` keys; tracks inflate it. No quota warning other than the failed-save toast.
- Network errors: toast "Could not reach Nolio", "Nolio key not accepted" (401), "Could not reach the peak databases". Sync errors show on the status chip ("Sync problem") and in `/sync/`.
- The service worker serves a cached shell offline.

## Security and privacy protections (main)

Escaping with `esc()` for rendered values; no external scripts; credentials only in `localStorage`; repo is public so no user data is in it; sync repo private; photos re-encoded on the phone. Weaknesses on `main` (fixed in Open PR 32): inline event handlers (no CSP possible), Nolio key synced to the cloud file, no schema validation of imported/synced data, no repo-privacy re-check, tour-array conflicts.

## Open PR 32 (not live)

`debrief/app.js` (script moved out of HTML) and `debrief/schema.js` (single validator for storage/import/sync/Nolio data), CSP on `/debrief/` and `/sync/`, device-only `nolio.key`, per-record merge, photo ack by fingerprint, size limits (backup 25 MB, FIT 30 MB, photo 40 MB / 120 MP), cached/limited summit lookups, `DATA-TRANSFERS.md`, tests in `tests/`. After merging: rotate the Nolio key and the sync token, update the plugin to 1.3.44.
