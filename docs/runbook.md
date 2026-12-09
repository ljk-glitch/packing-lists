# Runbook

Step-by-step procedures. Status tags: see [README](README.md#status-legend). Anything that touches the live server is performed by Loris (Claude has no WordPress, Plesk or DNS access).

## Change process (all code)

1. Branch from `main`, make the change, **update the matching document in `docs/` and `CHANGELOG.md` in the same PR** (project rule). Keep `CLAUDE.md` short, link instead of copying.
2. For an app: bump the app's service-worker cache name (`<app>-vN`).
3. For the plugin: bump the version in `tourbook.php` (header + `TOURBOOK_VERSION`) and `readme.txt` (Stable tag), run the tests that apply, rebuild CSS and zip (below).
4. Open a PR. Merging a PR (deploys the static apps) needs Loris's explicit go-ahead.
5. After merging an app change, open the app once online so the service worker picks it up (the worker is network-first with `no-cache`, so the first reload shows the update).

## Release and install the plugin

```sh
cd tourbook-wp
python3 tools/minify-css.py tourbook/assets/tourbook.css tourbook/assets/tourbook.min.css
rm -f tourbook.zip && zip -rq tourbook.zip tourbook -x '*.DS_Store'
```

1. WordPress admin → **take a backup first** (database + `wp-content/uploads`).
2. Plugins → Add New Plugin → Upload Plugin → choose `tourbook.zip` → "Replace current with uploaded".
3. Check Plugins list shows the new version; open Tour book → Settings (the last import result and error line), Tour pages, Search (SEO), Privacy.
4. Open one published tour on a phone and the overview page. Clear any page cache.
5. Check **Search Console → URL inspection** if SEO output changed.
6. Keep a copy of the zip in the project files (`tourbook-wp/tourbook.zip`); it is git-ignored.

Pair updates: plugin 1.3.44 and the debrief app of PR 32 must go live together (`photo-ids` → `photo-ack`).

## Check the imports are working

- Tour book → Settings: shows token source, last run time, created/updated counts, last error; "Check now" runs it.
- Cron not running (Unverified): add a real cron (see [hosting.md](hosting.md#scheduled-tasks-and-wp-cron)).
- Test with a synthetic tour: use the JSON in [data-formats.md](data-formats.md#5-synthetic-import-example) via Tour book → Import debriefs, then delete the draft **and** note that its id is stored in `tourbook_seen`.

## Rotate tokens

GitHub sync token (phone):
1. GitHub → Settings → Developer settings → Fine-grained tokens → Generate: repository `ljk-glitch/app-data` only, Contents **Read and write**, expiry 90 days.
2. On each phone open `/sync/` → paste the new token → "Save and connect".
3. Delete the old token on GitHub.

GitHub plugin token (server):
1. Generate a **separate** fine-grained token, `app-data` only, Contents **Read-only**.
2. Put it in `wp-config.php` as `define('TOURBOOK_GITHUB_TOKEN','…');` (above the "stop editing" line), or in Tour book → Settings if you cannot edit the file.
3. Tour book → Settings → "Check now". Delete the old token.

Nolio:
1. Create a new PAT with `real:read` only. Replace it in the debrief app (Data → Nolio) and in `wp-config.php` (`TOURBOOK_NOLIO_TOKEN`) or Settings.
2. Revoke the old PAT in Nolio.

After PR 32: rotate the Nolio key and the sync token once (the old ones may have been synchronised into the data repository).

Rotation routine (Planned): every six months for all credentials. Order matters: revoke the old credential, make sure the deployed app/plugin version is the hardened one, only then enter the new credential, then verify ("Check now", sync chip).

## Back up and restore

- Debrief app: Data → Back up; keep the file private. Restore: Data → Import.
- Cloud copy: `ljk-glitch/app-data` history. Restore an older version via GitHub file history, then open the app so it syncs (or edit the file via a PR on that repo).
- WordPress: full backup = database + `wp-content/uploads` + `wp-content/plugins/tourbook` + `wp-config.php` (secrets!). Restore test every few months (Planned).
- Tour data independent of WordPress: the debrief records give the facts; the reports and photos must be exported from WordPress (Tools → Export → Tours, plus the uploads folder). A tour-data export independent of WP/Elementor is **Planned** (roadmap).

## Migrate to another host or developer

1. Provision PHP ≥ 7.4 (preferably 8.x) with XMLReader, mbstring, zlib, Imagick (+WebP), exif; outbound HTTPS.
2. Copy files + database, update URLs (`wp search-replace`), re-save permalinks (Settings → Permalinks) so the `tours`/`peak` rewrites exist.
3. Install Elementor/Elementor Pro and the Tour Book plugin, re-enter tokens (constants), run "Check now". `tourbook_seen` is in the database, so existing tours are not re-imported.
4. Move DNS only after testing with a hosts-file override; lower the TTL first. Keep certificates, redirects (`/tourbook`) and the Search Console property.
5. Static apps move independently: they need nothing but HTTPS static hosting; change the Dropbox redirect URI and the default site URL (`avy.photoSite`) if the domain changes.

## Add a field to the public tour

1. Add it to the debrief form/schema (private by default).
2. Decide explicitly if it may be public; if yes add it to `tourbook_debrief_public()` and `tourbook_fields()`, to the test fixtures, to the allowlist table in `docs/data-formats.md` and to `CHANGELOG.md`.

## Run the tests

- Plugin: `tourbook-wp/tests/` (see [tourbook-plugin.md](tourbook-plugin.md#tests)).
- Open PR 32 adds `node tests/schema.test.js`, `node tests/browser.test.js`, `php tourbook-wp/tests/photo-ack-checks.php`.
- Documentation check: the synthetic example in `data-formats.md` was verified by running `tourbook_debrief_public()` with stubs; re-run if the allowlist changes.
