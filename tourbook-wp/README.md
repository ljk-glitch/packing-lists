# Tour Book (WordPress plugin)

Public tour book for pics.loriskaufmann.ch, built from the Tour Debrief app (`/debrief/`).
Source is in `tourbook/`. Build the installable zip with:

```sh
cd tourbook-wp && V=$(sed -n "s/^ \* Version: *//p" tourbook/tourbook.php); rm -f tourbook-$V.zip && zip -rq tourbook-$V.zip tourbook -x '*.DS_Store'   # the folder inside stays `tourbook`
```

Install: WordPress admin → Plugins → Add New Plugin → Upload Plugin → choose `tourbook-<version>.zip` → Install → Activate.
Then Tour book → Start here.

Automatic import (v1.1, `includes/auto.php`): Tour book → Settings takes a read-only fine-grained GitHub token
for `ljk-glitch/app-data`. Daily WP-cron (and "Check now") reads `debrief.json` (cloud-sync format,
`data["avy.tours.v1"]`) and creates drafts for unseen debrief ids, with activity from `kind` and the GPS track
(`trk`, decoded to a GPX attachment). Ids once imported are remembered in option `tourbook_seen`, so a binned
draft is not recreated. Route start/end is trimmed (default 200 m) on the map and in generated GPX files for summer activities only; ski tours show the whole route (Loris, 2026-12-08).

Peaks (v1.2): peak terms are summits reached. The importer uses the debrief's `peaks` ([{n,e}], found on the
GPS track by the debrief app), else for non-turned ski tours a name cleaned from the title ("X from Y", "X + Y").
Turned-back tours without summits get a `goal` field ("Goal: X (not reached)"), from `peakNear` or the title.
Title guesses (`_tb_peaks_src`=title) are replaced on a later check once the debrief has track summits.
New drafts get a fixed block layout (`tourbook_template_blocks()`): intro, 1-column gallery, report, 2-column gallery.

