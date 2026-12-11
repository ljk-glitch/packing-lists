# Changelog

Newest first. Update in the same PR as every change (project rule). Plugin history before 2026-12-09 is in `tourbook-wp/README.md`.

## 2026-12-11

- **Readable multi-day stage table (Open PR)**: plugin 1.3.55. The stage overview text (dates, stage names, numbers) was 10.5 px; now 14 px (13 px on phones), column headings 12 px (11 px), the supplementary note 13 px (12 px). Layout unchanged, letter spacing slightly tighter so it still fits.

- **Photos only in Elementor, text-only block layout (Open PR)**: plugin 1.3.54. Yes, galleries are still added in Elementor with the *Tour photos* widget (the built-in design keeps it below the report). New tours with the Elementor design start with only the intro and report paragraphs (no empty `tb-photos` gallery placeholders); without Elementor the block layout keeps its galleries as before. The *Tour report* widget no longer fills empty `tb-photos` galleries with the tour photos (no duplicates next to the *Tour photos* widget). Existing tours keep their saved content unchanged.

- **Free writing in the tour editor (Open PR)**: plugin 1.3.53. Reported: no new paragraphs, no inserting or dragging blocks. The code has no `template_lock`, `contentOnly` or block `lock` of its own (checked: post type, default layout, importer, editor filters), so the cause on the live site is **Unverified** (a lock saved in a tour, or another plugin or the theme). Defensive fix: the *Tour* post type sets `template_lock` to false, the block editor settings for tours force `templateLock` off, and a one-time step removes `lock` / `templateLock` attributes from saved tour content (option `tourbook_unlocked_1`). Auto-generated tour information is not in the block content (Elementor widgets show it), so nothing needs protecting there.

- **Rule: always name versions (Open PR)**: plugin zips are built as `tourbook-<version>.zip` (runbook, `tourbook-wp/README.md`, CLAUDE.md rule 10); hand-off messages state the version. No unversioned `tourbook.zip` any more.

- **Elementor no longer overwrites the report; repair of bloated tours (Open PR)**: plugin 1.3.52 (1.3.50 had a PHP syntax error in `elementor-widgets.php` that blanked the whole site, a quote in a hint text added after the last lint; fixed here, every PHP file of the zip linted. 1.3.49 has no syntax error). Likely cause of a blank site after 1.3.49 (**Unverified**, no error log yet): each save of a tour in Elementor copied the page, including the previous copy, into `post_content`, so it doubled per save and could exhaust PHP memory wherever tours are read. 1.3.52 repairs this once at start (SQL, before any tour is loaded): Elementor-built tours whose content is not block markup (a real report always is) get the empty block layout back, copied pages in their revisions are deleted, and the *Tour report* widget only renders block markup, so it never shows header or facts again. The 1.3.51 repair looked for Elementor class names, which the copy did not contain, and missed it. Elementor copies the rendered page into `post_content` whenever an Elementor-built tour is saved, which replaced the block-editor report and made the *Tour report* widget show the whole page inside itself (seen on a draft). Saves from the Elementor editor now keep a tour's existing content, and the widget ignores content that contains a copied Elementor page. A tour already saved with the old version has lost its block content: restore it from the tour's revisions (Edit tour → Revisions). Untested with real Elementor (**Unverified**).

- **Tour report widget (Open PR)**: plugin 1.3.49. New Elementor widget *Tour report (block editor)* renders the tour's block-editor content inside the Elementor design: paragraphs, headings, images, captions, galleries, quotes, lists, links. Built-in look News Cycle (bundled, no Google request) 18 px / 15 px on phones, 640 px, captions 14 px, optional 850 px wide images; typography, colours, width and spacing are configurable in the Style tab. The built-in design for new tours uses it in place of the intro text widget, "the day" text and the photos widget; existing tours and saved templates are unchanged. Nothing changed in maps, stats, GPX or import. Plain-PHP tests pass; the WordPress-based tests and Elementor rendering were not run (**Unverified**). Instructions: runbook.

## 2026-12-10

- **Races in the Nolio browser (Open PR)**: debrief `debrief-v25`. Nolio keeps races as *competitions* (`real/competitions/`), a separate collection from workouts, so they never appeared in *Fill from Nolio*. The historical browser now also reads `real/competitions/` (one extra request per period), lists them labelled "Race" with a *Race* type filter, and picking one (single debrief or stage) loads it from the competition endpoint (same fields incl. FIT file). Planned races without a completed result are not listed (no data to debrief). The 30-day automatic suggestions are unchanged. Test: `tests/browser-extra.test.js` block H.

- **Stats strip fits any number of stats (Open PR)**: plugin 1.3.48. With five stats (multi-day trips) the numbers ran into each other. The strip is now one equal column per stat and the numbers scale to the strip width (container query units, 14-32 px; two columns on phones). The *Tour stats* Elementor widget gets a Style tab *Size* with number and label size (responsive). No data change.

