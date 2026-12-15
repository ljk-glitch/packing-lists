# System architecture

See [1.3.81 data flow changes](stabilization.md). Media URLs can work on drafts. Photo cleanup does not imply erasure from history or caches.

Status tags: see [README](README.md#status-legend). Current versions and deployment: [CURRENT_STATE.md](CURRENT_STATE.md).

## 0. Map and contracts

Short orientation; sections 1-7 below hold the detail. **Implemented** unless tagged.

```
phone apps (static, GitHub Pages, localStorage/IndexedDB)
   │  sync.js: one JSON file per app, write token, device-only credentials
   ▼
ljk-glitch/app-data  (private, DATA ONLY, branch main)      branch photo-inbox (photos)
   │  read-only token, pulled by WP-cron (no inbound endpoint)
   ▼
WordPress plugin tourbook: importer allowlist → draft tours → owner reviews/publishes → Elementor / block editor pages
```

| Contract | Where | Detail |
|---|---|---|
| `app-data` files on `main` | `debrief.json`, `packing.json`, `gel-lab.json`, `race-notes.json` (names fixed in `sync.js` `APPS`) | [data-formats.md](data-formats.md). The repo holds no code or documentation of its content other than a short README/AGENTS pointer here |
| Plugin reads | `debrief.json` on `main` (`includes/auto.php`) and the `photo-inbox` branch (`includes/photo-inbox.php`), read-only token | writes nothing to GitHub; photos acknowledged through a public list of opaque ids ([section 7](#7-photo-processing-and-synchronisation)) |
| What may become public | `tourbook_debrief_public()` allowlist in `includes/import.php` | [data-formats.md](data-formats.md), [invariants.md](invariants.md) |
| Tracks | from Nolio only | private full track in the database; public GPX derived with privacy cuts |
| Credentials | sync token (phone, write), plugin token (server, read-only), Nolio PAT `real:read` | [security.md](security.md); never in this repo |

## 1. Components

| Component | What it is | Where it runs | Status |
|---|---|---|---|
| `loriskaufmann.ch` | Public WordPress site (WordPress + Elementor Pro, German admin). Carries the tour book: overview `/tour-book/`, tours under `/tours/…`, home page teaser, Impressum/Datenschutz. | Hosting provider (control panel) | Live per owner; **Unverified** (no server access) |
| `pics.loriskaufmann.ch` | Separate photo site (WordPress, own theme). Linked from the tour book via `sameAs`. Original idea was to host the tour book here; the tour book now lives on `loriskaufmann.ch`. | Hosting provider | **Unverified** whether same server/install |
| Tour Book plugin | Custom WordPress plugin, v1.3.45, source `tourbook-wp/tourbook/`. | Inside WordPress | Implemented |
| Tour Debrief app | Private, single-user, offline-first web app at `/debrief/`. | Browser (iPhone Safari); static files from GitHub Pages | Implemented |
| Other apps | Packing Lists (`/`), Gel Lab (`/gels/`), Race Notes (`/voice-notes/`), launcher (`/apps/`), sync settings (`/sync/`). | Same | Implemented |
| GitHub Pages | Hosts the static apps from `ljk-glitch/packing-lists` (`main`, root). Repo is **public**. | GitHub | Implemented (repo visibility checked via API) |
| Private data repo | `ljk-glitch/app-data` (private). One JSON file per app, plus branch `photo-inbox` for photos. | GitHub | Implemented |
| Nolio API | Training platform `https://www.nolio.io/api/v2/`. Source of workouts, FIT files and season totals. | Nolio | Implemented |
| Photo import pipeline | Phone re-encode → `photo-inbox` branch → plugin hourly pull → media library. | Phone, GitHub, WordPress | Implemented |
| swisstopo / geo.admin.ch | Map tiles (`wmts.geo.admin.ch`) in the plugin; peak lookup (`api3.geo.admin.ch`) in the debrief app. | Swiss federal service | Implemented |
| OpenTopoMap / OSM | Map tiles outside Switzerland; Overpass for fallback peaks and pass windows, including Swiss windows. | Third parties | Implemented |
| Dropbox | Optional audio backup of Race Notes recordings (OAuth PKCE, device-only tokens). | Dropbox | Implemented (Race Notes only) |
| Hosting provider + control panel | Web hosting for the WordPress site (type unverified). Details are kept privately. | Hosting provider | **Unverified** |
| Google Search Console | Property for the site, sitemap submitted. | Google | Done by Loris per notes; **Unverified** from code |
| Visitor analytics | **Independent Analytics** WordPress plugin, installed by the owner (not part of the Tour Book plugin); analytics data retention **twelve months**. Settings are not in the repositories. | WordPress | Reported by owner; **Unverified** from code |

## 2. System components and connections

```mermaid
flowchart LR
  subgraph Phone["Loris's iPhone (Safari)"]
    DEB["Tour Debrief app\n(localStorage + IndexedDB)"]
    OAPPS["Packing / Gel Lab / Race Notes"]
    SYNC["sync.js + token in localStorage"]
  end
  subgraph GH["GitHub"]
    PAGES["GitHub Pages\nljk-glitch/packing-lists (public)"]
    DATA["ljk-glitch/app-data (private)\n*.json + branch photo-inbox"]
  end
  subgraph HOST["Web hosting (details unverified)"]
    WP["WordPress + Elementor Pro\nloriskaufmann.ch"]
    PLUG["Tour Book plugin 1.3.45"]
    PICS["pics.loriskaufmann.ch"]
  end
  NOLIO["Nolio API"]
  SWISS["swisstopo / geo.admin.ch"]
  OSM["OpenTopoMap, OSM Overpass"]
  GSC["Google Search Console"]
  VIS["Visitors (public)"]

  PAGES -- "static files" --> DEB
  PAGES -- "static files" --> OAPPS
  DEB <--> SYNC
  OAPPS <--> SYNC
  SYNC -- "read/write, fine-grained token" --> DATA
  DEB -- "PAT real:read, direct from browser" --> NOLIO
  DEB -- "peak lookup" --> SWISS
  DEB -- "fallback peak lookup" --> OSM
  PLUG -- "daily + hourly, read-only token" --> DATA
  PLUG -- "season totals, real:read token" --> NOLIO
  WP --- PLUG
  VIS -- "HTTPS" --> WP
  VIS -- "map tiles loaded by visitor browser" --> SWISS
  VIS --> OSM
  GSC -- "crawl + sitemap" --> WP
  WP -. "sameAs link" .- PICS
```

## 3. Data flows

```mermaid
flowchart TD
  W["Coros watch .fit"] --> N["Nolio (workout + FIT)"]
  N -- "workout list, FIT (browser, PAT)" --> D["Debrief app on phone\nfull private debrief"]
  D -- "whole debrief incl. private fields\n(avy.* keys)" --> C["app-data/debrief.json (private repo)"]
  D -- "re-encoded photos only" --> P["app-data branch photo-inbox"]
  C -- "daily WP-cron, read-only token" --> I["Importer: public-field allowlist"]
  P -- "hourly WP-cron, read-only token" --> PI["Photo inbox importer"]
  I -- "draft tour + private track copy" --> WPDB[("WordPress database\n_tb_* meta")]
  PI -- "location-stripped image" --> ML[("Media library")]
  WPDB -- "Loris reviews, writes report, publishes" --> PUB["Published tour page"]
  N -- "season totals only (numbers)" --> TOT["Nolio totals cache (wp_options)"]
  TOT --> PUB
  PUB --> V["Public visitors"]
```

Where each kind of data lives:

| Data | Stored | Processed | Transferred |
|---|---|---|---|
| Full debrief (partners, group, decisions, reasons, story, lessons, gut feeling) | Phone `localStorage` `avy.tours.v1`; copy in private `app-data/debrief.json` | Phone only. The plugin reads the file but discards private fields while parsing (never stored). | Phone ⇄ GitHub API over HTTPS. WordPress → GitHub (read). |
| Public tour fields, report text | WordPress DB (post + `_tb_*` meta) | WordPress | Public after publish |
| Full GPS track (raw, with start/end) | Phone (`trk` in tour); WordPress DB `_tb_raw` (private, never a public file) | Plugin | Via debrief.json |
| Public track (GPX file, map line) | Uploads folder, only while published; generated from privacy-cut points, no timestamps | Plugin | Public |
| Photos (original) | Never leaves the phone as original; phone keeps re-encoded copy in IndexedDB `avy-photos` | Canvas re-draw removes all metadata | Phone → `photo-inbox` → WordPress |
| Photos (published) | WordPress media library (WebP, ≤3000 px, location stripped) | Plugin (Imagick or PHP cleaners) | Public |
| Nolio API key (debrief app) | Phone `localStorage["nolio.key"]`, device-only: excluded from sync, backups and exports; an older synced copy is removed on load | Browser | Phone → Nolio |
| Nolio token (plugin) | `wp-config.php` constant `TOURBOOK_NOLIO_TOKEN` or WordPress option `tourbook_nolio` (plain text in DB) | Server | Server → Nolio |
| GitHub token (sync, phone) | Phone `localStorage` `sync.cfg` | Browser | Phone → GitHub |
| GitHub token (plugin) | `TOURBOOK_GITHUB_TOKEN` constant or option `tourbook_auto` | Server | Server → GitHub |
| Nolio season totals | Option `tourbook_nolio_cache` (numbers only) | Plugin WP-cron | Public as numbers |

## 4. Public and private security boundaries

```mermaid
flowchart LR
  subgraph PUBLIC["PUBLIC"]
    PG["GitHub Pages static apps\n(code only, no user data)"]
    SITE["loriskaufmann.ch published tours,\nmaps, public GPX, photos"]
    REST["WP REST: /tourbook/v1/photo-ack?ids=\n(fingerprint only for asked ids)"]
  end
  subgraph PRIVATE["PRIVATE"]
    PH["Phone storage: all debriefs, drafts,\nNolio key, sync token, photos"]
    PR["app-data (private repo)"]
    WPA["WordPress admin: drafts, _tb_raw full track,\nsettings, tokens in options"]
  end
  PH -- "token auth" --> PR
  PR -- "read-only token" --> WPA
  WPA -- "manual publish only" --> SITE
```

Rules of the boundary (all **Implemented**):

1. Nothing is published automatically. Every imported tour is a **draft**.
2. Only the allowlisted fields leave the private side ([data-formats.md](data-formats.md#importer-public-field-allowlist)).
3. The public repo `packing-lists` contains code only. User data lives in `app-data` and on the device. Token and repo name are only in `localStorage`.
4. `app-data` must stay private. The apps re-check repository visibility (answer trusted for 10 minutes) before sync and photo uploads, and `/sync/` refuses a public repo.
5. The raw GPS track is stored only in the database (`_tb_raw`), never as a public file.

## 5. Authentication and credential flows

```mermaid
flowchart TD
  L["Loris"] -- "creates" --> T1["GitHub fine-grained token A\nContents: read+write on app-data"]
  L -- "creates" --> T2["GitHub fine-grained token B\nContents: read-only on app-data"]
  L -- "creates / PAT" --> T3["Nolio PAT 'real:read'"]
  T1 --> S["/sync/ page → localStorage sync.cfg (phone)"]
  T2 --> WC["wp-config.php TOURBOOK_GITHUB_TOKEN\n(or Tour book → Settings, DB option)"]
  T3 --> NA["Debrief app: localStorage Nolio key (phone)"]
  T3b["Nolio token (same or separate)"] --> WN["wp-config.php TOURBOOK_NOLIO_TOKEN\n(or Settings, DB option)"]
  S -- "Authorization: Bearer" --> GHAPI["api.github.com"]
  WC -- "Authorization: Bearer (HTTPS, no redirects)" --> GHAPI
  NA -- "Authorization: Bearer" --> NOL["www.nolio.io/api/v2"]
  WN -- "Authorization: Bearer" --> NOL
```

- No credential is in a repository. Token **A** needs write because the app saves its data; token **B** needs read only.
- The WordPress admin account (password, 2FA) is a credential too; see [security.md](security.md).
- Dropbox (Race Notes): OAuth PKCE, tokens in `localStorage` `dbx.auth`, device-only.

## 6. Tour publication workflow

```mermaid
sequenceDiagram
  participant L as Loris (phone)
  participant D as Debrief app
  participant N as Nolio
  participant G as app-data (GitHub)
  participant W as WordPress plugin
  participant V as Visitors
  L->>D: Open app, banner offers new Nolio tours
  D->>N: GET real/trainings (PAT)
  N-->>D: workouts, FIT file
  D->>D: Parse FIT, region, summits (swisstopo)
  L->>D: Fill debrief (private + public fields)
  D->>G: sync.js PUT debrief.json (write token)
  W->>G: daily WP-cron GET debrief.json (ETag, read-only token)
  W->>W: Allowlist → draft tour, private track, peaks
  L->>W: Review draft, add report and photos, Elementor design
  W->>W: Name check (blocks publish if names found, if enabled)
  L->>W: Publish
  W->>W: Generate public GPX (privacy cut), JSON-LD, sitemap entry
  V->>W: Read tour page
```

Import rules: each debrief id is imported once (`tourbook_seen`), existing drafts are only filled where fields are empty, and any manual save (`_tb_edited`) stops further automatic changes to that tour.

## 7. Photo processing and synchronisation

```mermaid
sequenceDiagram
  participant P as Phone (debrief/photos.js)
  participant I as GitHub branch photo-inbox
  participant W as WordPress plugin
  participant M as Media library
  P->>P: Re-draw on canvas (all EXIF/GPS gone), 3000 px, WebP .88 (JPEG .9 on Safari)
  P->>P: Store in IndexedDB avy-photos (device-only)
  P->>I: PUT inbox/<debriefId>/<sort>-<12hex>.webp|jpg (write token)
  W->>I: Hourly + after import: list tree, GET file (read-only token)
  W->>W: Validate magic bytes, size ≤15 MB, strip/verify location again
  W->>M: Add attachment, append to _tb_photos (drafts only)
  P->>W: GET /wp-json/tourbook/v1/photo-ack?ids=… (max 40 ids)
  W-->>P: fingerprint (git blob SHA-1) of the imported file, only for imported ids
  P->>I: Normal commit deleting only files whose id and SHA match (force:false)
  P->>P: Failed removal sets a device flag and is retried on every later run
```

Photo bytes stay in the inbox branch history after cleanup until the `photo-inbox` branch is deleted on GitHub (accepted, documented risk). The repo is private and photos are re-encoded and stripped before upload. Someone holding the exact original bytes and an id could confirm that a photo reached the site.