Editor (v1.2.1): tours always use the block editor (filters at PHP_INT_MAX override Classic Editor; Loris's site uses it). Opening an empty tour inserts the layout; "__trashed" slugs are repaired.

Elementor (v1.3, `includes/elementor.php`, `includes/elementor-widgets.php`): tours get Elementor support (CPT
support option filtered), widgets in a "Tour book" category (header, stats, route, facts, GPX, pager, lists), and
new/imported tours start with an Elementor design copied from the landing page export (640 px sections, Roboto,
#3a3a3a, 20/24 px bold, kit global colour 8eb6b9d). A saved Elementor template picked in Settings replaces the
built-in design. Elementor-built tours skip the plugin's the_content wrapper. Without Elementor, the block layout
is used. Elementor could not be installed in cloud tests (wordpress.org blocked); widgets were tested against a stub.

Manual edits (v1.3.3): any save by a person (meta box, block editor REST, Elementor page settings "Tour details") sets `_tb_edited`; the daily import then never touches that tour. Elementor page-settings values are written to the tour meta and removed from `_elementor_page_settings`.

Tour details in Elementor (v1.3.5): Elementor drops any page setting equal to its control default when it saves, so a toggle
switched back to its starting value was lost. Controls now have fixed defaults; the tour's real values are merged into
`_elementor_page_settings` on read (get_post_metadata filter), and the hidden `tb_rev` key marks a full save, where a
missing key means "default". `assets/elementor-editor.js` saves a Tour details change at once and reloads the preview.
The turned-back badge reads "Turned back after reaching <first summit>" when the tour has summits.

Privacy rule: the importer (`includes/import.php`, `tourbook_debrief_public()`) only keeps date, name, region,
danger, avalanche problems, weather/snow, high point, distance, vertical, duration, start town, activity, GPS track and "turned back". Everything else in a
debrief is dropped while reading. Keep it that way when adding fields.

Photos (v1.3.8, `includes/photos.php`): Tour details has an ordered Photos list (`_tb_photos`, ids; Elementor GALLERY
control, WP media gallery editor on the edit screen). The first photo becomes the featured image when there is none.
Empty galleries with class `tb-photos` are filled at render time (Elementor `before_render` sets `wp_gallery`; blocks via
`render_block`): 1-column gallery = big stacked photos, 2-column = last two photos when there are at least three.
Galleries filled by hand are left alone. JPEG/WebP/HEIC uploads made from a tour lose EXIF/XMP (GPS) via Imagick, upright
and with the ICC profile kept; without Imagick nothing is stripped (untested in cloud: no Imagick there).
Badge wording per tour: Turned back (default) / Cut short (both add "after reaching <summit>") / Changed plan / own text.
Mosaic (v1.3.9): photo galleries are justified rows that keep each photo's shape (`--tb-ar` set by JS from the img
width/height, `--tb-row` 160 px / 105 px on phones). Applies to the Tour photos widget (layout option: mosaic default,
stack, pairs), auto-filled galleries, and every Elementor Basic Gallery with class `tb-photos` (also hand-filled).
Tap opens a small lightbox (swipe, arrows, Esc). Captions are restyled small grey Roboto under the photo. The built-in
design now uses one Tour photos widget instead of two galleries.
v1.3.10: every Elementor Basic Gallery on a tour page (body.single-tour) is a mosaic, also in the editor preview after a widget re-render.
v1.3.11: Tour photos widget has its own gallery picker (add/remove/drag); empty falls back to Tour details → Photos. Its first photo becomes the featured image when there is none.
v1.3.12: mosaic is now masonry (CSS columns: 2, 1 on phones, 10 px gaps) like pics.loriskaufmann.ch.
Tour photos widget: Show captions switch (default on).
v1.3.13: captions Off / Always / On hover (fade over the photo; in the big view on touch screens). Basic Gallery: add CSS class tb-cap-hover for hover captions.
v1.3.14: mosaic columns: responsive Columns control (1-4) in Tour photos widget; Basic Gallery's Columns drives the masonry.
v1.3.15: masonry keeps reading order (left to right): CSS grid with 2 px rows, tourbook.js sets each item's row span from its height (re-run on image load and width change). Columns via --tb-cols.
v1.3.16: Gear and Fueling notes per tour (meta box, Elementor Tour details), shown in the facts block (Facts widget) after conditions.
v1.3.17 (Loris picked G2): tour header badges replaced by tourbook_strip() under the title: map-legend strip TYPE / DATE / SUMMIT(S) / PLAN, blue winter, rust summer, system mono font. 1-2 summits named in the cell, 3+ shows the count and a linked list under the strip; no summit + turned shows GOAL.
v1.3.20 (Loris picked T3 + Space Grotesk + small logo): tourbook_title_html() in the Tour header widget: title split at ' + ' into bold/light lines, Space Grotesk 300/700 bundled in assets/fonts (SIL OFL, OFL.txt there, latin subset), contour SVG behind in season colour (shape seeded by post id). Logo widget image max 170/210 px.
v1.3.21: optional Difficulty (grade, free text SAC scale) per tour: strip cell GRADE + facts row, hidden when empty.
v1.3.22 (Loris's ask): Gear and Fueling notes moved under the facts (same column on desktop, before Conditions on phones).
v1.3.23 (Loris: "just like difficulty"): Gear and Fueling are plain rows in the Facts list, hidden when empty.
v1.3.24 (Loris's ask): summits labelled on the elevation profile (position from debrief peaks lat/lon stored on the peak term as _tb_lat/_tb_lon, else the local high point nearest the summit height); labels share a line with leaders, overlapping ones lift, too many → numbers + list. Track cache now holds pll (coords per profile sample) and top (high point); cache sig ':2' forces one re-parse. Tour index map: [tourbook_map activity year height] + Elementor widget 'Tour index map', a dot per published tour at its high point (never the start), swisstopo grey by default, popup with photo, type, date, title.
v1.3.25 (live-site fixes): strip CSS hardened against theme/kit dl/dt/dd styles (!important resets, no mid-word breaks, max 520px); contours clipped to the title box; logo 130/150 px; a listed summit with no height/position falls back to the track's high point (also for turned/cut-short tours), height tolerance 150 m.
v1.3.26: mosaic re-lays out when the column width changes (ResizeObserver on the first photo too), measures all photos before setting spans; guards against the phone gap Loris saw once in the editor.
v1.3.27 (Loris picked card style A): tour cards = photo, Space Grotesk title split at ' + ', label-less legend line (type/date/summit or N summits/plan) in season colour; highlight label as mono kicker; filters as mono tabs; all hardened with !important against theme/kit styles. Old .tb-title card rule scoped to .tb-card so it no longer hits the header title.
v1.3.28 (Loris): card legend lines line up across a row (cards stretch, strip at the bottom).
v1.3.29 (Loris): overview page template tourbook-overview-template.json (logo, 'Tour book title' widget = T3 title + totals legend line, intro, Tour index map, Tour book list cards), Elementor Canvas; download link in Settings; also in /mnt/project-files/tourbook-wp/.
v1.3.30 (Loris): share previews (includes/share.php: og/twitter + meta description on tours; text = Elementor tb-intro text, else intro block, else facts line; skipped if Yoast/Rank Math/SEOPress/AIOSEO/TSF/Jetpack); prev/next pager restyled as two legend cells; tidy empty states (mono note, 'Show all tours' reset) and map error message when Leaflet or tiles fail.
v1.3.31 (security review of 1.3.29, Loris): GPX uploads validated by content (XMLReader, no DTD, root gpx, 10 MB, 100k pts, ranges) and rewritten without times; tracks kept privately in post meta _tb_raw, public GPX file only while published (+ not password protected), from one privacy step (trim along track + radius around start/end, short routes suppressed, no times; ski untouched); index marker from the public part; one sanitizer per field for meta box/REST/Elementor/import with ranges + checkdate, per-post REST auth; excerpt escaped; importer manage_options; photos: GPS check + Imagick strip into temp file, fail closed (refused upload / left out + notice) when location can't be removed; password tours excluded everywhere, REST meta hidden; empty peaks hidden from REST/404; GitHub: TOURBOOK_GITHUB_TOKEN constant, wp_safe_remote_get no redirects 20 MB, ETag, lock, 25 per run, seen batched; uninstall.php removes settings+token; no writes on editor GET; lazy maps; editor autosave 3 s no overlap; front-end never parses files (cron resync). Tests: /tmp/wptools/sectest.php (30 checks).
v1.3.32 (Loris, mockup 2b): overview widgets 'Featured tour' (latest or picked, big 4:5 card with intro line), 'Season in numbers' (timeframe: this winter 1 Nov–31 May / this summer / year / own dates / all; tours, vertical, summits, highest + summit name; lines under it: whole season from Nolio = ski mountaineering days + trail running runs/km, totals only, read in background via WP-cron, cached + refreshed daily, key TOURBOOK_NOLIO_TOKEN or Settings; or one manual line) and 'Summit register' (search by summit or region, sort tabs, show all). Shortcodes [tourbook_featured], [tourbook_season], [tourbook_register]. Overview template now: logo, title (no totals), intro, featured, season, map, tours, register. tourbook_tours limit now cuts after sorting by tour date (latest = newest tour date).
v1.3.33: Settings → Overview page: one button puts the overview design on a chosen page (keeps the old Elementor layout in _tb_prev_elementor, one-click put back; clears Elementor cache); overview page background white (#FFFFFF) instead of kit grey; template title carries the version; season 'highest' = highest summit reached (peak height, also on turned-back days) else high point of planned tours.
v1.3.34 (second security review of 1.3.33): Nolio refresh bug fixed (!empty error), Nolio fetch in 25 s steps with saved paging state, refresh lock, max 12 cached timeframes, 10 s timeout; photos never processed during page views (unchecked photo hidden + background check with the tour author's rights), clean mark = fingerprint of the files (dropped when files change, old '1' marks upgraded), user_can checks per attachment, tour uploads stripped of all metadata when Imagick exists; GPX: atomic writes with size check, own generated public file per tour (_tb_owner) so library files are never deleted or rewritten, uploaded source deleted after take-over when it belongs to that tour, random 12-char upload names, half-broken XML refused, uploads path check with folder boundary, no route/GPX link while the track is stale, privacy distance change drops all public files and redoes tracks; import: one budget (25 items / 20 s) for new + updated drafts with a follow-up run, manual import shares the lock and de-dups within the file; tourbook_tours limit done in SQL (newest tour date); uninstall uses wp_unschedule_hook. Tests: /tmp/wptools/sectest.php (49 checks).
v1.3.35 (Loris): homepage teaser section (tourbook-homepage-teaser.json, Settings download link): heading 'tour book', one line, Featured tour widget with a new quiet link under the card (more_url/more_label, mono caps underline), linking to the tour book page.
v1.3.36 (Loris: 'remove that line, make the title smaller', 'more minimalist, as a widget'): new 'Tour book teaser' widget + [tourbook_teaser]: heading, optional line, latest/picked tour (3:2 photo, kicker, small title, no legend line, no intro), quiet link (URL + text settings, default = tour book page). Featured tour widget got 'Legend line' and 'Title size' options. Teaser template = one teaser widget.
v1.3.37 (Loris): teaser text field shows under the tour title, above the link (hidden when empty).
v1.3.38 (Loris): teaser link larger (12.5px), title underlines on hover (photo + title already link to the tour), default text 'days in the mountains, documented.'.
v1.3.39 (Loris + outside feedback): teaser photo 4:3 by default; lowercase 16px link with soft underline and arrow nudge on hover; widget Style tab 'Photo and spacing' with responsive photo shape and sliders for space above/below heading, below photo, below 'latest tour', below title, above/below link (CSS variables via Elementor selectors; shortcode uses inline defaults).

## 1.3.40 (2026-12-09)
- `includes/layout.php`: Tour book → Tour pages: widths (text 640 px, wide 850 px for mosaics/maps/profiles), side space per device (24/24/20), story line height, profile and map heights, page layout of tours (default Elementor Full Width so the global footer shows; one-click apply to existing tours), back link text/address, 301 redirect /tourbook → /tour-book/. All values are CSS variables printed in `<head>`.
- `includes/seo.php`: automatic title, one meta description (manual override in tour details), Open Graph/Twitter tags, JSON-LD (Person + WebSite on the home page; BlogPosting + BreadcrumbList on reports), noindex for previews/password reports/`/tours/` archive/thin peak pages, sitemap tidy-up. Silent when Yoast/Rank Math/SEOPress/AIOSEO/SEO Framework is active. `share.php` no longer prints tags.
- Race reports: activity `race`. Related tours and back link in the Pager widget.
- Speed: hero image sized to the text column and loaded first, Leaflet CSS non-blocking, scripts deferred, `assets/tourbook.min.css` (build: `python3 tools/minify-css.py tourbook/assets/tourbook.css tourbook/assets/tourbook.min.css` before zipping).
- Tests: `tests/security-checks.php` (3 environment-only failures, same as before) and `tests/seo-checks.py` (needs `tests/seo-fixtures.php` loaded in a local WordPress).

## 1.3.41 (2026-12-09)
- `includes/privacy.php` (Tour book → Privacy): cleaning of all photos already in the media library (also homepage photos, every size and the unscaled original; Imagick, else lossless plain-PHP cleaning of JPEG/PNG/WebP), GPX clean-up (public files rewritten, old full-route files deleted after their points are kept privately), private places (radius cut-out from map, GPX and markers for all activities), peak pages and tours archive off by default (302 to the overview, out of the sitemap, summit names plain text), name check that holds a tour as draft until confirmed.
- Tour book → Tour pages: one date format, wording of the turned back / cut short badge.
- Test: `tests/privacy-checks.php` (local WordPress, needs three small fixture images).

## 1.3.42 (2026-12-09)
- **WebP photos** (`includes/media.php`): new JPEG/HEIC uploads are stored as WebP. Largest copy capped at 3000 px on the long edge (lightbox links to it), responsive WebP sizes below. PNG stays PNG. Falls back to the original file if the server can't write WebP.
- Tour book → Tour pages → Photos: WebP on/off, max long edge (default 3000), quality (default 88).
- EXIF/GPS is still stripped from every file.
- Tour book → Privacy: "Also convert to WebP" tick converts existing library photos and rewrites links in page content and Elementor data. Back up first; converting replaces the old JPEG files.
- Not rewritten: serialized options/theme mods and `_elementor_page_settings`.
- Test: `tests/webp-checks.php`.

Photo acknowledgement (v1.3.44): the public list `GET /wp-json/tourbook/v1/photo-ids` is gone. The phone asks
`GET /wp-json/tourbook/v1/photo-ack?ids=<12-hex>,...` (max 40, ids are random and only visible in the private repo) and gets
`{ack:{id: git blob SHA-1 of the imported file}}` for imported ones only, so nobody can list or count the site's photos. The
app removes a file from the inbox only when id and fingerprint both match, with an ordinary commit (no force-push). Photos
imported by older versions get their fingerprint recorded on the next import run (option `tourbook_inbox_sha`). Update the
plugin and the debrief app together: the new app does not empty the inbox against the old plugin.

## Safety disclaimer and dated conditions (v1.3.45)
- Every tour report (ski tours, trail runs, races, future ones) shows one line, "Recorded route, not a route recommendation. Conditions change.", in small muted text (about 5:1 contrast, no box). Built in `tourbook_disclaimer()` (`includes/render.php`), printed once per tour per request, not stored in the post content. Text can be changed with the `tourbook_disclaimer_text` filter.
- Placement: directly above the GPX button (`tourbook_part_gpx()`, used by the GPX widget and the non-Elementor layout). When the tour has no public GPX it comes straight after the route information (route widget); the facts widget is a safety net if the route widget was removed from a custom template.
- Facts block: "Avalanche danger on <date>" and "Conditions on <date>" use the tour date; the note names the SLF bulletin of that day and keeps the links to whiterisk.ch / slf.ch for the current bulletin.
- Changelog: 1.3.45 adds the above. Follows 1.3.44 (photo acknowledgement, PR 32).

## Multi-day trips (v1.3.46, Open PR)
- A multi-day trip is an ordinary tour with `date_end` and stages (`_tb_stages` public numbers, stage tracks as separate private segments `_tb_segs`). Stages are never joined: per-stage distance, climb and time, one `<trkseg>` per stage in the public GPX, one map line per stage, separators in the profile.
- Header shows a date range and the number of days; a small stage table follows the route (filter `tourbook_show_stages`). New activity label *Backpacking*.
- Changelog: 1.3.46 adds the above. Follows 1.3.45. Check: `php tourbook-wp/tests/multiday-checks.php`.

## Supplementary training in multi-day trips (v1.3.47, Open PR)
- A stage flagged `sup` in the debrief (e.g. an evening run in a cycling week) is not part of the route, GPX, profile or headline numbers. Its numbers are kept in `_tb_stages`; the stage table lists it marked and totals the supplementary activities per sport. Its track is not stored in WordPress.
