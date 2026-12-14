# Where the apps send data

**Before adding photos**, clear them for public viewing. The queue can upload automatically. A WordPress draft can have publicly reachable files and thumbnails. Keep private images out of this path. For untrimmed tracks use the private Debrief import. A direct Media Library GPX upload can expose the entire route.

This site (GitHub Pages, `ljk-glitch.github.io/packing-lists`) is a set of static pages. There is no server of its own, no
analytics, no ads and no third-party scripts or fonts. Everything below happens from your phone's browser, only for the
features you turned on. All apps share one browser origin, so they share one localStorage.

| Destination | When | What is sent | What comes back / is kept there |
|---|---|---|---|
| `api.github.com` (your private repo `app-data`) | Cloud sync on (`/sync/`) | Each app's data as one JSON file (packing lists, Gel Lab, Race Notes text, Tour debriefs), written with your fine-grained token. **Never** the Nolio key, the sync token or other credentials. | Every save is a Git commit, so older versions (and anything you later delete) stay in the repo's history. |
| `api.github.com` (branch `photo-inbox`) | Adding photos to a debrief | Photos re-drawn on the phone (no EXIF/GPS), max 3000 px | The current inbox entry can be removed after confirmation. History, backups and WordPress derivatives may remain. |
| Your tour book site (default `loriskaufmann.ch`) | After a photo upload | The random ids of photos you uploaded, asking "did you receive these?" | Per id: a fingerprint of the file it imported. The site never lists its photos. |
| `www.nolio.io` (+ the file host Nolio names in `file_url`) | A Nolio key is saved on the device | The key (header), workout ids and date range. Downloads your workouts' GPS (.fit) files. | Workout list and track, stored in your tours. |
| `api3.geo.admin.ch` (swisstopo) | Summit detection for a tour with a GPS track in Switzerland | A simplified outline of the track and the ids of nearby named features | Peak names and heights |
| `overpass-api.de`, `maps.mail.ru` | Summit lookup outside Switzerland or when swisstopo fails, and pass lookup including Swiss windows | Track or route-window bounding boxes | OSM peaks and passes |
| Dropbox (`api.dropboxapi.com`, `content.dropboxapi.com`) | Race Notes Dropbox backup turned on | Recordings and notes, with your Dropbox authorisation | Files in your Dropbox |

Credentials stay on the device: the sync token (`sync.cfg`), the Nolio key (`nolio.key`) and the Dropbox sign-in
(`dbx.*`) are excluded from every backup and from cloud sync. Rotate them if a copy was ever synced (see PR notes).

Limits that protect the phone: backups and cloud copies up to 25 MB, FIT files up to 30 MB, photos up to 40 MB / 120
megapixels, at most 20 000 track points per tour.

The pages carry a Content Security Policy (a `<meta>` tag, because GitHub Pages cannot set headers). The debrief and sync
pages allow no inline scripts. The other apps still use inline scripts, so their policy only restricts where data can be
sent and which objects can load.
