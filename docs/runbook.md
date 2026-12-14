# Runbook

Start with [OPERATIONS.md](OPERATIONS.md). For upgrade and recovery details see [stabilization.md](stabilization.md); confirm the current deployment in [CURRENT_STATE.md](CURRENT_STATE.md). Keep real secrets, backups and evidence packages off the static host.

Step-by-step procedures. Status tags: see [README](README.md#status-legend). Anything that touches the live server is performed by Loris (Claude has no WordPress, Plesk or DNS access).

## Change process (all code)

1. Branch from `main`, make the change, **update the matching document in `docs/` and `CHANGELOG.md` in the same PR** (project rule). Keep `AGENTS.md` short, link instead of copying.
2. For an app: bump the app's service-worker cache name (`<app>-vN`).
3. For the plugin: bump the version in `tourbook.php` (header + `TOURBOOK_VERSION`) and `readme.txt` (Stable tag), run the tests that apply, rebuild CSS and zip (below). **Lint every PHP file in the final zip** (unzip it, `php -l` on each file) after the last edit: a syntax error blanks the whole site.
4. Open a PR. Merging a PR (deploys the static apps) needs Loris's explicit go-ahead.
5. After an approved update, close old tabs and open each app online. Confirm the active worker, app version and data first, then restart offline. Keep the original browser stores intact.

## Release and install the plugin

```sh
cd tourbook-wp
python3 tools/minify-css.py tourbook/assets/tourbook.css tourbook/assets/tourbook.min.css
V=$(sed -n "s/^ \* Version: *//p" tourbook/tourbook.php); rm -f tourbook-$V.zip && zip -rq tourbook-$V.zip tourbook -x '*.DS_Store'   # the folder inside stays `tourbook`
```

1. WordPress admin → **take and verify a full backup first** as described in [the candidate notes](stabilization.md#upgrade-and-rollback).
2. Plugins → Add New Plugin → Upload Plugin → choose `tourbook-<version>.zip` → "Replace current with uploaded".
3. Check Plugins list shows the new version; open Tour book → Settings (the last import result and error line), Tour pages, Search (SEO), Privacy.
4. Open one published tour on a phone and the overview page. Clear any page cache.
5. Check **Search Console → URL inspection** if SEO output changed.
6. Keep a copy of the zip in the project files as `tourbook-wp/tourbook-<version>.zip` (git-ignored). **Always name the version** in the file name and in the hand-off message; never hand over an unversioned zip.

Pair updates: the debrief app and the plugin (1.3.44 and later) use `photo-ack`; update the plugin when the app's photo protocol changes and vice versa. If PR numbers touch the plugin version or `tourbook.zip`, the later merge keeps the higher version and rebuilds the zip.

## Check the imports are working

- Tour book → Settings: shows token source, last run time, created/updated counts, last error; "Check now" runs it.
- Cron not running (Unverified): add a real cron (see [hosting.md](hosting.md#scheduled-tasks-and-wp-cron)).
- Test with a synthetic tour: use the JSON in [data-formats.md](data-formats.md#5-synthetic-import-example) via Tour book → Import debriefs, then delete the draft **and** note that its id is stored in `tourbook_seen`.

## Rotate tokens

GitHub sync token (phone):
1. GitHub → Settings → Developer settings → Fine-grained tokens → Generate: repository `ljk-glitch/app-data` only, Contents **Read and write**, expiry 90 days.
2. On each phone open `/sync/` → paste the new token → "Save and connect".
3. Verify a private read and write and receipt from a second updated client before retiring the previous token.

GitHub plugin token (server):
1. Generate a **separate** fine-grained token, `app-data` only, Contents **Read-only**.
2. Put it in `wp-config.php` as `define('TOURBOOK_GITHUB_TOKEN','…');` (above the "stop editing" line), or in Tour book → Settings if you cannot edit the file.
3. Use Check now and verify the expected draft and settings before retiring the previous token.

Nolio:
1. Create a new PAT with `real:read` only. Replace it in the debrief app (Data → Nolio) and in `wp-config.php` (`TOURBOOK_NOLIO_TOKEN`) or Settings.
2. Verify read access in each affected client and then revoke the previous PAT.

The handover reports rotation of Nolio and sync credentials on 9 December 2026. Confirm current settings and actual expiry with the owner. No dates in this document prove that the next change happened.

For routine rotation, verify the hardened client first. Replace and test before retiring a working credential. Schedule each change before the actual expiry or the six-month review, whichever comes first. For suspected exposure, revoke promptly, isolate affected clients, review access and copies, and replace only on verified builds.

## Back up and restore

- Back up each device, including offline drafts, history, tombstones, recordings and pending files. A Debrief JSON export contains active tours only.
- [Restore in isolation](stabilization.md#restore-a-debrief). An older file can lose to a newer edit or deletion on reconnect. Verify a deliberate recovery by ID on a second updated device.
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
- Apps: `node tests/schema.test.js`, `node tests/browser.test.js`, `node tests/browser-extra.test.js` (Playwright Chromium, `exiftool`), see [../tests/README.md](../tests/README.md). Plugin: `php tourbook-wp/tests/photo-ack-checks.php`, `wp-handoff-checks.php`. Results and gaps: [../security-audit/TEST-RESULTS.md](../security-audit/TEST-RESULTS.md).
- Documentation check: the synthetic example in `data-formats.md` was verified by running `tourbook_debrief_public()` with stubs; re-run if the allowlist changes.

## Tour report widget in an existing Elementor layout

merged (plugin 1.3.49). Write the report in the normal WordPress editor of the tour (intro paragraph, text, photos, galleries). Then show it in Elementor:

1. Export the existing layout, back up the database and uploads and verify the restore. On a staging copy preserve the original text and photos, add the replacement alongside them and compare before deciding whether to remove any old widget.
2. Search the widget panel for *Tour report* (category Tour book) and drag it in. Keep the section content width at 640 px.
3. Style tab: leave empty for the built-in look (News Cycle 18 px, 15 px on phones, captions 14 px) or change typography, colour, width, spacing. Switch *wide images* on to let Gutenberg "wide" images use 850 px.
4. Update; reload the live page and check phone width.
5. For all new tours: do the same in the saved template (Templates, the one picked in Tour book → Settings). Tours without the widget keep working as before.

Since 1.3.54 the *Tour report* widget shows only what is written in the editor; the tour photos are placed with the *Tour photos* widget (kept below the report in the built-in design). Old empty `tb-photos` gallery placeholders in existing tours render nothing in the report widget.

## Shared typography in Elementor

merged (plugin 1.3.56). The plugin does not write into Elementor's site settings. Two ways to use the shared sizes:

1. **CSS class (nothing to configure):** select a widget → Advanced → CSS Classes → type one of `tb-t-xs`, `tb-t-s`, `tb-t-m`, `tb-t-l`, `tb-t-xl`, `tb-t-xxl` (size), `tb-t-text` (News Cycle 400), `tb-t-head` (Roboto 700), or `tb-t-date` (XS, News Cycle, capitals: for the day label "DAY 03 · 17.06.2026"). Phones get the mobile value automatically (L = 15 px, XXL = 28 px). Typography set in the widget's own Style tab still wins.
2. **Global Fonts (optional):** Elementor menu → Site Settings → Global Fonts → Custom Fonts → add XS 11, S 14, M 16, L 18 (phone 15), XL 24, XXL 32 (phone 28), family News Cycle (Roboto for XL/XXL), weight 400/700. Then pick them in any widget's Typography globe icon. The values are copies; the plugin's source of truth is `assets/tourbook-tokens.css`.

In the tour editor (Gutenberg) the block sidebar → Typography shows the same six sizes.

## Clean tour page (merged, plugin 1.3.63)

A tour page must start with the logo: no theme header or menu, no second title, no date, no theme space above.

- **Automatic for new tours** (created after installing 1.3.60). Nothing to configure. Existing tours and other pages are not touched; an old tour gets the clean page in Tour book → All tours: column **Page**, link *use clean page* (or select tours, bulk action *Use clean page*), or the **Clean page** checkbox in the Tour details box of the tour (then Update); *use old page* undoes it.
- **If a theme element still shows** on a new tour: Inspect the element, note its class or id and add it to the `body.tb-clean :is(...)` rule in `assets/tourbook.css` (then rebuild the CSS). Theme and Elementor Pro header settings are not readable from here (Unverified).
- Tours without Elementor use the plugin template `templates/tour-clean.php`; Elementor-built tours use their page layout (Tour book → Tour pages) and the CSS hides the theme header.

## Block patterns for reports (plugin 1.3.80)

The plugin registers the patterns itself: in a tour's editor open the inserter (+) → Patterns → category *Tour Book*: *Intro*, *Stage*, *Section*, *Image*, *Wide image*, *Gallery, 2 columns*, *Gallery, 3 columns*, *Quote or note*. This is the route to use; they update with the plugin, existing tours are not changed.

Your own saved patterns (*stage*, *section*) are separate copies in the database and do not change by themselves. Either stop using them and use the plugin's, or replace them: delete the old ones (Patterns → Manage patterns, the list of "my patterns") and import the JSON files `tourbook-pattern-<name>-1.3.80.json` (Manage patterns → import from JSON; the label in the German admin may be *Aus JSON importieren*, **Unverified**). Posts already written with the old patterns keep their content.

## Writing a report: hybrid Gutenberg and Elementor workflow (merged, 1.3.63)

1. **Write in Gutenberg** (the tour's normal editor): the new tour starts with one empty stage (add the intro later in Elementor). Add more stages with the block inserter → Patterns → *Tour Book – Stage*. Narrative paragraphs, photos and galleries can be added, moved and deleted freely.
2. **Day label:** a paragraph with the *Day label* style (Styles panel), the class `tb-date`, or the XS size; all look the same.
3. **Sizes** XS to XXL are the same in the block sidebar (Typography) and as Elementor CSS classes `tb-t-xs` ... `tb-t-xxl`; see [../STYLE_GUIDE.md](../STYLE_GUIDE.md).
4. **Elementor is optional:** use it only for advanced gallery arrangements and final visual tweaks. The *Tour report* widget shows the Gutenberg text with the same typography; Elementor saves never overwrite the Gutenberg content.
5. **One editor at a time.** The WordPress editor saves the text (post content), Elementor saves the layout (its own data); each tab works from the copy it loaded. With both open, a later save or autosave from the older tab can overwrite what the other saved. Rule: finish in one editor, press Update, close that tab, then open the other (or reload it) before continuing. The plugin already stops an Elementor save from replacing the written text (since 1.3.49), but not a stale block-editor tab from replacing text, and not a stale Elementor tab from replacing the layout. WordPress's "someone is editing" lock does not warn when it is the same user in two tabs, so the plugin cannot cheaply detect this (**Planned** only if it keeps happening: a notice when the tour was saved by the other editor after this tab loaded).

## Tour editor: cannot type, or the canvas is tiny (merged, plugin 1.3.72)

1. Collapse the *Tour details* box (since 1.3.70 it starts collapsed): its panel can take most of the editor height, and the console or a small window leave almost no canvas.
2. The plugin version is in the title of that box. A red-flag badge in the bottom-left corner appears only if the editor script did not run or a lock was found; add `&tbdebug=1` to the editor address to always show the check.
3. Angie (Elementor AI) hooks into the block editor and logs errors. On 2026-12-13 typing in an old tour's editor worked again after Angie was deactivated, at the same time as the Tour details box was collapsed (1.3.70): the cause is one of the two, **Unverified** which. If typing fails, deactivate Angie as a test.
4. Tour book → Tour pages → *Tour editor extras* off gives the plain WordPress editor in tours.

Clean page on an old Elementor tour (plugin 1.3.75): turning it on also makes sure the title shows (a *Tour header* widget with the title switched on, or a title-only section added after the logo; the old layout is kept and restored by *use old page* if you did not edit the layout meanwhile). Test: `php tourbook-wp/tests/clean-page-checks.php`.

Adjusting spacing yourself in Elementor (fallback): edit the tour with Elementor, click a section's six-dot handle, Layout/Advanced tab: *Padding* (top/bottom) and *Margin* of the section; the logo and title section should be 17/16/0/16 px (since plugin 1.3.83 new tours have logo and title block in this one section; older tours may have two sections: logo 17/16/0/16 and title 16/12/16/12); the same dialog has *Height* (should be Default). A fixed height or a Spacer/empty widget above the logo makes the gap. **Elementor layout overview** in the Tour details box lists these values for every section, to compare Andorra with a good tour (plugin 1.3.76).

Why an old tour can look different from a new one (plugin 1.3.77): a new tour has the Elementor page layout (Tour book → Tour pages) as its page template; an old tour may have none, and the theme's single-post template (Single Posts in the editor sidebar, *Template*) then adds its own header, title, date and spacing. *Use clean page* sets the same Elementor template on such a tour; *use old page* puts the old value back. You can also pick the template yourself: block editor sidebar → Template (or Elementor → page settings → Layout: *Elementor Full Width*).

Topo line colour of the tour title (plugin 1.3.82, merged; installed by Loris 14 Dec 2026, owner-reported): Tour book → Tour pages → *Topo line colour of the tour title*, one colour picker per activity (defaults shown next to it; a colour equal to its default is not stored). It applies to every tour of that activity, there is no per-tour colour. Test: `php tourbook-wp/tests/clean-title-checks.php`.

## Re-import a tour that was deleted in WordPress

The automatic import skips every debrief id listed in the option `tourbook_seen`, so a deleted tour does not come back by itself. Steps (Implemented, `import.php`):

1. In the debrief app: Data → Export backup (`.json`). For a ride-only file untick the peak register.
2. In WordPress: Tour book → Import debriefs, upload that file. The import fills a new draft from the record.
3. Photos are not part of the backup; add them again from the inbox or the media library.

## Debrief app stuck on an old version

The Data tab shows *App version: debrief-vN* (same as the cache name in `debrief/sw.js`). If it is older than the latest release: on a Mac use Cmd+Option+R in Safari (reload without cache). On iPhone close the bookmark tab and open it again online. **Never clear Safari website data**: tours are stored there and would be lost. An old version that syncs can overwrite newer fields: since `debrief-v34` on an equal `updated` timestamp the copy with more data wins, but fields an old version drops can still be lost on a device that never updated. Which device ran an old version on 2026-12-14 is unidentified.

## Debugging the live site

Never dismiss a user-reported bug solely because the source code looks correct or the existing tests pass. Attempt to reproduce the actual user experience first.

Claude has no access to WordPress, Plesk or the live pages (AGENTS.md rule 10). What to ask Loris for, in this order: (1) the plugin version (Tour book → Start here, or the title of the Tour details box); (2) a screenshot of the problem; (3) the *Elementor layout overview* in the Tour details box of the tour and of a good tour; (4) the browser console (Safari: Develop → Show JavaScript Console) and, for the editor, `&tbdebug=1` on the editor address; (5) the Apache error log (Plesk: Websites & Domains → Logs). Only then change code; say plainly what is verified and what is a guess.
