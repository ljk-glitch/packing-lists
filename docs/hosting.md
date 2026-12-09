# Hosting and infrastructure

**Important:** the repositories contain no server configuration. The WordPress server is operated by a third party and nothing here could be inspected. Every statement about the hosting provider and control panel, DNS, certificates, backups and caching is therefore **Unverified** unless it is derived from code. Use the [checklist](#manual-verification-checklist) to confirm and fill in the blanks, then replace the "Unverified" tags in this file.

Status tags: see [README](README.md#status-legend).

## What is known

| Item | Value | Source | Status |
|---|---|---|---|
| Hosting provider | Web hosting (provider kept in the owner's private notes; type unverified) | owner | Unverified |
| Control panel | Plesk-style hosting panel | owner | Unverified |
| Main site | `https://loriskaufmann.ch`, WordPress, Elementor Pro, German admin, Classic Editor active site-wide (tours forced to block editor by the plugin) | project notes 2026-12-08 | Unverified (observed by Loris) |
| Photo site | `https://pics.loriskaufmann.ch`, WordPress, own theme | project notes | Unverified |
| Static apps | `https://ljk-glitch.github.io/packing-lists/` (GitHub Pages, branch `main`, root, `.nojekyll`) | repo | Implemented; Pages enabled by Loris (API for enabling was blocked, but repo reports `has_pages: true`) |
| Plugin install path | `wp-content/plugins/tourbook/` via "Upload Plugin" | README | Implemented |
| Search Console | Property verified and sitemap submitted | project notes 2026-12-09 | Unverified |

## Hosting provider and control panel

Unverified. To record: plan/tier, whether the site runs on shared hosting or a VPS, Plesk version, PHP handler (FPM/FastCGI), which Plesk user owns the subscription, who has access, and whether the owner has his own panel login or only WordPress admin. Whether a sync endpoint, long-running cron and outbound HTTPS are allowed is an open question.

## Domains and subdomains

| Name | Purpose | Status |
|---|---|---|
| `loriskaufmann.ch` | Main WordPress site, tour book | Unverified |
| `pics.loriskaufmann.ch` | Photo site | Unverified (same WordPress multisite? same server? separate install?) |
| `www.loriskaufmann.ch` | Expected to redirect to the apex or vice versa | Unverified |
| `ljk-glitch.github.io` | GitHub Pages (not a custom domain; no `CNAME` file in the repo) | Implemented |

The photo-upload code in the debrief app uses `https://loriskaufmann.ch` as default site URL (`avy.photoSite`).

## DNS records

Unverified. Expected set to document from the DNS zone (panel DNS, registrar or hosting provider):

| Record | Expected purpose |
|---|---|
| `A`/`AAAA` apex and `www` | web server |
| `A`/`CNAME` `pics` | photo site |
| `MX`, `SPF` (`TXT`), `DKIM`, `DMARC` | mail for the domain, if used |
| `TXT` Google site verification | Search Console (unless verified by HTML tag/other method) |
| `CAA` | optional certificate restriction |

Record the registrar, nameservers (hosting provider or registrar), TTLs and who can edit the zone. A wrong change here takes the site and mail down; keep a copy of the zone file.

## HTTPS certificates

Unverified. Typical for Plesk: Let's Encrypt via the Plesk extension with auto-renewal; check expiry for the apex, `www` and `pics`, and that HTTP redirects to HTTPS. The plugin itself requires valid HTTPS only for outbound calls (`sslverify` is true for GitHub and Nolio). The site must serve HTTPS because share previews, structured data and iOS Safari expect it.

## WordPress installation

Unverified: WordPress core version (plugin needs ≥ 6.2, tested up to 6.6), installation path, database name/host, table prefix, multisite or not, language (admin German), permalinks (the plugin registers `tours` and `peak` rewrites; "Post name" permalinks are expected), active theme, active plugins (Elementor Pro, Wordfence, Classic Editor and others to list), auto-update policy, admin accounts and 2FA.

## PHP requirements and extensions

From the code (**Implemented**):

| Requirement | Why |
|---|---|
| PHP ≥ 7.4 (declared), WordPress ≥ 6.2 | plugin header |
| `XMLReader` (libxml) | safe GPX parsing (required for tracks) |
| `mbstring` | text length/case (guarded by `function_exists`, degrades) |
| `zlib` (`gzdeflate`/`gzinflate`) | compresses the private raw track (guarded) |
| `Imagick` with WebP and EXIF/ICC handling | preferred GPS stripping and WebP; without it the plugin uses lossless pure-PHP cleaners, and WebP creation depends on `wp_image_editor_supports` (GD or Imagick with WebP) |
| `exif` extension | optional location detection (`exif_read_data`, guarded) |
| Outbound HTTPS (port 443) to `api.github.com` and `www.nolio.io` | auto import, photo inbox, Nolio totals; `wp_safe_remote_get`, no redirects, certificate check on |
| Enough `memory_limit` and `max_execution_time` for 20 MB JSON and image processing | import runs in batches (25 items / 20 s) to stay under typical limits |

Actual values on the server: Unverified (check Plesk → PHP settings).

## Elementor dependencies

Elementor (free is enough for the plugin) is optional; the live site uses **Elementor Pro** (landing page, Canvas/Full Width layouts, global footer). The plugin adds widgets (category "Tour book"), uses Elementor page layouts `elementor_header_footer` (default) or `elementor_canvas`, and reads/writes `_elementor_data` and `_elementor_page_settings`. Version compatibility is Unverified: Elementor could not be installed in the cloud test environment; widgets were tested against a stub. After Elementor updates, test the tour page, overview and the editor.

## Server-side caching

Unverified: Plesk "nginx caching"/"Speed Kit", a WordPress cache plugin (none known), Elementor CSS cache, Cloudflare or other CDN (none known), security-plugin caching. The plugin sets no page cache headers except `no-store` on the photo REST endpoint. Consequences to check: whether published/updated tours and the overview show changes immediately and whether cache is cleared after settings changes (the Settings page tells users to clear their cache plugin).

## Scheduled tasks and WP-cron

The plugin relies on WP-cron events (see [tourbook-plugin.md](tourbook-plugin.md#hooks-and-scheduled-jobs)): daily import, hourly photo inbox, daily Nolio refresh, single events for track resync and image checks. WP-cron only fires on page loads. Unverified: whether `DISABLE_WP_CRON` is set and a real Plesk "Scheduled Tasks" cron calls `wp-cron.php` (recommended: every 5-15 minutes, e.g. `php /path/to/wp-cron.php` or a `curl` of `https://loriskaufmann.ch/wp-cron.php?doing_wp_cron`). Without any visitor or cron, imports silently do not run; the Settings page shows the last import result and time.

## Redirects

- `/tourbook` → `/tour-book/` **301** by the plugin (`layout.php`, editable in Tour book → Tour pages). **Implemented.** Server-level redirects (`.htaccess`, Plesk) are Unverified.
- `/tours/`, `/tours/page/*`, `/tours/feed*`, `/peak/*` → overview **302** while the archive/peak pages are switched off (default). **Implemented.**
- `www` ↔ apex and HTTP → HTTPS redirects: Unverified.
- The page `/tour-book/` is an Elementor page that Loris created (overview design applied by Settings → Overview page); it is content in the database, not code.

## Backup configuration

Not in the repositories. Roadmap asks for "automated backups + restore tests" (**Planned**). To verify: Plesk Backup Manager schedule and retention, offsite copy, backup of both files (`wp-content/uploads`, plugins) and the database, a WordPress backup plugin, and when a restore was last tested. The tour data is also recoverable from `app-data` (debrief records) but **not** the written reports, photos and Elementor layouts, which exist only in WordPress. Back up before using "convert existing photos to WebP" (it replaces files).

## Deployment procedures

| Target | Procedure |
|---|---|
| Static apps | Merge a PR to `main` → GitHub Pages publishes (usually within a few minutes). Bump the app's service-worker cache name on every change. Loris must explicitly OK merges. |
| Plugin | Build `tourbook.zip` from `tourbook-wp/tourbook/` (minify CSS first), upload via Plugins → Add New → Upload (replace existing), activate, check Tour book → Settings. The zip is git-ignored and kept in project files. Details: [runbook.md](runbook.md#release-and-install-the-plugin). |
| Elementor templates | Import the JSON from Settings download links; "put back" restores the previous overview layout. |
| `wp-config.php` secrets | Edit by hand through Plesk File Manager or SFTP. |

No staging site, no CI/CD, no automated deployment exists. Unverified whether a staging copy exists on the host.

## Manual verification checklist

Fill in and date each item, then update this file. "Why" says what breaks if it is wrong.

- [ ] Hosting plan type (shared/VPS), PHP version and handler, `memory_limit`, `max_execution_time`, `upload_max_filesize`, `post_max_size`. Why: import and photo processing limits.
- [ ] PHP extensions: XMLReader, mbstring, zlib, Imagick (+WebP), exif, GD WebP. Why: GPX, privacy cleaning, WebP.
- [ ] Outbound HTTPS to `api.github.com` and `www.nolio.io` allowed (no firewall block). Why: auto import, photos, season stats. Test: Tour book → Settings → "Check now".
- [ ] `wp-cron` runs on schedule (real cron or enough traffic). Why: all imports.
- [ ] DNS zone export saved; registrar and nameservers noted.
- [ ] Certificates valid and auto-renewing for apex, `www`, `pics`; HTTP→HTTPS redirect.
- [ ] Redirects: `/tourbook` → `/tour-book/` returns 301; `www`/apex consistent.
- [ ] Page cache/CDN: which exists, how to purge.
- [ ] Backups: schedule, retention, offsite copy, last restore test date.
- [ ] WordPress and plugin versions, auto-updates policy, security plugin settings, admin accounts, 2FA enabled for every admin.
- [ ] `wp-config.php`: are `TOURBOOK_GITHUB_TOKEN` / `TOURBOOK_NOLIO_TOKEN` set (preferred) or are tokens stored in the database options; file permissions; `DISALLOW_FILE_EDIT`.
- [ ] Other sites on the same account (see [shared hosting risks](security.md#shared-hosting-risks)).
- [ ] Who else has Plesk/SFTP/database access.
- [ ] `pics.loriskaufmann.ch`: same server? same WordPress? separate backup?
- [ ] Canonical tag present in tour page source; `wp-sitemap.xml` reachable and listed in Search Console.
- [ ] Visitor analytics (Independent Analytics): confirm it is active, the retention setting is twelve months, IP anonymisation/cookie behaviour matches the Datenschutz page, and who can see the dashboard.
- [ ] The plugin on the server really is 1.3.43 (Plugins list) and matches the repository.
