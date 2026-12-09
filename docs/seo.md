# SEO

Implementation details of the plugin's SEO module are in [tourbook-plugin.md](tourbook-plugin.md#seo-social-previews-canonical-urls-sitemap); this file records the setup and validation state. Status tags: see [README](README.md#status-legend).

## Setup (as reported by the owner, 2026-12-09)

| Item | State |
|---|---|
| Google Search Console property | Set up and verified by the owner (Reported) |
| Sitemap submission | WordPress core sitemap (`/wp-sitemap.xml`, filtered by the plugin) submitted; Search Console accepted it **successfully** (Reported) |
| Tours indexed | Goal of the SEO priority; index coverage is checked in Search Console (no figures recorded here) |
| Other SEO plugins | None assumed; the module stays silent if Yoast, Rank Math, SEOPress, AIOSEO or SEO Framework is active |

## What the code does (Implemented, plugin 1.3.45; SEO module unchanged since 1.3.40/1.3.43)

Automatic title and one meta description per report (~150 chars, manual `seo_desc` wins), Open Graph/Twitter tags, JSON-LD, `noindex` for drafts, previews, password-protected reports, the archive and thin peak pages (fewer than 2 tours), sitemap tidy-up, WordPress core canonical tags (no own canonical tag), 301 `/tourbook` → `/tour-book/`. Home page and overview descriptions are set by the owner in Elementor Custom Code, not by the plugin.

## Structured data validation (Reported by the owner, 2026-12-09)

| Validator | Types found | Result |
|---|---|---|
| Google Rich Results Test | Article, BreadcrumbList | zero errors, zero warnings |
| Schema.org validator | WebSite, Person, BlogPosting | zero errors, zero warnings |

Profile photo, Instagram, pics site and club (`LC Uster`) are present in the Person data. The test URLs and screenshots are not stored in the repositories.

## Lighthouse baselines, 9 December 2026

**PLACEHOLDER: values were not available when this was written; owner to fill in.** Do not estimate.

| Page | Device | Performance | Accessibility | Best practices | SEO | LCP | CLS | Notes |
|---|---|---|---|---|---|---|---|---|
| Home | mobile | _tbd_ | _tbd_ | _tbd_ | _tbd_ | _tbd_ | _tbd_ | |
| Overview `/tour-book/` | mobile | _tbd_ | _tbd_ | _tbd_ | _tbd_ | _tbd_ | _tbd_ | |
| A published tour | mobile | _tbd_ | _tbd_ | _tbd_ | _tbd_ | _tbd_ | _tbd_ | |
| A published tour | desktop | _tbd_ | _tbd_ | _tbd_ | _tbd_ | _tbd_ | _tbd_ | |

Record the Lighthouse version, test URL, throttling preset and whether the page cache was warm. Re-measure after each plugin release (the baseline should state which plugin version it was taken on).

## Maintenance

Re-run both structured-data validators and check Search Console coverage and sitemap status after each release that touches `seo.php`, `render.php` or the layout. Related performance work (WebP, deferred scripts, lazy maps) is listed in [tourbook-plugin.md](tourbook-plugin.md#caching-and-performance).
