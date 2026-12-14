# Data formats and the importer allowlist

[Stabilization notes](stabilization.md) describe the review conditions for legacy journeys, private segment representation, partial route marker and exact sync behavior.

All examples are **synthetic**. No real names, tokens, places of residence or tracks. Status tags: see [README](README.md#status-legend).

## 1. Debrief record (private, in the app)

Stored in `localStorage["avy.tours.v1"]` as an array. Defaults come from `blank()` in `debrief/index.html`.

| Field | Meaning | Public? |
|---|---|---|
| `id` | Random id (`Date.now().toString(36)` + random) | Only as an internal dedup key (`_tb_debrief_id`), sanitised to `[A-Za-z0-9_-]` ≤ 64 |
| `date` | `YYYY-MM-DD` | **Yes** |
| `name` | Tour name | **Yes** (post title) |
| `region` | Regions joined with ", " (SLF warning region, or a European country); derived from `regions[]` when that exists | **Yes** (text, as is) |
| `regions[]` | merged (`debrief-v26`): up to 8 regions of one tour (SLF regions auto-detected for Swiss tracks, countries picked by hand); each counts once in the region statistics of the app | No (only the joined `region` string goes public) |
| `kind` | `""` for ski, `"run"` or `"ride"`. Mixed or ambiguous journeys use `"run"` for a conservative route default. | **Yes**. See the activity map below. |
| `passes[]`, `passesChecked` | Passes the track crosses `{n,e,lat,lon}`: rides always, runs/hikes/ski tours only after *Find passes (saddles)* (`debrief-v34`). Found in the browser (swisstopo `Strassenpass`/`Pass` names for rides, `Pass` only for other activities, OpenStreetMap `mountain_pass` elsewhere, track within 120 m) | **Yes**, names and heights only, as the text `_tb_passes` ("Name (2164 m), …") |
| `el`, `mv` | merged: elapsed time (first to last timestamp of the FIT track) and the imported moving time, kept so the time can be switched back; `dur` is always the time in use | No (only `dur`) |
| `danger`, `dangerSub` | SLF level 1-5, `-`/`=`/`+` | **Yes** (not for runs) |
| `problems[]` | `newsnow`, `wind`, `pwl`, `wet`, `glide` | **Yes**, as text in "Conditions" (not for runs) |
| `wind`, `vis`, `temp`, `newsnow` | Weather and snow enums | **Yes**, as text in "Conditions" |
| `maxElev` | High point (m) | **Yes** (`high`) |
| `dist`, `gain` | km, vertical m | **Yes** (`distance`, `vert`) |
| `dur` | `H:MM` | **Yes** (`time`) |
| `startCity` | Start town from Nolio | **Yes** (`start`) |
| `plan` | `asplanned`, `safer`, `turned`, `bigger` | Only whether it equals `turned` (→ `turned` flag) |
| `trk` | Encoded GPS track `{v,t0,p}` | **Yes, indirectly**: stored privately, only the privacy-cut part becomes public |
| `stages[]` | Multi-day adventure (optional, merged in PR 39): one entry per Nolio activity `{nolio, sport, date, name, dist, gain, dur, mv, el, maxElev, trk, peaks, passes, sup, label}`; `sup:1` marks supplementary training (**merged**; absent = primary stage). The tour's totals, dates, summits and route use primary stages only; supplementary stages keep everything for the yearbook, at most 30, no duplicate `nolio` ids. The tour's own `dist`, `gain`, `dur`, `maxElev` are then the sums over the stages (highest point = maximum), `date` the first and `dateEnd` the last stage date, `trk` is empty (each stage keeps its own track). Calendar days = `dateEnd` − `date` + 1, so rest days count. Records without `stages` are unchanged. | **Yes** for the public numbers below. A supplementary stage may have a public label. Only primary tracks contribute to the route. Stage names and workout IDs stay private. |
| `dateEnd` | Last day of a multi-day adventure | **Yes** (`date_end`), only together with stages |
| `peaks[]` | Summits reached `{n,e,lat,lon}` | **Yes** (peak terms; lat/lon only used for profile labels, stored on the peak term) |
| `peakNear` | `{n,e,d}` nearest summit not reached | **Yes** only as the "goal" of a turned-back tour without summits |
| `peaksChecked`, `nolio`, `created`, `updated` | Bookkeeping | No |
| `partners`, `group` | Who was along, group size | **Never** |
| `gut`, `voiced`, `human[]`, `traps[]`, `keyDecision`, `reasons[]`, `turnReasons[]`, `outcome` | Decision-making and human factors | **Never** |
| `story`, `hindsight`, `lesson` | Personal reflection | **Never** (the public report is written separately in WordPress) |
| `signs[]`, `aspects[]`, `coreAspects[]`, `coreElev`, `steep` | Terrain/instability observations | **Never** |

## 2. Export / backup file

Made by "Back up" in the app (`payload()`):

```json
{
  "app": "tour-debrief",
  "version": 1,
  "exported": "2026-01-15T08:30:00.000Z",
  "tours": [ { "id": "lx3k2a9ab12cd", "date": "2026-01-10", "name": "Example Peak from Sample Village", "...": "..." } ]
}
```

Import merges by `id`; the record with the larger `updated` wins. The plugin's manual importer also accepts this file.

## 3. Cloud-sync file (`app-data/debrief.json`)

Written by `sync.js` (cloud copy is validated on read: allowed keys only, 25 MB cap; a damaged file pauses sync and is never overwritten). Keys under `data` are parsed localStorage values; values that are not JSON go to `raw`; `t` holds the last-change time (ms) per key (used to resolve conflicts).

```json
{
  "app": "debrief",
  "saved": "2026-01-15T08:31:02.000Z",
  "data": {
    "avy.tours.v1": [ { "id": "lx3k2a9ab12cd", "...": "..." } ],
    "avy.meta.v1": { "lastExport": 1768465800000 },
    "avy.tombs.v1": {},
    "avy.nolio.v1": { "skip": [ "wk_example1" ] }
  },
  "raw": {},
  "t": { "avy.tours.v1": 1768465862000 }
}
```

The Nolio token is **never** part of this file: it is device-only (`nolio.key`) and any key, token, secret, password or credential-named key is excluded from sync, and an older synced copy is removed on load. Other apps use the same envelope plus, for Race Notes, `idb` and `tomb` (see [other-apps.md](other-apps.md)). Tombstones for deleted tours are kept in `avy.tombs.v1` (up to 20 000, 120 days).

The plugin accepts three shapes (`tourbook_debrief_source`): `{"tours":[…]}` (export), `{"data":{"avy.tours.v1":[…]}}` (sync file), or a bare list.

## 4. Importer public-field allowlist

Source of truth: `tourbook_debrief_public()` in `tourbook-wp/tourbook/includes/import.php`. Everything not listed is dropped while the file is read and never stored in WordPress. When you add a field, add it here, to the code, and to `privacy-checks`/`security-checks` tests.

| Read from debrief | Written to tour | Cleaning |
|---|---|---|
| `date` | `_tb_date` | must match `YYYY-MM-DD` and be a real date, else the record is skipped |
| `name` | post title | `sanitize_text_field`; empty → skipped |
| `kind` | `_tb_activity` | Solo ski, run or ride. Staged rides retain ride. Staged runs and mixed or unknown non-ride journeys map to backpack. Blank staged winter requires known winter primary sports. |
| `region` | `_tb_region` | text |
| `danger` | `_tb_danger` | integer 1–5 for winter only |
| `dangerSub` | `_tb_danger_sub` | only `-`, `=`, `+`, with a danger level |
| `newsnow`, `wind`, `temp`, `vis` | text in `_tb_conditions` | **enum lookup only**; unknown values dropped |
| `problems[]` | sentence in `_tb_conditions` | enum lookup only; not for runs |
| `maxElev` | `_tb_high` | positive, up to 9000 |
| `dist` | `_tb_distance` | Positive, up to 1000 km for a single tour or 5000 km with stages, one decimal |
| `gain` | `_tb_vert` | Positive, up to 20,000 m for a single tour or 50,000 m with stages |
| `dur` | `_tb_time` | must match `H:MM` / `HHH:MM` |
| `startCity` | `_tb_start` | text |
| `plan` | `_tb_turned` | set only if value is `turned` |
| `passes` | `_tb_passes` (text) | every activity (1.3.79, merged; before: rides only); ≤ 40 passes, name ≤ 80 chars with commas and tags removed, height 1-8999 |
| `stages[]` | `_tb_stages` (public numbers: date, sport id, km, gain, time, high, and for supplementary stages the public `label`, ≤ 30 chars; the stage `name` is still never imported) and the stage tracks as separate segments of `_tb_raw` (private, boundaries in `_tb_segs`) | ≤ 30 stages; per stage the same `trk` rules as below; each stage and the primary aggregate support up to 5000 km and 50,000 m ascent |
| `dateEnd` | `_tb_date_end` | valid date after `date`, only with stages |
| `trk` | `_tb_raw` (private) | `p` must match `^[\x3f-\x7e]+$`; decoded; < 2 points → ignored; ≤ 20 000 points kept |
| `peaks[]` (`n`,`e`,`lat`,`lon`) | `tour_peak` terms, `_tb_lat/_tb_lon` on term | name ≤ 80 chars sanitised; height 1-8999; coordinates range-checked |
| `peakNear.n` or cleaned title | `_tb_goal` | only if turned back and no summits |
| `id` | `_tb_debrief_id` | `[A-Za-z0-9_-]`, ≤ 64 |

Not imported, ever: `partners`, `group`, `gut`, `voiced`, `human`, `traps`, `keyDecision`, `reasons`, `turnReasons`, `outcome`, `story`, `hindsight`, `lesson`, `signs`, `aspects`, `coreAspects`, `coreElev`, `steep`, `nolio`, any unknown key. File size limit 20 MB (`TOURBOOK_JSON_MAX_BYTES`), JSON depth 64.

**Caveat**: the plugin discards the private fields *on the server*, but the whole private debrief is *transported* to the server's PHP memory (the GitHub file includes it). The privacy guarantee is "never stored", not "never read".

## 5. Synthetic import example

A complete single-tour export that the importer accepts (output verified by running `tourbook_debrief_public()` on it with stubbed WordPress functions) (the track is three invented points near 46.40 N, 9.70 E):

```json
{
  "app": "tour-debrief",
  "version": 1,
  "tours": [
    {
      "id": "demo2026a01",
      "date": "2026-01-10",
      "name": "Example Peak from Sample Village",
      "kind": "",
      "region": "Example Region",
      "danger": 2,
      "dangerSub": "+",
      "problems": ["wind", "pwl"],
      "wind": "moderate",
      "vis": "good",
      "temp": "stable",
      "newsnow": "lt10",
      "maxElev": "2850",
      "dist": "12.4",
      "gain": "1250",
      "dur": "4:35",
      "startCity": "Sample Village",
      "plan": "asplanned",
      "trk": { "v": 1, "t0": 1768032000, "p": "_oezG_pez@ooB?gEkH{@wBkHkHkCsD" },
      "peaks": [ { "n": "Example Peak", "e": 2850, "lat": 46.4025, "lon": 9.703 } ],
      "partners": "NEVER IMPORTED",
      "story": "NEVER IMPORTED"
    }
  ]
}
```

Resulting draft (public values only): title "Example Peak from Sample Village", date 2026-01-10, activity `ski`, region, danger `2+`, high 2850, distance 12.4, vertical 1250, time 4:35, conditions "Under 10 cm new snow, moderate wind, stable temperatures, good visibility. Avalanche problems in the bulletin: wind slab, persistent weak layer.", peak "Example Peak", private track.

A run entry differs by `"kind": "run"` (no danger, problems or avalanche text).

## 6. Photo inbox layout (branch `photo-inbox` of `app-data`)

```
inbox/<debriefId>/<sort>-<12 hex id>.webp   (or .jpg)
```
Plugin accepts only paths matching `^inbox/([A-Za-z0-9_-]{1,40})/([a-z0-9]{1,12})-([a-f0-9]{12})\.(webp|jpg)$`, ≤ 15 MB each, real WebP/JPEG magic bytes.

## 7. Browser storage keys (all apps)

| Key / store | App | Synced | Content |
|---|---|---|---|
| `avy.tours.v1` | Debrief | yes | tours array |
| `avy.draft.v1` | Debrief | no | unsaved form draft |
| `avy.meta.v1` | Debrief | yes | `{lastExport}` |
| `nolio.key` | Debrief | **no** (device-only, excluded from backups) | Nolio PAT |
| `avy.tombs.v1` | Debrief | yes | deletion records for record-level merge |
| `debrief.hist.v1` | Debrief | no | recoverable history of deleted/replaced tours ("Recently removed") |
| `debrief.rejected.v1` | Debrief | no | unreadable records set aside as text instead of deleted |
| `photos.cleanPending` | Debrief | no | flag: confirmed photos still wait for inbox removal |
| `avy.nolio.v1` | Debrief | yes | `{skip:[workoutIds]}` (max 300) |
| `nolio.cache`, `nolio.hi` | Debrief | no (not `avy.`-prefixed) | candidate workouts, high point per run |
| `avy.photoSite` | Debrief | yes | site URL for photo ack (default `https://loriskaufmann.ch`) |
| IndexedDB `avy-photos` / store `p` | Debrief | no | re-encoded photos until acknowledged |
| `sync.cfg` | all | no | `{repo, token}` |
| `sync.st.<app>` | all | no | sync state (sha, dirty keys, errors) |
| `pk.data`, `pk.trip` | Packing | yes | lists |
| `gel.cur`, `gel.ing`, `gel.recipes`, `gel.races`, `gel.race`, `gel.seed`, `gel.tab` | Gel Lab | yes | |
| `rn.*` (not `rn.draft`) + IndexedDB `race-notes` (`races`, `notes`, `lessons`) | Race Notes | yes (text only) | audio never synced |
| `dbx.auth`, `dbx.pkce` | Race Notes | no | Dropbox OAuth tokens |
