# Tour Book WordPress plugin (1.3.92 on `main`)

[Current contract](stabilization.md) for 1.3.81 (merged). Current version, live status (1.3.92, owner-reported live 14 Dec 2026) and evidence: [CURRENT_STATE.md](CURRENT_STATE.md). Import creates drafts. Media can be reachable immediately. Manual review is required for older partial tracks, mixed activities and any individual repair of copied content.

Source: `tourbook-wp/tourbook/`. Requires WordPress 6.2+, PHP 7.4+. Elementor (Pro on the live site) is optional; without it a block layout is used. Install by uploading `tourbook.zip` (see [runbook.md](runbook.md#release-and-install-the-plugin)). Status tags: see [README](README.md#status-legend).

## Purpose and architecture

Turns the private debrief data into a public, minimalist tour journal: tour pages (stats strip, report, photo mosaic, swisstopo map, elevation profile, facts), overview page, summit register and season numbers. Design rules from Loris: content 640 px, maps/mosaics/profiles 850 px, lowercase headings, no nav bar, no Instagram feed, everything editable in widgets or settings instead of code.

All features are PHP modules loaded by `tourbook.php` in a fixed order. Data is held as WordPress post meta and options, and rendered by helper functions shared by shortcodes and Elementor widgets. There is no custom database table and no build step (only a CSS minify script).

## Files and responsibilities

| File | Responsibility |
|---|---|
| `tourbook.php` | Header (version 1.3.45), constants, loads modules, activation (flush rewrites). |
| `uninstall.php` | On delete: removes settings, stored tokens, caches, unschedules hooks. Tours, photos, peaks stay. Note: options `tourbook_design`, `tourbook_priv`, `tourbook_seo`, `tourbook_inbox_done` (photo id → attachment), `tourbook_inbox_sha` (photo id → git blob SHA for the acknowledgement), `tourbook_inbox_last` are not in its list. |
| `includes/data.php` | Activities, danger levels, field definitions (`tourbook_fields()`), tour query helper `tourbook_tours()`, season timeframes, formatting. |
| `includes/privacy.php` | Tour book → Privacy: private places, peak pages/archive switches (off by default), clean-up of existing photos/GPX, name check before publishing. |
| `includes/post-types.php` | Post type `tour`, taxonomy `tour_peak`, meta registration, block template, forced block editor. |
| `includes/gpx.php` | GPX reading/validation, private raw track, privacy cut, public GPX file, track cache. |
| `includes/photos.php` | Photo list per tour, gallery filling, EXIF/GPS check and strip, background image check. |
| `includes/media.php` | WebP conversion on upload and for existing photos. |
| `includes/admin.php` | "Tour details" meta box, field sanitising/saving, peak term fields, list columns, Start here page. |
| `includes/layout.php` | Tour book → Tour pages: widths, paddings, heights, page layout, back link, `/tourbook` redirect, related tours. |
| `includes/render.php` | Front end: assets, tour page parts, strip, cards, elevation-profile SVG, season block, register, teaser. |
| `includes/seo.php` | Titles, meta description, Open Graph/Twitter, JSON-LD, robots, sitemap filters, SEO settings. |
| `includes/share.php` | Helpers for share text (intro/facts). Tags themselves are printed by `seo.php`. |
| `includes/shortcodes.php` | Nine shortcodes. |
| `includes/import.php` | Debrief JSON reader with the public-field allowlist, manual import page, draft creation. |
| `includes/auto.php` | Automatic daily import from GitHub, Settings page, token handling, import lock. |
| `includes/photo-inbox.php` | Hourly pull of phone photos from branch `photo-inbox`, `photo-ack` acknowledgement endpoint, fingerprints in `tourbook_inbox_sha`. |
| `includes/nolio.php` | Season totals from Nolio (background cron, cached). |
| `includes/elementor.php` | Elementor integration, built-in tour/overview/teaser designs, page-settings merge, template export. |
| `includes/elementor-widgets.php` | 15 widgets. |
| `assets/tourbook.js`, `.css`, `.min.css`, `admin.js`, `elementor-editor.js` | Front-end (maps, mosaic, lightbox, filters), admin and editor scripts. Rebuild `.min.css` before zipping. |
| `assets/fonts/` | Space Grotesk 300/700 (SIL OFL, latin subset). |
| `vendor/leaflet/` | Leaflet 1.9.4, bundled (no CDN). |
| `readme.txt` | WordPress-style readme. `tourbook-wp/README.md` holds the long version history. |

## Post type, taxonomy, meta

- Post type `tour`, slug `tours` (`with_front` false), `show_in_rest`, archive `/tours/` only when switch `archive` is on (default **off**, then 302 to overview). Supports title, editor, thumbnail, excerpt, revisions, custom-fields.
- Taxonomy `tour_peak` ("Peaks", non-hierarchical). Public peak pages `/peak/<slug>` only when switch `peaks` is on (default **off**). Term meta: `_tb_height`, `_tb_region`, `_tb_extra`, `_tb_last`, `_tb_lat`, `_tb_lon`.
- Post meta is registered per field as `_tb_<key>` with one sanitizer shared by the meta box, REST, Elementor and import (`tourbook_sanitize_field`). Edit auth is per post (`edit_post`). `gpx` is never writable through REST.

Public fields (`tourbook_fields()`): `date`, `activity` (`ski`, `run`, `fastpack`, `hike`, `backpack`, `ride`, `race`), `passes`, `date_end` (last day of a multi-day trip), `subtitle`, `region`, `start`, `distance`, `vert`, `high`, `time`, `grade`, `danger`, `danger_sub`, `turned`, `badge`, `badge_text`, `goal`, `featured`, `photos` (ids), `conditions`, `gear`, `fueling`, `race_cat`, `result`, `outcome`, `race_url`, `seo_desc`, `gpx` (attachment id).

Internal meta: `_tb_raw` (private full track), `_tb_segs` (points per stage), `_tb_stages` (public stage numbers), `_tb_track` (cached stats/profile), `_tb_track_src`, `_tb_track_error`, `_tb_gpx`, `_tb_gpx_src`, `_tb_gpx_pub`, `_tb_public_gpx`, `_tb_owner`, `_tb_debrief_id`, `_tb_edited` (a person saved: import never touches it again), `_tb_peaks_src`, `_tb_photos`, `_tb_clean`, `_tb_unsafe`, `_tb_photo_warn`, `_tb_names_held`, `_tb_names_ok`, `_tb_prev_elementor`.

Options: `tourbook_auto` (GitHub settings incl. token), `tourbook_auto_etag`, `tourbook_auto_last`, `tourbook_seen`, `tourbook_import_lock`, `tourbook_inbox_done`, `tourbook_inbox_last`, `tourbook_nolio`, `tourbook_nolio_cache`, `tourbook_nolio_last`, `tourbook_design`, `tourbook_priv`, `tourbook_seo`, `tourbook_el_template`, `tourbook_editor`, `tourbook_trim_m`, `tourbook_flush_rewrite`. Transients `tourbook_*` (locks).

Admin pages (Tour book menu): Start here (`tourbook-start`), Settings (`tourbook-settings`: GitHub import, Nolio, Elementor template, overview page), Import debriefs (`tourbook-import`), Tour pages (`tourbook-design`), Search (SEO) (`tourbook-seo`), Privacy (`tourbook-privacy`). All require `manage_options`.

## Shared typography (merged, 1.3.56)

`includes/typography.php`, `assets/tourbook-tokens.css` (tokens, bundled fonts, preset and `tb-t-*` classes) and `assets/tourbook-editor.css` (narrative look in the editor). The tokens file is a dependency of the `tourbook` stylesheet and is injected into the tour editor with the editor CSS via `block_editor_settings_all` (tours only), together with the font size presets XS..XXL. Scope: tour pages (`.single-tour`), Tour book widgets and the tour editor; nothing else on the site. Details and values: [design-system.md](design-system.md). Untested in a real block editor and Elementor (**Unverified**), in particular that the presets replace WordPress's default sizes.

## Report patterns (merged, 1.3.80)

`includes/clean-page.php` registers the unsynced patterns *Tour Book – Stage / Section / Image / Wide image / Gallery, 2 / 3 columns / Quote or note* (category *Tour Book*, post type tour); `tourbook_stage_markup()` is also the starting content of new tours. Markup in `tourbook_stage_markup()` and `tourbook_element_markup()`; checked by `tests/clean-page-checks.php`. Details and the element audit: [../STYLE_GUIDE.md](../STYLE_GUIDE.md).

## Clean tour page and stage pattern (merged, 1.3.63)

`includes/clean-page.php`. **Implemented, unverified in a live WordPress.**

- New tours get post meta `_tb_clean` on first insert (`wp_insert_post`, not an update). Only these tours get body class `tb-clean`; CSS in `tourbook.css` hides common theme header/title/date selectors (`#masthead`, `.site-header`, `.elementor-location-header`, `.entry-header`, `.page-header`, `.entry-meta`, `.posted-on`, ...) and zeroes the top padding of `main`/`#content`. A theme with other class names needs its selector added to that rule. Clean tours that are not built with Elementor use `templates/tour-clean.php`; from 1.3.82 (merged, not installed) `tourbook_tour_head()` prints the tour title (h1, topo lines) there, before 1.3.82 that page had no h1.
- A clean tour that is not built with Elementor is served by `templates/tour-clean.php` via `template_include` (logo, `the_content()` which the plugin wraps with stats/route/facts, then the Elementor footer location or the theme footer).
- Elementor-built new tours keep the page layout from Tour book → Tour pages (Full Width keeps the global footer); `tb-clean` hides the theme header.
- Pattern `tourbook/stage` (unsynced, category *Tour Book*, tours only) and `tourbook_stage_markup()`; `default_content` gives new tours one empty stage (no intro line; the intro is added in Elementor). Block style *Day label* (`is-style-tb-date`) is registered by `assets/tourbook-blocks.js` on the tour editor screen only.

## Elementor widgets (category "Tour book")

Writing in the block editor and showing it in the Elementor design (merged, 1.3.49): the report is written in Gutenberg; the Elementor design shows it through the *Tour report* widget. Tours built before that keep their Elementor text widgets and are unchanged. Adding the widget to an existing tour or to the saved template: [runbook.md](runbook.md#tour-report-widget-in-an-existing-elementor-layout). Elementor itself writes the rendered page into `post_content` on every save of a built page; the plugin keeps the existing content for tours on `elementor_ajax` saves (merged, 1.3.52; a one-time SQL repair also clears pages already copied into tours, option `tourbook_copied_pages_fixed_2`; the widget renders only block markup). Untested with real Elementor (**Unverified**).

| Widget (name) | Controls |
|---|---|
| Site logo (`tourbook-logo`) | link |
| Tour header (`tourbook-header`) | image |
| Tour stats (`tourbook-stats`) | Style tab "Size": number and label size, responsive (merged, 1.3.48). Empty = automatic, numbers scale to the strip width |
| Route map and profile (`tourbook-route`) | – |
| Tour facts and conditions (`tourbook-facts`) | – |
| GPX download (`tourbook-gpx`) | label |
| Tour report (`tourbook-report`) | merged, 1.3.49. Shows the post content written in the block editor (rendered with `do_blocks`, shortcodes and image tags filtered; not `the_content`, because Elementor hooks that). Switches: intro paragraph (`tb-intro`), wide images 850 px. Style tab: typography, colour, link colour, text width, headings, captions, paragraph and photo spacing. The widget does not fill empty `tb-photos` galleries (1.3.54, merged): tour photos come from the *Tour photos* widget, images in the text are added in the block editor. Built-in look in `tourbook.css`: News Cycle (bundled), 18 px / 15 px phones, line height 1.6, paragraph spacing 20 px, headings Roboto 24 px bold, captions 14 px, width of the parent column (Style tab: 640 / 850 px preset or custom width) |
| Tour photos (`tourbook-photos`) | layout (mosaic/stack/pairs), columns (responsive 1-4), captions (off/always/hover), own gallery |
| Older / newer tour (`tourbook-pager`) | back text, back URL |
| Tour book list (`tourbook-lists`) | kind, activity, year, limit, filters |
| Tour index map (`tourbook-map`) | activity, year, height |
| Tour book title (`tourbook-book-title`) | title, rest, season, year |
| Season in numbers (`tourbook-season`) | mode, year, from, to, label, activity, whole (Nolio), labels, manual line |
| Featured tour (`tourbook-featured`) | tour, activity, label, size, more URL/label |
| Summit register (`tourbook-register`) | title, limit |
| Tour book teaser (`tourbook-teaser`) | heading, text, tour, activity, label, URL, link text, photo ratio, spacing |

Quirk: Elementor drops page settings equal to control defaults, so the "Tour details" controls use fixed defaults and the real values are merged into `_elementor_page_settings` on read (`tb_rev` marks a full save). Importing templates: `tourbook-tour-template.json`, `tourbook-overview-template.json`, `tourbook-homepage-teaser.json` (in project files `tourbook-wp/`, download links in Settings).

## Shortcodes

`[tourbook_tours activity year limit filters]`, `[tourbook_stats year]`, `[tourbook_peaks]`, `[tourbook_highlights year]`, `[tourbook_map activity year height]`, `[tourbook_season mode year from to label activity whole …]`, `[tourbook_featured id activity label intro link link_text]`, `[tourbook_register limit search title]`, `[tourbook_teaser heading text id activity label link link_text …]`.

## Hooks and scheduled jobs

| Hook | Schedule | What |
|---|---|---|
| `tourbook_auto_import` | daily (first run ~5 min after enabling) | Fetch `debrief.json`, create drafts, fill empty fields. Enabled only with Settings → enabled + token. |
| `tourbook_auto_import_more` | single, +2 min | Continue a big file (budget 25 items / 20 s per run). |
| `tourbook_photo_inbox` | hourly (+ after each import, priority 20) | Pull inbox photos. |
| `tourbook_nolio_daily` | daily | Refresh cached Nolio season totals. |
| `tourbook_nolio_refresh` | single | Refresh one timeframe in ≤25 s steps. |
| `tourbook_resync_track` | single | Rebuild public track/GPX in background (page views never parse files). |
| `tourbook_check_images` | single | Background GPS check of tour photos. |

These are WP-cron events: they run when the site gets visits unless a real server cron calls `wp-cron.php` (**Unverified**, see [hosting.md](hosting.md#scheduled-tasks-and-wp-cron)). Filters worth knowing: `tourbook_activities`, `tourbook_winter_activities`, `tourbook_force_block_editor`; REST route `GET /wp-json/tourbook/v1/photo-ack?ids=<12-hex>,…` (public, max 40 ids, answers `{ack:{id: git blob SHA-1}}` only for imported ids; the old `photo-ids` list is gone). Photos imported by older versions get their fingerprint recorded on the next import run. Update plugin and debrief app together: the app does not empty the inbox against an older plugin.

**Timing and "Check now"** (Tour book → Settings, shown when a token is set): the automatic tour import is the daily cron event; **Check now** runs the tour import immediately (ignoring the ETag) and reports "N new drafts, M drafts filled in" or the error. It does **not** run the photo inbox. Photos are pulled by the hourly `tourbook_photo_inbox` event and right after each *scheduled* daily import, and only for tours that already exist on the site (so after a new tour appears, its photos arrive within about an hour). Confirmed end to end by the owner on 2026-12-09 (tour import and photo import).

## Automatic GitHub import, drafts, publication

Implemented in `auto.php` + `import.php`. Fixed host `https://api.github.com/repos/<repo>/contents/<path>` through `wp_safe_remote_get` (HTTPS, cert check, no redirects, 20 MB cap, ETag `If-None-Match`). Repo and path pattern-checked. One import at a time (option lock, 10 min). Each new debrief id becomes a `draft` `tour` with fixed layout markup, fields from the allowlist, private track, peaks (summits reached), Elementor design if Elementor is active. Ids are remembered in `tourbook_seen`, so a binned draft is not recreated. Optional `since` date. A person saves the draft with report/photos and publishes; the name check can hold publication. **Nothing is published automatically.**

Token: constant `TOURBOOK_GITHUB_TOKEN` in `wp-config.php` wins over the DB option (preferred). Uninstall deletes the option.

## Nolio statistics, season and summit register

`nolio.php`: reads realised trainings of two sport groups (ski mountaineering `spt_FtGBUhCPwm4igvW`, trail running `spt_YprHS7jgV5vdsz0`, editable) and keeps **only totals** (sessions/days, vertical metres, km). No names, dates or places are stored or output. Runs in WP-cron, 10 s timeout, 25 s steps, max 12 cached timeframes; a page view never waits for Nolio. Token needs `real:read`.

Season block (`tourbook_season_html`): timeframe winter (1 Nov–31 May), summer (1 Jun–31 Oct), year, own range, all; counts tours, vertical, summits, highest summit; Nolio "whole season" lines or a manual line. Summit register (`tourbook_register_html`): from `tour_peak` terms with heights and earlier ascents; search and sort tabs.

## GPX parsing, validation, privacy

`gpx.php` (**Implemented**):
- Reading: `XMLReader`, no DTD, root must be `gpx`, 10 MB, 100 000 points, coordinate/elevation ranges. Public files are rewritten without timestamps.
- Private raw track: up to 20 000 points in `_tb_raw` (DB only).
- Privacy cut `tourbook_public_points`: summer activities lose the first and last `tourbook_trim_m` (default 200 m) along the track and everything within that distance of start or end; ski tours are not trimmed (Loris's rule: ski tours show the whole route). Private places (Privacy settings, radius default 500 m) are cut for all activities. If too little remains the route is not shown.
- Public GPX file exists only while the tour is published and not password-protected, with own generated file per tour (`_tb_owner`), atomic writes.
- **Multi-day trips** (Implemented in 1.3.46, merged in PR 39; supplementary training in 1.3.47, merged: stages with `sup` are not part of the route or headline numbers, only their numbers are stored and the stage table lists them marked, with totals per sport): every stage track is a separate segment (`_tb_raw` holds all points, `_tb_segs` the points per stage; every point carries its stage number as 5th value). Distance, climb (hysteresis restarts per stage) and moving time are summed per stage; the way between stages is never counted or drawn. The privacy cut keeps its existing rule for the start and end of the whole trip (summer activities only) plus the private places everywhere; stage starts/ends in between are cut only when near a private place (Loris's rule). The public GPX has one `<trkseg>` per stage, no timestamps. Map: one line per stage (alternating tone, small stage numbers); profile: dashed separators; header: date range and day count; optional small stage table (filter `tourbook_show_stages`). One entry in the archive and in the totals (the tour's totals are the stage sums). Activity label *Backpacking* (`backpack`) added; the importer defaults multi-day run/hike tours to it. Tested without WordPress in `tests/multiday-checks.php`; **not tested on a live site**.
- **Cycling and multi-day improvements** (Implemented, merged, 1.3.74, tested with the plain-php checks only, not in a real WordPress): activity `ride` ("Cycling"; label, filter button and SEO wording *Cycling*, *Bike ride*, "Cycling over <passes>"). Ride stats strip: days, distance, elevation gain, time, average speed (distance / time shown, so a time switched to elapsed in the debrief app changes it); no high point. The header strip and Facts list the passes (`_tb_passes`, editable text field *Passes crossed*; the strip names one or two, from three on the count plus a small list). The stage overview is the day list of mockup A (`tourbook_part_stages()`: day number from the calendar, bold km, climb, time, high point, supplementary stage indented under its day with its public label or sport name, total row, one training line); CSS `.tb-days`. The elevation profile sits in `.tb-pwrap`, centred like the map (a theme's figure margins can no longer shift it). Scrubbing the profile shows the matching point on the map: `data-pm` on the profile svg holds map positions only for samples within 60 m of the public route line (`tourbook_profile_map_points()`), so trimmed starts and private places are never printed; the map keeps its Leaflet instance in `el.tbMap`. Mobile stats strip: an odd last cell spans the row, which completes the divider lines.
- **Passes for every activity** (merged, 1.3.79, plain-php checks only, not in a real WordPress): the importer keeps `passes` for runs, hikes and ski tours too; their tour page shows them as a plain line "passes: A · B" under the summits (existing `tb-strip-more` style, no new styling). Rides unchanged (passes instead of summits in the stats strip). SEO keywords still use passes for rides only.
- Elevation profile and stats are cached in `_tb_track` (version `4`); summits are labelled on the profile using peak lat/lon or the nearest local high point.

## Interactive maps

Leaflet 1.9.4 bundled; tiles loaded from the visitor's browser: swisstopo `wmts.geo.admin.ch` pixelkarte (colour, grey for the index map) in Switzerland, OpenTopoMap elsewhere; attribution shown. Maps load lazily. The tour index map puts one dot per published tour at its high point (never the start). Error message if Leaflet or tiles fail.

## Photo galleries, image processing, EXIF/GPS removal

- Per-tour ordered photo list `_tb_photos`; first photo becomes the featured image if none. Empty `tb-photos` galleries are filled at render time; mosaic (masonry, reading order), lightbox with swipe, captions off/always/hover.
- **WebP** (`media.php`): new JPEG/HEIC uploads stored as WebP, long edge ≤ 3000 px (setting), quality 88 (setting), responsive sizes; PNG stays PNG; falls back to the original if the server can't write WebP. Privacy → "also convert to WebP" converts existing photos (back up first).
- **Location removal** (`photos.php`): Imagick strip when available, else lossless plain-PHP cleaners for JPEG/PNG/WebP; fail closed (a photo that still carries a location is refused or left out with a notice). Applies to all new uploads (`strip_all` default on). Check never runs during page views.

## SEO, social previews, canonical URLs, sitemap

`seo.php` (silent when Yoast, Rank Math, SEOPress, AIOSEO or SEO Framework is active): automatic document title and one meta description (~150 chars, manual override `seo_desc`), Open Graph and Twitter tags, JSON-LD (Person + WebSite on the home page; BlogPosting + BreadcrumbList on reports), `noindex` for drafts, previews, password-protected reports, the archive and thin peak pages (< `peak_min` 2 tours), sitemap filters (published, no password; non-empty non-thin peaks). Defaults: name "Loris J. Kaufmann", job "Trail and ultra runner", club "LC Uster", `sameAs` Instagram + pics site. Loris validated Rich Results and Schema.org output live on 2026-12-09 (per project notes).

Canonical URLs: the plugin prints **no own canonical tag**; it relies on WordPress core `rel_canonical` for singular pages. **Unverified** on the live site (check page source). Sitemap: WordPress core sitemap (`/wp-sitemap.xml`), filtered as above; submitted in Search Console (per notes).

## Previous/next navigation and related tours

`tourbook_pager`: older/newer tour by date among all published tours, shown as two legend cells. `tourbook_related`: "more race reports", "other ascents of <peak>", "more in <region>" (3 each). Back link text/URL in Tour pages settings.

## Redirects

`layout.php`: 301 from `/tourbook` to `/tour-book/` (editable: `redirect`, `redirect_from`, `redirect_to`), GET/HEAD only, query string kept. When `archive`/`peaks` are off, `/tours/`, `/tours/page/*`, `/tours/feed*` and `/peak/*` redirect (302) to the overview.

## Mountain safety disclaimer

**Implemented, released in 1.3.45 (PR 33).**
- One line, "Recorded route, not a route recommendation. Conditions change.", on every tour report (ski, run, race, future types): small muted text (about 5:1 contrast), no box, built by `tourbook_disclaimer()` in `render.php`, printed once per tour per request at template/widget level, **not stored in posts**. The `tourbook_disclaimer_text` filter changes the wording.
- Placement: directly above the GPX button (`tourbook_part_gpx()`, used by the GPX widget and the non-Elementor layout). Without a public GPX it follows the route information (route widget); the facts widget is a safety net if the route widget was removed from a custom template.
- Facts block: "Avalanche danger on <date>" and "Conditions on <date>" use the tour date; the note refers to the SLF bulletin of that day and keeps links to whiterisk.ch / slf.ch for the current bulletin.
- Test status: PHP lint and the plugin test suites (see Tests); the rendered Elementor page is **not** covered by automated tests. Impressum/Datenschutz remain WordPress pages edited by hand.

## Caching and performance

Implemented: hero image sized to the text column with `fetchpriority=high`; Leaflet CSS non-blocking; scripts deferred, in footer; `tourbook.min.css`; lazy maps; WebP responsive images; track stats cached in meta (`_tb_track`, signature of raw track + trim + places + version); Nolio totals cached in an option; ETag on the GitHub fetch; locks to avoid overlapping runs; front end never parses files or calls external APIs. There is **no page cache** in the plugin. Server-side/page caching (Plesk nginx caching, a WordPress cache plugin, Elementor cache) is **Unverified**; after changing settings "clear the cache plugin, if any".

## Tests

Plugin tests in `tourbook-wp/tests/` (most need a local WordPress; `multiday-checks.php` runs with plain `php`; no CI, run by hand): `security-checks.php`, `privacy-checks.php`, `webp-checks.php`, `photo-ack-checks.php`, `wp-handoff-checks.php` (real WordPress 6.7, mocked GitHub: draft import, no duplicates, capabilities, escaping on 17 surfaces, private GPS absent from REST/sitemap/GPX of drafts, import lock, GitHub outage), `seo-checks.py` + `seo-fixtures.php`.

Recorded results of the hardening round (2026-12-09, synthetic data): security 51 pass, privacy 27 pass, webp 15 pass, wp-handoff 33 pass, photo-ack all pass, 0 failures. Earlier fixture failures were fixed in the tests, not by loosening the product. Full table with EXEC/MOCK/NOT labels: [../security-audit/TEST-RESULTS.md](../security-audit/TEST-RESULTS.md).

**Not tested, do not claim as passing:** all **Imagick** behaviour (all-format stripping, HEIC/AVIF/GIF, multi-frame images; the test server has no Imagick, everything ran on the plain-PHP cleaner for JPEG/PNG/WebP, and photos whose position cannot be removed are refused), Elementor-rendered pages, the live site, real GitHub and Nolio.
