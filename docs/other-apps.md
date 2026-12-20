# Packing Lists and other apps, shared cloud sync

See [1.3.81 behavior](stabilization.md). Cloud data for Race Notes requires all three text stores. Audio stays out of the GitHub copy. Full recording backups restore embedded data URLs locally in the same IndexedDB transaction as their notes.

All apps are static pages in `ljk-glitch/packing-lists` served by GitHub Pages at `https://ljk-glitch.github.io/packing-lists/`. Loris uses them as Safari bookmarks (no Home Screen icons), offline. Status tags: see [README](README.md#status-legend).

| App | Path | Storage | Synced via `sync.js` |
|---|---|---|---|
| Packing Lists | `/` (`index.html`, ~162 KB incl. fonts) | `localStorage` `pk.data`, `pk.trip` | yes → `packing.json` |
| Gel Lab (DIY gel/drink calculator, race fuelling plan) | `/gels/` | `gel.cur`, `gel.ing`, `gel.recipes`, `gel.races`, `gel.race`, `gel.seed`, `gel.tab` | yes → `gel-lab.json` |
| Race Notes (voice journal) | `/voice-notes/` | IndexedDB `race-notes` (races, notes, lessons, audio) + `rn.*` | yes (text only; audio never) → `race-notes.json` |
| Tour Debrief | `/debrief/` | see [debrief-app.md](debrief-app.md) | yes → `debrief.json` |
| App launcher | `/apps/` (links to the apps and `/sync/`) | none | no |
| Sync settings | `/sync/` | `sync.cfg` | n/a |

Common patterns: one `index.html` per app with inline CSS/JS, own `sw.js` (network-first, offline fallback, cache name `<app>-vN`; **each app deletes only its own prefix** so apps never wipe each other), own manifest where present, `.hub-link` element where the sync status chip attaches. `.nojekyll` at the root. There is no build step and no CI. Browser and schema tests exist in `tests/` (see [../tests/README.md](../tests/README.md)); they run by hand against an in-memory fake GitHub.

## Packing Lists

Seeded activities (ski tour with add-on modules, race prep Core + Short trail + Ultra + overnight). Seed content is versioned (`SEED_VER`, currently 7): bump it to deliver new seed items; edited devices keep their data but get new seed activities by name. Features: trip date with night-before reminder `.ics`, "trip today/tomorrow" banner, partner gear split shared as text, confetti at 100% of non-optional items, JSON export/paste import. A Claude artifact copy exists (`https://claude.ai/artifact/XpKfSfoab4tcsEyG58udY5`); keep its logic in step with the repo `index.html` when seeds change. Do not copy the offline build over the repo's `index.html` (it lacks `sync.js` and the hub link).

## Gel Lab

Single-file calculator for DIY gels/drinks (ingredients, recipes, carb/sodium targets) and a race fuelling plan. Calculation runs locally. Personal sync can contact GitHub. The separate public deployment is outside this candidate.

## Race Notes

Records audio (`MediaRecorder`), live transcript via `webkitSpeechRecognition` (Siri & Dictation, usually needs network), lesson extraction by offline keyword rules. Optional **Dropbox backup** of audio: OAuth PKCE to `www.dropbox.com/oauth2/authorize` and `api.dropboxapi.com`; the Dropbox app key is pasted in the app (`rn.dbxKey`, synced), tokens live only in `localStorage["dbx.auth"]`; files go to the app folder as `<Race> <date>/<YYYY-MM-DD HHmm> <Pre-race|Post-race|Training|Tour> - <first words>.m4a`. Redirect URI `https://ljk-glitch.github.io/packing-lists/voice-notes/` must be registered in the Dropbox app. **Unverified**: the Dropbox app configuration itself.

A sync-free, separate-origin public copy of Packing Lists and Gel Lab is generated from these same files: [public-tools.md](public-tools.md) (Open PR).

## Shared cloud sync (`sync.js`)

Loaded in `<head>` of each app with `data-app`. Stores one JSON file per app in a private GitHub repo using the GitHub contents API (`GET/PUT /repos/<repo>/contents/<file>`, `Authorization: Bearer`).

- **Setup** (`/sync/`, script `sync/sync-page.js`): user pastes `owner/repo` and a fine-grained token (Contents read/write). The page checks the repo is **private** (`private:true`) and refuses a public repo. Config stored in `localStorage["sync.cfg"]` = `{repo, token}`. Turning sync off removes it.
- **What is tracked**: `Storage.prototype.setItem/removeItem` are patched; keys with the app's prefix (`pk.`, `gel.`, `rn.`, `avy.`; skipping `rn.draft`, `avy.draft.v1`) mark a key dirty, and a sync runs 4 s later, on `online`, on tab hidden and on tab visible (>20 s since last check).
- **Merge**: per key; remote value wins unless the local key changed after the remote key's timestamp (`t[key]`). First sync on a device: repo wins, local-only keys are added. Race Notes IndexedDB stores merge per record id with 120-day tombstones.
- **Write**: `PUT` with the previous `sha`; 409/422 → re-read and retry (3 attempts). Commit message `"<App name> · <date time>"`, so Git history is the version history.
- **File format**: `{app, saved, data:{key: value}, raw:{key: string}, t:{key: ms}}` (+ `idb`, `tomb`, `note` for Race Notes).
- **Reload**: after applying remote changes the page reloads (max 2 within 30 s).
- **Events**: `sync:ok` is fired for the debrief photo upload.
- **Trust model**: the cloud copy is treated as untrusted: allowed keys only, safe key names, 25 MB cap, dangerous object keys refused, per-app schema hook (`Sync.register`, used by Debrief); a damaged file pauses sync and is never overwritten. Keys named like key/token/secret/password/credential/auth/pat are never synced and an older synced copy is removed. The repo-privacy answer is trusted for 10 minutes. Cloud save happens before local apply; local write failures stop the run and keep dirty marks. The setup page asks for a 90-day fine-grained token, rejects classic tokens and shows the token expiry reported by GitHub; a token that never expires is flagged for replacement.

Adding a new app: add an entry to `APPS` in `sync.js` (name, file, key prefixes), add the script tag with `data-app`, add `../sync.js` to the app's `sw.js` file list, keep a `.hub-link` element, add it to `/apps/`.

## Private data repository `ljk-glitch/app-data`

Private repo, default branch `main`, files `packing.json`, `gel-lab.json`, `race-notes.json`, `debrief.json` (+ branch `photo-inbox` when photos are waiting; not present when inspected on 2026-12-09). Commits are written by the apps. Treat its content as personal data and never copy real entries into docs, issues or PR text.
