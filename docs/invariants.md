# Invariants: rules that every change must preserve

Single list for humans and agents. Each line says where it is enforced, so a reviewer can check it. **Implemented** = found in the code; **Planned** = not yet built. A violation is a defect, not a style point.

| # | Invariant | Enforced in / checked by |
|---|---|---|
| 1 | Private debrief fields (partners, group, decisions, reasons, story, lessons, notes) never reach WordPress or the public site. Only the importer allowlist crosses. | `tourbook_debrief_public()` (`includes/import.php:24`); `tests/privacy-checks.php`, `wp-handoff-checks.php` (need WordPress), `multiday-checks.php` |
| 2 | Imported tours stay drafts until the owner publishes them by hand. | `post_status => 'draft'` in `tourbook_create_from_debrief` (`import.php`); handoff checks |
| 3 | Each debrief id is imported once (`tourbook_seen`); a deleted tour is only re-imported by the manual route. | `import.php`; [runbook](runbook.md#re-import-a-tour-that-was-deleted-in-wordpress) |
| 4 | Nolio is the only training-data source. Strava data is never used (links on the site are not data). | code review: no Strava API calls; `CLAUDE.md` rule 5 |
| 5 | Existing single-day tours and Elementor-built tours keep working. New behaviour is additive or opt-in (clean page, Tour report widget, patterns). | `clean-page-checks.php` (fixtures), `docs/tourbook-plugin.md`; real old tours **Unverified** |
| 6 | A multi-day tour keeps one record per activity (`stages[]`). Activities are never merged into one. | `schema.js cleanTour`, `import.php tourbook_attach_stages`; `multiday-checks.php`, `schema.test.js` |
| 7 | Primary stages and supplementary training (`sup:1`) stay distinguishable; supplementary stages are not part of the route or headline numbers. | `import.php`, `render.php`; `multiday-checks.php` |
| 8 | Discontinuous GPS segments are never joined with an invented line: stage tracks stay separate (`_tb_segs`). | `includes/gpx.php`; `multiday-checks.php` |
| 9 | An activity is counted once (no double counting between primary and supplementary stages, or between tours and races). | `render.php` stats; `multiday-checks.php` (partly) |
| 10 | Credentials never enter synchronised data, backups, source, docs, PRs or logs. The Nolio key is device-only; keys, tokens and secrets are excluded from sync. | `sync.js SECRET_RE`, `app.js` key migration; `browser.test.js` |
| 11 | Plugin tokens are read-only and live in `wp-config.php` constants or a WP option. | `docs/security.md` |
| 12 | Stored records (localStorage, IndexedDB) stay readable by later versions: add fields, do not rename or drop; unreadable records are set aside, never deleted. | `schema.js`, `app.js loadTours`; `schema.test.js` |
| 13 | On a sync merge with the same `updated`, the copy with more data wins; an older app version must not strip fields. | `schema.js mergeTours` (`debrief-v34`); `schema.test.js`. One old device is unidentified |
| 14 | Photos: location and personal metadata are removed before they are public; a photo whose position cannot be removed is refused. | `includes/photos.php`; `browser.test.js` (ExifTool), `security-checks.php`/`webp-checks.php` (need WordPress) |
| 15 | The private photo inbox is deleted from only after the website confirms the exact file (fingerprint). | `photo-inbox.php`, `debrief/photos.js`; `photo-ack-checks.php` |
| 16 | The private data repo must stay private: sync checks before reads and writes. | `sync.js checkPrivate`; `browser.test.js` (mock) |
| 17 | Public tools must stay isolated from personal credentials and data. **Planned**: the public Packing Lists and Gel Lab on a separate origin do not exist yet (today all apps share one origin, an accepted risk). | `SECURITY-LIMITATIONS.md` 1; `docs/roadmap.md` |
| 18 | Gutenberg, Elementor and the published page follow `STYLE_GUIDE.md`; no new styling values without the owner's approval. | `STYLE_GUIDE.md`; no automated check |
| 19 | Content 640 px, wide 850 px, lowercase headings, no navigation bar, no Instagram feed, things editable in widgets. | `STYLE_GUIDE.md`, `design-system.md` |
| 20 | Static apps require no build. Debrief uses modules and personal apps share `sync.js`. each app's `sw.js` cache name is bumped on change and deletes only its own prefix; `APP_VER` equals the cache name. | `tests/schema.test.js` (checks `APP_VER`) |
| 21 | Plugin: version in `tourbook.php` and `readme.txt` agree; every file of `includes/` is loaded; all PHP files lint clean before a zip is handed over. | `cycling-checks.php`; `php -l` |
| 22 | Always name versions in file names and hand-off messages. | `CLAUDE.md` rule 10 |
| 23 | Merging to `main` publishes the apps: never merge or deploy without the owner's explicit approval. | process |
| 24 | On the live site, data before fixes: make the problem observable first; mark guesses **Unverified**. | `CLAUDE.md` rule 11 |
| 25 | Never dismiss a user-reported bug solely because the source code looks correct or the existing tests pass. Attempt to reproduce the actual user experience first. | `CLAUDE.md` rule 12 |