- **Supplementary training in multi-day adventures (Open PR)**: debrief `debrief-v24`, plugin 1.3.47. Each stage is primary (default) or supplementary (flag `sup`, one button per stage). Only primary stages feed the headline totals, dates, summits, map, combined GPX and elevation profile; supplementary activities keep sport, date, numbers and track in the debrief data, are totalled separately per sport and listed in the stage table. Plugin stores the numbers of supplementary stages but not their tracks. No new data model. Tests extended in `tests/schema.test.js`, `tests/browser-extra.test.js` and `tourbook-wp/tests/multiday-checks.php`.
- **Multi-day adventures (PR 39, merged 2026-12-10)**: debrief `debrief-v23`, plugin 1.3.46 (plugin zip built from `main`; installation on the live site unverified). One report for several Nolio activities: optional `stages[]` (and `dateEnd`) on the debrief record, multi-select in the historical Nolio browser, stages sortable and removable, totals/dates/days derived, already-used activities blocked. Plugin: stages imported with a public-field allowlist, every stage a separate GPS segment (no joining, per-stage distance/climb/time, one `<trkseg>` per stage in the public GPX), date range and days in the header, per-stage lines on the map, separators in the profile, small stage table, activity *Backpacking*. Existing tours need no migration. Tests: `tests/schema.test.js`, `tests/browser-extra.test.js` (block G), new `tourbook-wp/tests/multiday-checks.php`. Cycling follows in a second PR.

- Debrief `debrief-v22` (PR 37, merged): fixed the Nolio *Running* sport id (it was missing its last character), so runs and races logged as Running were classed "other": hidden by the browser's Run filter and unlabelled, and not counted as run tours in the 30-day suggestions. Regression check added to `tests/browser-extra.test.js`.

## 2026-12-09

- Debrief `debrief-v21` (PR 36, merged): historical Nolio browser in *Fill from Nolio* (seasons, months, custom range, cursor paging, type filter, name search, hide documented, pick any activity). FIT and summit lookup only for the picked activity. Automatic 30-day suggestions unchanged. Three targeted tests added to `tests/browser-extra.test.js`.
- Docs: recorded the owner-reported Lighthouse baselines (homepage 97/88/100/100, tour book 98/94/100/100, a tour page 97/90/100/100 for performance/accessibility/best practices/SEO; device mode unknown). Accessibility on the homepage (88) added to the roadmap as a future improvement.
- Credentials rotated (Nolio key, GitHub sync token) after the hardened app went live; next rotation due about 9 June 2027.
- Docs reconciled with the released state: PR 32 (security hardening, merge `3d05387`) and PR 33 (safety disclaimer, plugin 1.3.45, merge `f5aa20d`). Removed the "Open PR" notes; documented `photo-ack`, record-level merge, device-only `nolio.key`, strict sync, photo-removal retry, "Check now" and the hourly photo / daily tour import timing, the test results and the untested areas (Imagick, WebKit/iOS, HEIC, real GitHub/Nolio, Elementor). Tour import and photo import to WordPress confirmed working by the owner. Credential rotation order clarified: revoke old, deploy hardened app, only then enter new credentials.
- Released (code, for reference): PR 32 plugin 1.3.44 photo acknowledgement, PR 33 plugin 1.3.45 disclaimer.
- Docs: added `design-system.md`, `privacy.md`, `seo.md` (Lighthouse values and photography credit are placeholders), `roadmap.md`, `decisions.md`; index and CLAUDE.md updated. Reconciliation with the released PR 32 is still pending.
- Docs: documented Independent Analytics (twelve-month retention), the planned six-month credential rotation routine and the safety disclaimer (PR 33, open); removed owner-specific infrastructure and incident details so the docs suit a public repository.
- Docs: added `docs/` (architecture, plugin, debrief app, other apps, data formats, hosting, security, runbook), `CLAUDE.md` and this changelog. No code changes. Hosting facts are marked Unverified. PR 32 (security hardening) and a disclaimer PR were open/not visible at the time; differences are marked "Open PR".
- Tour book 1.3.43 and PRs 29, 30, 31 merged: widths/Full Width/race reports/SEO (1.3.40), privacy tools (1.3.41), WebP photos (1.3.42), debrief photos to tour book (1.3.43), default `sameAs` links.

## 2026-12-08

- Tour book 1.1-1.3.x: automatic GitHub import, summits, Elementor widgets, photos mosaic, security fixes 1.3.31/1.3.34, season statistics from Nolio.
- Debrief: Nolio fill (PR 23), service worker no-cache (24), Nolio key synced (25), summit detection (26-28).

## 2026-12-05

- Cloud sync to private GitHub repo for all apps (PR 8), Race Notes Dropbox backup (PR 9), app launcher `/apps/`, Gel Lab, tour book plugin 1.0 (PR 15 later).

## 2026-12-04

- Packing Lists offline app on GitHub Pages, Race Notes, Tour Debrief.
