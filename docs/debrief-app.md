# Tour Debrief application

Read [current storage and stage rules](stabilization.md) before a recovery or import. Only queue photos cleared for public viewing. For an untrimmed original use the Debrief track path.

Live: `https://ljk-glitch.github.io/packing-lists/debrief/` (GitHub Pages). Private, single-user, English UI, dark/light. Status tags: see [README](README.md#status-legend). Describes the released state after the security hardening (PR 32). Audit evidence and test results: [../security-audit/](../security-audit/).

## Architecture and files

| File | Role |
|---|---|
| `debrief/index.html` | HTML and CSS plus a Content Security Policy `<meta>` (no inline scripts). |
| `debrief/app.js` | The application logic (no framework, no build, no external libraries); events via `data-act` delegation. |
| `debrief/schema.js` | Single validator for everything entering the app (storage, backup, cloud copy, Nolio, FIT): safe ids, enum fields, numeric ranges, limits, merge rules, FIT parser. |
| `debrief/photos.js` | Photo capture, re-encoding, IndexedDB store, upload to the inbox. |
| `debrief/regions.json` | Polygons of SLF/EAWS warning micro-regions used to name the region from a GPS point. |
| `debrief/sw.js` | Service worker, cache `debrief-v38`; the same name is `APP_VER` in `app.js`, shown in the Data tab. Network first with `cache:"no-cache"`, cached copy offline. Caches the page, `app.js`, `schema.js`, `regions.json`, `photos.js` and `../sync.js`. Deletes only `debrief-*` caches (other apps keep theirs). |
| `/sync.js`, `/sync/index.html` | Shared cloud sync and its settings page. |

Views: Tours (list, search, backup nudge, Nolio banner), Form (new/edit debrief), Detail, Patterns (statistics and avalanche analysis), Data (export/import/wipe, Nolio, sync).

Rule when changing the service worker: bump the `debrief-vN` cache name; never delete caches of other apps (the root `sw.js` only deletes `packing-*`).

## Local-first and offline

All data is in the browser. The app works offline after the first load (service worker); network features (Nolio, summit lookup, sync, photo upload) fail softly with a toast. `navigator.storage.persist()` is requested so Safari is less likely to evict data. Safari can still clear site data after long non-use: the app nags for a backup when there are ≥ 3 tours, new changes since the last export and the last export is older than 21 days.

## Storage keys and data model

See [data-formats.md](data-formats.md#7-browser-storage-keys-all-apps) for the full key table and the tour record fields. Writes go through `ls.set()` (`localStorage`, JSON). A failed write (quota) shows "Could not save on this device" and nothing else (**no quota check or fallback**).

## Tour documentation workflow

1. App open (online, Nolio key set) → banner lists new candidate workouts from the last 30 days.
2. Tap one (or open **Fill from Nolio** in the form to browse older activities) → draft filled from Nolio (date, distance, gain, duration, start city, high point, region, GPS track, summits).
3. Loris fills the structured debrief: conditions, SLF level, problems, aspects, decisions, human factors, outcome, notes. The unsaved draft is kept in `avy.draft.v1`.
4. Save → record in `avy.tours.v1` → cloud sync (if configured) → plugin import (draft on the website).
5. Photos can be added on the tour detail screen (Photos card).

Rules (from Loris): "turned back" never means "no summit" (summits are always detected); runs/hikes (`kind:"run"`) hide the avalanche sections and are excluded from the avalanche analysis; treadmill workouts are never offered.

## Nolio integration

- Direct from the browser to `https://www.nolio.io/api/v2/` with `Authorization: Bearer <PAT>` (CORS works, no proxy). Never Strava (API terms).
- Calls: `real/trainings/` (last 30 days, fields id, name, sport, date, duration, distance, elevation_gain, start_city) and the workout's `file_url` (FIT).
- Offered workouts: ski mountaineering (`spt_FtGBUhCPwm4igvW`); XC ski ≥ 600 m gain (the Coros watch has no skimo mode, tours arrive as XC); run/trail/hike with ≥ 1000 m gain, or ≥ 25 km, or high point > 2000 m (high point from the FIT file for ≥ 300 m gain runs, cached in `nolio.hi`).
- **Historical browser** (Implemented, merged): the form's *Fill from Nolio* panel lists any period: last 60 days (default), summer/winter seasons, months, or a custom range. It pages with the API's `starting_after` cursor, 100 per request, one more request per *Load more* tap (hourly 500 / daily 1500 limits stay far away). Filters run on the device: type (ski, run, hike, other), name search, and *Hide already documented* (matches the stored `nolio` workout id). Every activity with distance or gain can be picked, regardless of the automatic thresholds. The list never fetches FIT files or summits; that happens only for the tapped activity via `nolioPatch()`, which keeps the original date. It only fills the draft; nothing is created or published automatically. The 30-day automatic banner is unchanged.
- **Races** (Implemented, merged, `debrief-v25`): races are Nolio *competitions* (`real/competitions/`, own ids `cmp_...`), not workouts. The historical browser reads them alongside the workouts (one extra request per period; a failure only hides them), shows them as "Race" with a *Race* filter, and `nolioPatch` loads a `cmp_` id from `real/competitions/<id>/`. Planned-only races (no completed result) are not listed. Not in the 30-day automatic suggestions.
- **Rides, passes, regions, time in use** (Implemented, merged, `debrief-v26`; browser-tested with synthetic data only, the Nolio and pass look-ups not tested live): (1) *Type* has *Ride*; the historical Nolio browser lists Road (`spt_B41yRYTUXKNmWr8`), MTB (`spt_jOetU543JVoHN6Q`) and Gravel (`spt_huuRRDBcLJEfV4W`) under the type *Ride*, Home Trainer and Elliptical never; rides never appear in the 30-day banner. (2) Rides get *Passes* instead of *Summits*: `findSummits(trk,true)` looks up swisstopo `Pass` names for Swiss tracks (long tracks in 20 km pieces, swisstopo answers at most 2000 names per question) and OpenStreetMap `mountain_pass` nodes elsewhere or when swisstopo fails; a pass counts as crossed when the track comes within 120 m. Limits: only named passes, a pass off the mapped point by more than 120 m is missed, and passes can also be added or removed by hand. (3) Several regions per tour: chips plus one picker (SLF regions, then a plain list of European countries); `region` is the joined string, `regions[]` the list; statistics count a multi-region tour once in each region; auto-detection stays Swiss-only. (4) Time in use, for every activity: Nolio's duration is the default (moving time), the elapsed time comes from the first and last timestamp of the FIT track (`el`, or computed from a saved track). A button next to *Duration* (single tour) or per stage switches between them, and a stage's time can be typed (h:mm); `dur` always holds the time in use, the imported value stays in `mv` so it can be switched back. (5) Supplementary stages have an editable public label (≤ 30 chars, used on the website). Average speed in the app = distance / time in use.
- **Pass look-up note** (merged, `debrief-v27`): each look-up stores `passesNote` (one line, 200 characters, debrief-only, not in the importer allowlist) with the sources' answers, nearest candidate and distance, so a ride without passes can be diagnosed without guessing. Shown under *Passes* and as *Pass look-up* in the tour view.
- **Passes on multi-day rides** (merged, `debrief-v28`): *Detect from track* / *Find passes on these tracks* looks up every ride stage that has a track (`stages[].passes`), the tour's `passes` is the union. Stages without a stored track are skipped.
- **Pass look-up robustness and stage track reload** (merged, `debrief-v29`): look-up in ~20 km parts (swisstopo, then OpenStreetMap per part where needed), one retry per call, failure only if nothing answered; `passesNote` (400 characters) shows counts and any page-cap hit. A stage saved without a track shows *Reload track from Nolio* in the edit form.
- **Pass look-up at high points** (merged, `debrief-v30`): `DebriefSchema.passTops(points,100)` and `passWindows(points,100,3000)` (schema.js) pick the tops (climb and drop of at least 100 m) and a 3 km window around each; `passesNear()` asks swisstopo (pieces of at most 6 km) and, where it names nothing, OpenStreetMap, for those windows only. No usable elevation: old ~20 km parts. Crossing rule unchanged (120 m).
- **Road passes and plateau tops** (merged, PR 54, `debrief-v34`): swisstopo names every road pass twice, `Pass` on the saddle and `Strassenpass` where the road crosses; rides check both and prefer the road point (before only `Pass`: Susten's saddle point lies 145 m and Furka's 123 m from the road, outside the 120 m rule, while their `Strassenpass` points lie 6 m and 2 m from Loris's track); one entry per pass name, the saddle point when the pass has no road point within 120 m. Runs, hikes and ski tours keep summit detection and get passes as an extra option (Loris's choice): the *Passes* field shows under *Summits*, *Find passes (saddles) on the track* looks up `Pass` points only (OpenStreetMap `mountain_pass` where swisstopo names nothing), never automatically; for multi-day tours the primary stages with a track. The website shows passes for rides only (plugin unchanged). `passTops()` also counts a top where the profile stays below the last high point, within 100 m, for 2 km after a climb of at least 100 m (a climb onto a plateau), as Loris described. Crossing rule unchanged (120 m).
- **Failed look-up parts** (merged, PR 56, `debrief-v35`): a high-point window that no source answered in full (a swisstopo piece failed and OpenStreetMap also failed, or OpenStreetMap failed outside Switzerland) counts as *lost*; the stage then keeps its earlier passes (marked `*` in the per-stage counts) and the toast says "Some look-ups failed, press again". A swisstopo piece failure now also asks OpenStreetMap for that window. The multi-day note sums windows and successes/failures over all stages (before: first stage only). Overpass mirrors: `overpass-api.de` and `maps.mail.ru` only. Cause: Tonale (Italy, OpenStreetMap only) dropped from Loris's tour on a failed Overpass request.
- **OpenStreetMap for every window** (merged, `debrief-v36`): passes come from swisstopo (Swiss windows) and, for every window, from OpenStreetMap in one Overpass request per track (union of the window boxes, at most 60). An OpenStreetMap pass within 300 m of a swisstopo pass is dropped (swisstopo's name wins). An Overpass failure marks the look-up incomplete, so the stage keeps its earlier passes. Cause: Stelvio (Italy, not in swissNAMES3D) sits in a window next to Umbrail that counted as Swiss, so OpenStreetMap was never asked.
- **Track load errors** (merged, `debrief-v32`): *Reload track from Nolio* shows the reason under the stage (records / records with a GPS position / size, or the Nolio error). `parseFit` keeps the points read before a damage (at least 2) and reports it in `pts.info.err`.
- **Reload track is quick and visible** (merged, `debrief-v33`): `nolioPatch(id,{quick:true})` skips the peak/pass look-up, `fetchFit` has a 90 s limit, the stage shows "Loading…" and then the result or the error.
- **Multi-day adventures** (Implemented, merged in PR 39, `debrief-v23`): in the historical browser the box *Select several activities* turns rows into checkboxes (activities already in another debrief or already a stage are disabled). *Add N selected as stages* loads each activity (track, summits, region) and stores it as `stages[]` (see [data-formats.md](data-formats.md#1-debrief-record-private-in-the-app)). Stages are sorted by date, can be moved up/down or removed; totals, first/last date and calendar days follow automatically. Each stage has a *Suppl.* / *Primary* button (merged, `debrief-v25`): supplementary training (e.g. an evening run in a cycling week) keeps its sport, date, numbers and track but is left out of the headline totals, dates, summits, outline and GPX, and is totalled separately per sport. The single-activity flow is unchanged. Per-stage track cap 150 000 characters (a longer one is dropped, the numbers stay); record cap 3 MB with stages. The detail page shows the stage list, an outline of all stages and one GPX download with one `<trkseg>` per stage. Mixed activities are possible; the tour type is *run* only when every stage is a run/hike.
- Skipped workouts remembered in `avy.nolio.v1` (max 300). Auto-check at most every 10 minutes.
- Key: `localStorage["nolio.key"]` (a `real:read` personal access token), **device-only**: not synced, not in backups. Rotation: see [security.md](security.md#rotation).

## FIT and GPX processing

- `parseFit()` (in `schema.js`): in-browser FIT reader returning points (lat, lon, altitude, time) from "record" messages, with bounds checks, coordinate ranges, a point cap and a 30 MB file limit (tested with random, truncated and oversized input).
- Simplified (`simplify`) and stored compactly as `trk = {v:1, t0, p}` where `p` is a polyline-style delta encoding of lat/lon (1e-5), altitude (m) and seconds. `trackStats` gives the high point (5-point smoothed).
- GPX download from the detail page (`gpxFor`, GPX 1.1). Start/end are **not** trimmed in the app; trimming happens in the plugin for public output.
- Region from `regions.json` (point-in-polygon) with legacy region renames (`REGION_RENAMED`).

## Summit detection

`findSummits(trk)`: peak candidates within the track bounding box → distance of each peak to the track (segment-wise). **Reached** if ≤ 80 m (`SUMMIT_M`); `peakNear` = highest unreached peak within 400 m (`NEAR_M`), only when higher than any reached peak. Sources: swisstopo `api3.geo.admin.ch` (identify on swissnames3d "Gipfel", feature detail, height service in LV95) for Swiss tracks; otherwise four Overpass mirrors (`overpass-api.de`, `overpass.kumi.systems`, `maps.mail.ru`, `overpass.private.coffee`) with 15 s timeouts. Result stored as `peaks:[{n,e,lat,lon}]`, `peaksChecked:1`. Runs automatically for any tour with a track and no `peaksChecked`. A cloud session cannot reach these services; they were only tested from Loris's devices.

SummitBag has no API, so it is not used.

## Personal reflections and private fields

Everything in the form is private by default: partners, group, gut feeling, decisions, reasons, human factors, outcome, notes (`story`), hindsight, lessons. They sync to the **private** repo only and are dropped by the importer ([data-formats.md](data-formats.md#4-importer-public-field-allowlist)). The public report is written in WordPress, separately.

## GitHub synchronisation, multi-device and conflicts

Shared `sync.js` (details in [other-apps.md](other-apps.md#shared-cloud-sync-syncjs)). For debrief:
- Tracked keys: prefix `avy.`, except `avy.draft.v1` and credentials.
- **Tours merge per record**, not per key: each tour is merged by id and `updated`; on the same `updated` the longer copy (more data) wins (`debrief-v34`, merged: an app version older than v26 re-saved tours without `passes` and `kind:"ride"` with an unchanged time stamp, and the up-to-date app accepted that copy); deletions travel as tombstones (`avy.tombs.v1`); deleted or replaced tours stay recoverable on the device in Data → Recently removed (`debrief.hist.v1`).
- The cloud copy is validated (schema, 25 MB cap, safe keys); a damaged file pauses sync and is never overwritten. Records that cannot be read are set aside as text (`debrief.rejected.v1`).
- The cloud save happens before local data is changed, and local writes during apply are strict: a failed local write stops the run, keeps the dirty marks and shows an error instead of "Synced".
- First sync on a device: the repo wins for keys that exist there; local-only keys are added.
- After pulling remote changes the page reloads (no more than 2 reloads in 30 s). 409/422 conflicts on write retry up to 3 times.
- Repository privacy is re-checked (cached 10 minutes) before sync and before photo uploads.


## Photo processing, upload and acknowledgement

`photos.js`: each added photo is drawn onto a canvas (all metadata including GPS, camera and time disappear), scaled to 3000 px long edge, saved as WebP quality .88, or JPEG .9 where Safari cannot encode WebP (the server converts to WebP later). A 320 px thumbnail is kept. Stored in IndexedDB `avy-photos`. Upload uses the `sync.cfg` token: `PUT inbox/<debriefId>/<sort>-<12 hex>.<ext>` on branch `photo-inbox` of the sync repo. The branch is created on demand. After upload the app asks the website `GET <site>/wp-json/tourbook/v1/photo-ack?ids=…` (max 40 ids); the site answers with the git blob SHA of each imported file. The app then removes from the inbox **only files whose id and SHA match**, in one ordinary commit (`force:false`, pinned to the head it read), so concurrent uploads are never lost. If the removal fails, a device-only flag (`photos.cleanPending`) makes every later run retry it, independent of new uploads. Limits: photo 40 MB / 120 megapixels. Photo bytes stay in the branch history until the `photo-inbox` branch is deleted on GitHub. The plugin imports photos only for tours that already exist on the site (drafts get them in `_tb_photos`; published tours get them in the media library only).

## Backup and restore

- **Backup**: Data → Back up (share sheet or download `tour-debrief-YYYY-MM-DD.json`) or Copy JSON. Updates `meta.lastExport`. Contains private data: store it privately.
- **Restore**: Data → Import (file or pasted text, max 25 MB). Everything passes `parseBackup`/`cleanTours` in `schema.js`: ids and enum fields are whitelisted, unknown fields dropped, `__proto__`/`constructor` records refused. Merge by `id`, newer `updated` wins.
- **Wipe**: Data → delete all (confirm dialog) writes tombstones, so **cloud sync deletes the tours on the other devices too**; they stay in Data → Recently removed on this device.
- Second copy: the cloud-sync file in `app-data` (Git history gives older versions).
- Photos are not part of the JSON backup (IndexedDB, device-only).

## Storage limits and error handling

- `localStorage` limit (~5 MB in Safari) is shared by all `avy.*` keys; tracks inflate it. A failed save (quota) is reported: the "saved" message only appears on success. Limits: 5 000 tours, 20 000 track points per tour.
- Network errors: toast "Could not reach Nolio", "Nolio key not accepted" (401), "Could not reach the peak databases". Sync errors show on the status chip ("Sync problem") and in `/sync/`.
- The service worker serves a cached shell offline.

## Security and privacy protections

Strict CSP on `/debrief/` and `/sync/` (no inline scripts; `connect-src https:` is broad because the Nolio file host is not fixed, see limitations); `esc()` on every interpolation; schema validation of all inbound data; credentials device-only; photos re-encoded on the phone; repo visibility re-check; cloud copy untrusted. Residual limits (token readable by scripts on the shared origin, other apps with weaker CSP, WebKit/iOS untested): ../security-audit/SECURITY-LIMITATIONS.md (private, see [security-audit/README.md](../security-audit/README.md)). Test results: [../security-audit/TEST-RESULTS.md](../security-audit/TEST-RESULTS.md).
