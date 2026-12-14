# Design system

Follow the final 1.3.80 decisions in [STYLE_GUIDE.md](../STYLE_GUIDE.md) where older spacing examples differ. The widget paragraph rule remains 0.6 em. Use the Day label block style when Gutenberg omits XS. This candidate leaves the guide unchanged.

The look of the tour book. Source of truth is the code (`tourbook-wp/tourbook/assets/tourbook.css`, `includes/layout.php`, `includes/elementor.php`); the editable values live in Tour book → Tour pages. Status tags: see [README](README.md#status-legend).

## Principles (owner's rules)

Minimalist editorial personal mountain journal, not an athlete portfolio or dashboard. Lowercase headings, analogue-looking photography, subtle topographic contour lines, muted blue accents. **No** navigation bar, **no** Instagram feed, minimal global footer. Avoid heavy animation, dashboards, many filters and high-maintenance features. Prefer editable widget/settings values over code changes.

## Typography (Implemented)

| Use | Font | Size / weight |
|---|---|---|
| Tour title (T3 style) | Space Grotesk, bundled (`assets/fonts`, SIL OFL, latin subset, loaded as "Tourbook Grotesk", no Google request) | 34 px, 300 with 700 for the bold line, tight line height 1.05 |
| **Shared tokens (merged, 1.3.56)** | `assets/tourbook-tokens.css` defines `--tb-fs-xs/s/m/l/xl/xxl` = 11 / 14 / 16 / 18 (15 on phones) / 24 / 32 (28 on phones) px, `--tb-font-text` (News Cycle), `--tb-font-head` (Roboto), `--tb-w-narrow` 640 px, `--tb-w-wide` 850 px. Fonts bundled (News Cycle 400/700, Roboto variable, latin, SIL OFL, no Google request). Used by the front end, the Elementor widgets and the tour editor; scoped to tour pages, Tour book widgets and the tour editor | see below |
| Narrative in a new standalone report and the default report widget | News Cycle | 18 px, 15 px on phones, weight 400, line height 1.75. Day label 11 px with line height 1.4. Preserve legacy widget settings. |
| Tour facts and conditions (widget) | Roboto (unchanged) | 16 px, semibold, as before |
| Image captions | News Cycle | S: 14 px, 400 (was Roboto 13) |
| Multi-day stage table | Roboto | 14 px, 400 on wide screens, scaling down to 11 px with the table width so it fits a phone without scrolling (sideways scroll only as a fallback); headings and totals 700; the date column News Cycle 11 px 400 |
| Dates and metadata | News Cycle | XS: 11 px, 400; class `tb-t-date` on an Elementor widget (the day label is the owner's own heading) |
| Stats numbers | unchanged (scaling 14-32 px, bold) | not in the shared scale |
| Headings in tour design | Roboto (site/Elementor global) | 24 px, 700, centred, lowercase |
| Report text (*Tour report* widget) | News Cycle, bundled (`assets/fonts`, SIL OFL, latin subset, no Google request), 640 px column | 18 px (15 px on phones), line height 1.6; headings 24 px lowercase centred; captions 14 px |
| Intro line | Roboto | 20 px bold (16 px on phones), centred, muted |
| Body and facts | Roboto | 16 px |
| Strip, legends, labels | System monospace stack (`ui-monospace`, SF Mono, Menlo, Roboto Mono) | small caps-style legend cells |
| Cards | Space Grotesk titles split at " + " into bold/light lines | 1.2 em |

Gutenberg: the tour editor offers presets XS, S, M, L, XL, XXL (classes `has-xs-font-size` ... `has-xxl-font-size`, sizes from the tokens), the narrative is shown at L, 640 px wide, wide images 850 px; manual sizes stay possible. Elementor: add a class from `tb-t-xs`, `tb-t-s`, `tb-t-m`, `tb-t-l`, `tb-t-xl`, `tb-t-xxl`, `tb-t-text`, `tb-t-head`, `tb-t-date` (Advanced → CSS Classes) or set typography on the widget as before; the kit's own Global Fonts are not changed by the plugin (steps in [runbook.md](runbook.md#shared-typography-in-elementor)).

Story line height is a setting (default 1.75). Roboto itself is provided by the WordPress/Elementor site, not by the plugin (**Unverified** how it is loaded).

Exact values with their status (confirmed / measured / unresolved): [../STYLE_GUIDE.md](../STYLE_GUIDE.md).

## Colour (Implemented)

| Token | Value | Use |
|---|---|---|
| Ink | `#3a3a3a` (title `#2b2b2b`) | text |
| Muted / line / soft | 58% / 14% / 5% of the current text colour | secondary text, rules, fills |
| `--tb-winter` | `#1b5fcf` (title rule `#2f5d9e`) | winter (ski) accent, muted blue |
| `--tb-summer` | `#d2352b` (title rule `#b4532a`) | summer accent |
| `--tb-turned` | `#f2a33a` | turned-back badge |
| Page background | `#FFFFFF` on the overview; Elementor kit global colour `8eb6b9d` elsewhere | |
| Avalanche danger | official SLF colours, levels 1-5 | danger chip |

Adjust with the CSS custom properties `--tb-winter`, `--tb-summer`, `--tb-gap`, `--tb-radius` (default pill radius 999px) in Additional CSS.

## Widths, spacing, heights (Implemented, defaults of `tourbook_design_defaults()`)

| Setting | Default |
|---|---|
| Text, hero photo, stats, footer width | 640 px |
| Photo mosaics, maps, elevation profiles | 850 px |
| Side padding desktop / tablet (≤1024) / phone (≤767) | 24 / 24 / 20 px |
| Elementor section padding copied from the landing page | 16 px / 12 px |
| Story line height | 1.75 |
| Elevation profile height desktop / phone | 260 / 240 px |
| Route map height desktop / phone | 460 / 340 px |
| Mosaic gap | 10 px; row height 160 px (105 px on phones) |
| Date format | `j M Y` |

The owner's phone target (body 16-17 px, line height about 1.6, padding 16-20 px) is a roadmap priority; the shipped default line height is 1.75 and editable.

## Responsive behaviour (Implemented)

Boxed layout: content width is `min(configured width, viewport − 2 × padding)`. Breakpoints in the CSS: 420, 520, 600, 700, 767 (phone) and 1024 (tablet) px. Mosaic is masonry in reading order: 1 to 4 columns (responsive control), 2 by default and 1 on phones. Lightbox with swipe, arrows, Esc. Hover captions fall back to the lightbox on touch (`hover: none`). Maps load lazily. Print stylesheet exists. Animation is minimal and respects `prefers-reduced-motion`. Page layout of tours: Elementor Full Width (so the global footer shows) by default, Canvas optional.

## Components

Title with contour lines in the season colour (shape seeded by post id) · legend strip TYPE / DATE / SUMMIT(S) / PLAN (and GRADE when set) · cards (photo, title, legend line) · mosaic gallery · route map with elevation profile (summits labelled) · facts list (conditions, gear, fuelling) · one-line safety disclaimer (released in 1.3.45, see [tourbook-plugin.md](tourbook-plugin.md#mountain-safety-disclaimer)) · older/newer cells · related tours · quiet pill links. Widgets and their controls: [tourbook-plugin.md](tourbook-plugin.md#elementor-widgets-category-tour-book).

## Credits

| Item | Credit / licence |
|---|---|
| Space Grotesk | SIL Open Font License (`assets/fonts/OFL.txt`) |
| News Cycle | SIL Open Font License (Google Fonts distribution; licence text for bundled fonts in `assets/fonts/OFL.txt`) |
| Leaflet 1.9.4 | BSD-2-Clause (`vendor/leaflet/LICENSE.txt`) |
| Map tiles | © swisstopo (Switzerland); OpenTopoMap, © OpenStreetMap contributors, SRTM (elsewhere); attribution is rendered on every map |
| Peak data in the debrief app | swisstopo swissNAMES3D; OpenStreetMap via Overpass (ODbL) |
| **Photography** | **PLACEHOLDER (owner to fill in):** photographer name(s), analogue film/camera if it should be credited, and licence/reuse terms. Not known from the repositories; nothing was assumed. |
