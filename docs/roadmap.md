# Roadmap

Ideas and priorities from the owner (2026-12-09). Everything here is **Planned** unless marked otherwise; see the other documents for what exists. Goal: a long-term independent archive of the owner's life as trail/ultra runner and mountain enthusiast with minimal admin effort. Status tags: see [README](README.md#status-legend).

| # | Priority | State |
|---|---|---|
| 1 | **Mobile pass** (Instagram in-app browser): body 16-17 px, line height ~1.6, padding 16-20 px, consistent spacing, readable labels, mosaic/map interaction, swipe lightbox, no horizontal overflow | Planned; swipe lightbox and responsive settings exist ([design-system.md](design-system.md)) |
| 2 | **SEO** | Done per owner ([seo.md](seo.md)); Lighthouse baselines recorded 9 Dec 2026 (owner-reported) |
| 3 | **Race reports** (race type fields, results link, homepage links, races in archive/map but not counted as ski tours or summits; first report a 50K race) | Partly implemented: activity `race` with category, result, outcome, results link (1.3.40). Remaining: homepage race-results link, archive/map treatment, first report |
| 4 | **Instagram/Strava**: Instagram for discovery, Strava for data (links only, no Strava data in the site), site as archive; story links, highlights, report links, generated share graphics 1080×1350 and 1080×1920, UTM tags | Planned |
| 5 | **Performance, security, maintenance**: WebP and lazy loading (WebP done in 1.3.42), Core Web Vitals, automated backups with restore tests, 2FA, updates, minimal read-only credentials, reliable EXIF strip (done), tour data exportable independent of WordPress/Elementor | Mixed; backups and export are Planned |
| 6 | Credential rotation every six months | Routine in place: done 9 Dec 2026, next about 9 Jun 2027; manual, not automated ([security.md](security.md#7c-credential-rotation-routine)) |
| 7 | Mountain-safety disclaimer | **Implemented** (plugin 1.3.45) |
| 8 | Debrief security hardening | **Implemented** (PR 32); open items are the accepted risks in [../security-audit/SECURITY-LIMITATIONS.md](../security-audit/SECURITY-LIMITATIONS.md), e.g. a separate origin per app |

- **Accessibility improvement (idea, not done):** the lowest Lighthouse score on 9 Dec 2026 is Accessibility on the homepage (88; tour book 94, a tour page 90). Investigate the audit findings and fix them. Planned only.

- **Activity type "cycling" is missing (Planned, 14 Dec 2026):** the tour activity type list has no cycling entry. Which list is meant (debrief app, plugin activity field, or both) was not specified; the planned cycling work (rides from Nolio) should clarify and add it.

## Later ideas

- Newsletter "notes from the mountains" (occasional, consent and unsubscribe required).
- Archive: season navigation, filters, all-time statistics, unique summits and repeats, season comparisons, map of all tours.
- Annual yearbook review.

Superseded: Plausible/Umami analytics (Independent Analytics is used instead, [privacy.md](privacy.md)).
Out of scope by design: navigation bar, Instagram feed, complex dashboards, many filters, heavy animation.
