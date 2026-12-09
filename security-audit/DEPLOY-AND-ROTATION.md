# Manual deployment and credential rotation

Do the rotation first, since the old values may sit in Git history.

## Rotate (you do this)
1. **Nolio key**: in Nolio create a new key, delete the old one, paste the new one in Debrief → Data. It stays on that device only.
2. **GitHub sync token**: GitHub → Settings → Developer settings → Fine-grained tokens. New token: only repo `app-data`, Contents read/write, 90 days. Paste into `/sync/` on each device, then delete the old token.
3. **WordPress read-only token** (optional, only if it was shared): new fine-grained token, Contents read only on `app-data`, enter in Tour book → Settings or in `wp-config.php` as `TOURBOOK_GITHUB_TOKEN`.
4. Optional hygiene: delete the branch `photo-inbox` on GitHub after the photos are on the site. To purge old values from `app-data` history you must rewrite or recreate that repo; rotating makes this unnecessary.

## Deploy
1. Merge PR #32 (only when you decide). GitHub Pages updates the apps; reload each app once (service worker caches bump to `debrief-v19`).
2. Install plugin `tourbook.zip` (1.3.44): Plugins → Add New → Upload. **Install it at the same time as the app update**: the old app expects the old photo list endpoint, the new one the fingerprint endpoint.
3. In Debrief → Data check that the sync chip shows no error.

## Rebuild the zip
See `tourbook-wp/README.md`.
