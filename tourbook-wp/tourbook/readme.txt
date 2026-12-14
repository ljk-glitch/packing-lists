=== Tour Book ===
Contributors: ljk
Requires at least: 6.2
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.3.92
License: GPLv2 or later

A public tour book for ski tours, trail runs and fastpacking: tour posts, GPX map and elevation profile, peak register, season highlights and an importer for Tour Debrief exports.

== Description ==

Only send photos and Media Library routes that are safe to share by direct link, including on drafts. Use private Debrief import for full personal tracks. Review the route, trim settings, private places and all stage tracks before publishing. Existing imported routes require a separate review.

* "Tour" post type at /tours/ with public fields: date, activity, subtitle, region, start, distance, vertical, summit / high point, time, avalanche danger, turned back, conditions, GPX track.
* Tour page: stats strip, your report and gallery, route map (swisstopo in Switzerland, OpenTopoMap elsewhere), elevation profile, facts and conditions, older / newer links.
* Peaks taxonomy with height, region and earlier ascents for the peak register.
* Shortcodes: [tourbook_tours], [tourbook_stats], [tourbook_peaks], [tourbook_highlights], [tourbook_map] (tour index map).
* Automatic import: once a day reads the debrief app's cloud-sync file from a private GitHub repo (read-only token) and creates drafts for new tours, with the GPS track.
* Import debriefs: reads a Tour Debrief export and creates drafts with public fields only. Partners, group, decisions, reasons, story and lessons are dropped while reading and never stored.

Styling inherits the theme's fonts and colours. Adjust with custom properties (--tb-winter, --tb-summer, --tb-gap, --tb-radius) in Additional CSS.

== Third-party ==

Leaflet 1.9.4 (BSD-2-Clause), bundled in vendor/leaflet. Map tiles from swisstopo (wmts.geo.admin.ch) and OpenTopoMap load from those services when a tour page with a map is viewed.
