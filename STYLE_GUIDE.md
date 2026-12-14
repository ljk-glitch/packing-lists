# Style guide (Tour Book)

Single place for exact styling values. **Status: expanded in plugin 1.3.63 (merged); only values read from code or confirmed by Loris, no new styling decisions;** the design principles stay in [docs/design-system.md](docs/design-system.md). Values live in code in `tourbook-wp/tourbook/assets/tourbook-tokens.css` (tokens) and `tourbook.css`; change them there, then update this file.

Legend: **Confirmed** = read from Loris's Elementor panel or from the plugin's saved template. **Measured** = derived from screenshots (assumes a 2x display, 3024 px = 1512 CSS px); close, not exact. **Unresolved** = not known; needs a value from Loris's Elementor (Typography panel of the widget or Inspect in the browser). The live site cannot be read from here.

Status of the match with the original Elementor reports (plugin 1.3.58, merged, **untested in real Elementor**).

## Fonts and tokens

| Token | Value | Status |
|---|---|---|
| `--tb-font-text` | News Cycle 400, bundled | Confirmed (Loris's narrative font) |
| `--tb-font-head` | Roboto (bundled variable font listed first, so weights 500 and 700 exist) | Confirmed family; the first-in-stack bundling is new in 1.3.58 |
| `--tb-fs-xs / s / m / l / xl / xxl` | 11 / 14 / 16 / 18 (15 phone) / 24 / 32 (28 phone) px | Confirmed (Loris's scale) |
| `--tb-w-narrow`, `--tb-w-wide` | 640 px, 850 px | Confirmed |

## Narrative (Tour report widget, tour editor)

| Property | Value | Status |
|---|---|---|
| Font | News Cycle 400, 18 px, 15 px on phones | Confirmed |
| Width | width of the parent column (Style tab: 640 / 850 px / custom) | Confirmed (Loris: width and wrapping correct in 1.3.57) |
| Line height | 1.75 (31.5 px at 18 px) | Measured: about 31 px in the screenshot, Loris: "approximately 32 px"; **Measured live (Safari inspector, Pizzo Lucendro, old Elementor layout, 2026-12-14): line height 1.75, set by the plugin rule `.single-tour .elementor-widget-text-editor p {line-height:var(--tb-lh,1.75) !important}` in `tourbook.min.css`**. Elementor itself sets none. Settled for this layout |
| Paragraph spacing | 0.6 em (10.8 px at 18 px) | Measured live on the old Elementor layout: bottom margin **10 px** (Elementor rule `p{margin-block-end:10px}` in `post-125.css`), top margin 18 px, no padding. The 18 px is 1 em: the browser's default paragraph margin, which nothing overrides (inferred from the absence of any rule in the inspector, **Unverified**). The plugin's own 0.6 em (10.8 px) applies to the Tour report widget and the block editor, not to this layout. Open only if Loris wants the widget to use 10 px |
| Spacing set in the editor | always wins: block gap, per-block margin and padding override the defaults above (the plugin sets only the bottom paragraph margin; photo and gallery defaults are zero-specificity) | Implemented in 1.3.59 |
| Letter spacing, colour | inherited from Elementor kit, colour #3a3a3a | Colour as in the saved template; the widget sets no letter spacing (`post-125.css`); kit or theme value **Unresolved** |

## Section headings (stage headings)

| Property | Value | Status |
|---|---|---|
| Font | Roboto 700, 24 px, lowercase, centred, line height 1.2 | Confirmed (Loris's table). **Measured live on the old Elementor layout** (Safari inspector, `the day`, 2026-12-14): Roboto 24 px 700, `rgb(58,58,58)`, **line height 1** (Elementor `frontend.min.css`, so the plugin's 1.2 differs), margin 0, padding 0, box 688 x 24 px, **letter spacing -0.32 px** |
| Letter spacing | -0.32 px live = `-0.02rem` | The theme (`ipsum`) sets `h2{letter-spacing:-0.02rem}` (and h1 -0.02rem, h3 -0.01rem) in its global styles, read from the page source of 2026-12-14; neither the plugin nor Elementor sets it. Whether the plugin's report widget and the editor should copy it is **Open: Loris decides** |
| Space before / after | 60 px before, 37 px before the narrative | Measured from the original (about 84 and 67 px centre to centre); `post-125.css` sets 16 / 12 / 16 / 12 px padding on every section and 24 px Roboto 700 `#3a3a3a` centred on the heading; the 60 / 37 px does **not** come from this file (probably the kit's widget spacing or the theme): **Unresolved** |
| With a day label above | no space between label and heading beyond 10 px (grouped) | Measured |

## Day label (date above a stage heading)

How to write it in the editor: a centred paragraph with the class `tb-date`, or a paragraph with the XS size preset (both get the look below).

| Property | Value | Status |
|---|---|---|
| Font | Roboto 500, 11 px, uppercase, letter spacing 2 px, line height 1.4 | **Confirmed**: read from the original Elementor Heading widget's Typography panel (Roboto, size 11, weight 500, uppercase, line height 1.4 em, letter spacing 2 px) |
| Colour | decided: kit grey `#6B6B6B` (Loris, 2026-12-14); plugin 1.3.80 uses `#6B6B6B` for the day label and captions (merged); other muted greys stay `#6e6e6e` | **Confirmed** decision, **Planned** change |
| Space | 60 px above, 10 px below | Measured |

News Cycle is not used for the day label: the original heading used Roboto.

## Other elements

| Element | Value | Status |
|---|---|---|
| Image captions | News Cycle 400, 14 px, centred, colour rgba(58,58,58,.7) | Confirmed (Loris), colour from code. The original page has custom CSS on its photos widget: News Cycle 14 px, 400, line height 1.5, letter spacing 0, colour `#666` (`post-125.css`, a rule). Differs from the plugin colour and line height: **Open: Loris decides** |
| Tour facts and conditions | Roboto 16 px, semibold (unchanged) | Confirmed (Loris: keep original) |
| Multi-day stage overview (day list, plugin 1.3.74, merged) | Replaces the stage table: mockup A chosen by Loris. Day number Roboto 26 px 700, km Roboto 22 px 700 (20 px on phones), climb / time / high point and the evening-run line in the mono caps of the header strip (11 px, 10 px), date 11 px | Confirmed layout (mockup A); the sizes are from the mockup, not yet re-confirmed |
| Stats numbers | scale 14 to 32 px, bold (unchanged) | Existing design |
| Links | colour inherits, underlined | Existing |

## Size presets XS to XXL (Gutenberg and Elementor)

| Preset | Size | Gutenberg (slug / class) | Elementor (CSS class on the widget) | Status |
|---|---|---|---|---|
| XS | 11 px | `xs` / `has-xs-font-size` | `tb-t-xs` | Confirmed sizes. **Observed by Loris on the live site, plugin 1.3.79 (2026-12-14): there is no XS in the Gutenberg size picker; it lists S to XXL only.** Not fixed. The plugin does register XS (`includes/typography.php`), so the picker is probably not showing the plugin's list at all: S, M, L, XL, XXL are also the labels of WordPress's own default sizes. That is a guess, **Unverified**. Workaround: the *Day label* block style or the class `tb-date` (block), `tb-t-xs` (Elementor). Whether to fix the plugin is Loris's decision |
| S | 14 px | `s` | `tb-t-s` | Confirmed |
| M | 16 px | `m` | `tb-t-m` | Confirmed |
| L | 18 px, 15 px on phones (max 767 px) | `l` | `tb-t-l` | Confirmed |
| XL | 24 px | `xl` | `tb-t-xl` | Confirmed |
| XXL | 32 px, 28 px on phones | `xxl` | `tb-t-xxl` | Confirmed |

WordPress's own default sizes are hidden in tour editors. Typography set on a widget in Elementor's panel wins over the class.

## Stage pattern ("Tour Book – Stage", plugin 1.3.63, merged)

Unsynced block pattern and the starting content of NEW tours. Order and spacing (Loris's acceptance criteria 2 and 3):

| Block | Spacing / style | Status |
|---|---|---|
| Spacer | 25 px: the only extra separation between stages (the day label's own 60 px above stays) | Confirmed by Loris (25 px); not duplicated elsewhere |
| Day label paragraph | class `tb-date` (look above), centred, block margin-bottom 0 px (0 px gap to the title) | Confirmed 0 px gap |
| Section title (h2) | centred, block margin-top -5 px | Confirmed -5 px |
| Narrative paragraph | News Cycle 18/15, 0.6 em below | as Narrative |

Day label look can also come from the paragraph style *Day label* (`is-style-tb-date`) or the XS size preset. In a new tour the date and title are empty placeholders and are not shown on the page if unused.

## Layout and widths

| Item | Value | Status |
|---|---|---|
| Text column | 640 px (`--tb-w-narrow`, option *Text column*) | Confirmed |
| Wide column | 850 px (`--tb-w-wide`; Gutenberg "wide" images in the report widget when *wide images* is on, capped at viewport - 24 px) | Confirmed |
| Side padding | 24 px desktop, 24 tablet (max 1024), 20 phone (max 767), options in Tour book → Tour pages | Implemented defaults |
| Page background | white / kit colour `8eb6b9d` for Elementor tours | From the saved template |
| Clean page (new tours) | starts with the logo (130 px wide); theme header, title, date, space above hidden | Implemented 1.3.60, **unverified** on the live theme |

## Photography, galleries, captions

| Item | Value | Status |
|---|---|---|
| Image centring | figures and galleries centred in the column; wide images centred on the 850 px column | Implemented, not re-checked visually in 1.3.60 |
| Spacing | figures and galleries 1.8 em above and below (zero-specificity top, so block gap and editor spacing win) | Implemented |
| Gallery gap | 10 px (`--tb-gap`); mosaic 1 column up to 600 px | Implemented |
| Captions | News Cycle 400, 14 px, centred, rgba(58,58,58,.7) | Confirmed | (font confirmed again by Loris 2026-12-14: captions use the same font as the narrative, News Cycle). In the code: `tourbook.css` sets `font:400 var(--tb-fs-s)/1.35 var(--tb-font-text)` (News Cycle 14 px) on gallery and Elementor gallery captions and in the Tour report widget, and `tourbook-editor.css` in the editor. Not covered by a caption rule (**Unverified**, not rendered): a single image block's caption on a page that uses the clean template without the report widget; it may inherit the theme's figcaption font. Settled by Loris 2026-12-14: colour `#6B6B6B` (kit grey), line height 1.35 |
| Elementor galleries | columns 1 / 2 / 3 / 4; 4 or more become 2 on phones | Implemented |

## Colours

Text and headings #3a3a3a (51 uses); muted grey #6e6e6e (day label, 18 uses); winter blue #1b5fcf, summer red #d2352b, turned-back orange #f2a33a (badges, `tourbook.css` `:root`); further link/accent greys in the file. Status: from code, no palette decision recorded. **Unresolved:** whether #b4532a and #2f5d9e (9 uses each) are intended accents.

## Breakpoints

Tablet max 1024 px; phone max 767 px (type scale, padding, profile and map heights); small phone 600 / 520 / 420 px for galleries, stats and cards; 700 px min for two-column elements. **Inconsistency:** three different phone limits (767, 600, 420) are used for different components.

## Editor consistency (Gutenberg, Elementor preview, published page)

The editor stylesheet `tourbook-editor.css` and the report widget rules in `tourbook.css` repeat the same values (they must change together). The tokens file is the shared source for fonts and sizes. Spacing set in the editor always wins. Visual agreement of the three views is **Unverified** (no WordPress available to Claude); Loris's acceptance test is the check.

## Backward compatibility

Existing Elementor-based reports keep working: the Tour report widget and all `tb-t-*` classes are optional; tours without the widget are untouched; the clean page applies only to tours created from 1.3.60 on (meta `_tb_clean`); the day label rules still apply to `tb-date` and XS paragraphs of older reports.

## Implementation map

| What | Where |
|---|---|
| Tokens, size classes | `tourbook-wp/tourbook/assets/tourbook-tokens.css` |
| Front end and report widget rules | `assets/tourbook.css` (rebuild `tourbook.min.css`) |
| Tour editor look | `assets/tourbook-editor.css`, loaded by `includes/typography.php` (also defines the six presets) |
| Stage pattern, clean page, Day label style | `includes/clean-page.php`, `templates/tour-clean.php`, `assets/tourbook-blocks.js` |
| Elementor widgets | `includes/elementor-widgets.php` |

## Known inconsistencies and open points

1. XS preset in the Gutenberg picker: cause unknown (see presets).
2. Phone breakpoints differ per component.
3. Elementor "Full Width" layout shows the theme header; the clean-page CSS hides it by common selectors only.
4. Heading margin 60/37 px vs -5 px in the pattern: intentional (pattern only), existing reports keep 60/37 with a 0 px title gap.
5. The Unresolved items in the tables above.

## Loris's own block patterns (source of truth for the Gutenberg workflow, 2026-12-14)

Source: `patterns-export.zip` from Loris's WordPress editor (two unsynced patterns, `stage` and `section`). **Confirmed by Loris as the values to use.** Read from the exported block markup, not from a rendered page.

| Part | Loris's pattern |
|---|---|
| Separation | spacer block 25 px at the top |
| Wrapper | four nested constrained groups, block gap 0 |
| Day label (`stage` only) | paragraph, class `tb-date`, centred, inline font size 11 px, all four margins 0; text `DAY 01 · dd.mm.yyyy` |
| Title | a **paragraph** (not a heading block), centred, `<strong>`, inline font size 24 px, padding top and bottom 0 (the `section` pattern uses the same with the text "the day") |
| Under the title | spacer block 5 px |
| Narrative | plain paragraph (no inline values), placeholder text "text" |

Differences from what the plugin ships (read from `includes/clean-page.php` and `tourbook.css`; the rendering is **Unverified**, not seen in a browser):
1. **Title element.** The plugin's *Tour Book – Stage* pattern uses an `h2` heading block (Roboto 700 via the heading styles, margin-top -5 px). Loris's title is a bold paragraph: it renders in the narrative font (News Cycle) and with the narrative line height (`.tb-report p` gets 1.75, so a 24 px title has a 42 px line). It is also not a heading for search engines and screen readers.
2. **Space between day label and title / under the title.** The plugin uses a -5 px title margin; Loris uses 0 margins and a 5 px spacer under the title.
3. **Day label size** is set inline (11 px) in Loris's pattern; the plugin takes 11 px from the class.
4. **No `section` pattern** (title without day label) in the plugin.
5. Day label colour: `#6B6B6B` since 1.3.80 (merged).

**Decided 2026-12-14 and built in plugin 1.3.80** (tests with stubs and a Chromium layout check of the markup with the plugin CSS; not run in a real WordPress or editor, **Unverified**): the title becomes a real `h2` heading; day label and title have margins 0, the title has line height 1.75 (the same 42 px line as the bold paragraph, so the measured positions 25 / 44 / 107 px are identical); a 5 px spacer under the title; one group with block gap 0 replaces the four nested groups. A heading follows the site rule (Roboto 700 24 px, lowercase, centred), so the title now renders in Roboto and lowercase instead of News Cycle as typed; the theme's `h2` letter spacing (-0.32 px) still applies. The plugin registers *Tour Book – Stage* and *Tour Book – Section*; new tours start from the stage pattern. Day label and caption colour are now `#6B6B6B` (Loris, kit grey).

## Tour title block (plugin 1.3.82, merged, approved by Loris 2026-12-14; not yet installed)

| Item | Value | Status |
|---|---|---|
| Topo line colour, summer / winter | `#b4532a` / `#2f5d9e` at 18 % opacity | existing, unchanged |
| Topo line colour, rides (`activity` ride) | `#848482` (battleship grey) at 18 % opacity | decided by Loris 2026-12-14, hex chosen by Claude as the standard battleship grey, accepted by Loris on approving 1.3.82 |
| Facts strip lines (top, bottom, dividers) and its small TYPE/DATE/PLAN labels | plugin 1.3.86 | follow the topo line colour of the tour's activity (same setting, same override); before: fixed orange or blue by season | **settled** (Loris 2026-12-14: lines the same colour as the topo lines; the small labels already used the same variable, so they follow too) |
| Topo line colour per activity | changeable for each activity type in Tour book → Tour pages (colour picker, default shown); defaults: ski `#2f5d9e`, rides `#848482`, all others `#b4532a`; no per-tour override | requested by Loris 2026-12-14; stored in option `tourbook_design` key `topo` (only changed colours), CSS `body .tb-title.tb-act-<activity>` |
| Title block height | min-height 2.1 em on the h1 (two lines at line height 1.05: 92 px desktop, 71 px mobile), content centred vertically, padding 30/22 px | decided by Loris 2026-12-14 (one-line titles as high as Pizzo Lucendro's two lines); the tour book overview title is excluded |

## Read from the original page (`post-125.css`, Pizzo Lucendro, 2026-12-14)

Source: the Elementor CSS file of the tour page, pasted by Loris. These are **rules**, not browser-computed values, and the file is the old Elementor layout, not the Tour report widget.

| Element | Rule |
|---|---|
| Intro text | News Cycle 700, 21 px (16 px up to 767 px), centred, `#3a3a3a`  — built-in design for new tours pre-loads a text window with this class plus editable Typography News Cycle 21 / 16 px bold (1.3.92, like Pizzo Lucendro; line height and muted grey from the class, not editable); the Subtitle stays small |
<!-- Measured by Loris on Pizzo Lucendro (Safari inspector, 2026-12-14): intro text 30.45 px (21 px widget size × 1.45), News Cycle 700, line height 53.29 px (= 1.75 × 30.45; the 1.75 story rule applies, NOT 1.45), colour #3A3A3A at 58 % opacity, margins 1 em, centred. The 1.3.92 design widget reproduces this (tests/intro.test.js). Mobile: 16 px × 1.15 = 18.4 px is derived from the CSS, not measured. -->
| Narrative text | News Cycle 400, 18 px (15 px up to 767 px), left, `#3a3a3a`; `p{margin-block-end:10px}`; no line height, no letter spacing |
| Section headings | Roboto 700, 24 px, centred, `#3a3a3a` |
| Section padding | 16 / 12 / 16 / 12 px (top, right, bottom, left); logo section 17 / 16 / 0 / 16 px; margins 0 |
| Column widths | 640 px (text), 800 px (one section), 850 px (photos), 540 px (one column) |
| Photo mosaic columns | 3 columns (2 up to 767 px) and 1 (2 up to 1024 px, 1 up to 767 px) |
| Captions | News Cycle 400, 14 px, line height 1.5, letter spacing 0, `#666` (custom CSS on the photos widget) |

## Read from the Elementor kit (`post-3.css`) and the footer template (`post-331.css`)

Rules as pasted by Loris on 2026-12-14, not computed values.

| Item | Rule |
|---|---|
| Kit colours | primary `#111111`, secondary `#6B6B6B`, text `#3A3A3A`, accent `#111111`, `#C733D5` (id 1f74ca1), `#FFFFFF` (id 8eb6b9d, page background) |
| Kit fonts | primary Roboto 600, secondary Roboto Slab 400, text Roboto 400, accent Roboto 500 |
| Letter spacing, line height | the kit sets **none**: so the narrative line height and letter spacing do not come from Elementor; they come from the theme (`ipsum`) or the browser default (**Unresolved**, needs a computed value) |
| Widget spacing | `.elementor-widget:not(:last-child){margin-block-end:20px}`, `--widgets-spacing:20px` |
| Boxed width | 1140 px (1024 px up to 1024, 767 px up to 767) |
| `post-331.css` | the site footer text ("Impressum und Datenschutz"): Roboto Condensed 400, 11 px, centred, kit secondary `#6B6B6B`, link hover kit accent, white background. Not tour styling |

The 20 px widget gap plus the 16 px section padding explain part, not all, of the measured 60 / 37 px around headings; the rest is **Unresolved**.

## Report elements and patterns (plugin 1.3.80 audit, from the code only)

Gutenberg patterns exist only for Gutenberg; the Elementor equivalent is the *Tour report* widget (shows the same blocks, same CSS) or the `tb-t-*` classes. Nothing below was seen in a real editor or on the live site.

| Element | Pattern (1.3.80) | Gutenberg editor | Elementor (Tour report widget) | Published page (own template) | Gap or decision |
|---|---|---|---|---|---|
| Stage: day label, title, narrative | *Tour Book – Stage* | styled in `tourbook-editor.css` | `.tb-rep` rules | `.tb-report` rules | none known |
| Section title only | *Tour Book – Section* | same | same | same | none known |
| Narrative paragraph | plain paragraph | 18 px / 1.75 | inherits widget size | size from page, 1.75 | own template size not set by the plugin: **Unverified** |
| Single image, centred, caption | *Tour Book – Image* | yes | yes (figure 1.8 em) | figure 1.8 em since 1.3.80 (was 1.5) | |
| Wide image | *Tour Book – Wide image* | alignwide | needs the widget's wide option | `.alignwide` rule added in 1.3.80 | |
| Gallery 2 / 3 columns | *Tour Book – Gallery, 2 / 3 columns* (empty `tb-photos` gallery: shows the tour photos if left empty, images added replace it) | core gallery | yes | gap 10 px, 1.8 em | empty gallery shows the tour photos, images added replace them: **confirmed by Loris** |
| Captions | inside image / gallery | News Cycle 14, `#6B6B6B`, line height 1.35 | same | same | **settled** (Loris 2026-12-14: 1.35 stays, original page had 1.5) |
| Quote or note | *Tour Book – Quote or note* | editor rule | widget rule | `.tb-report` rule added in 1.3.80 (same values as the widget) | |
| Lists | no pattern (core list block) | styled by the theme in the editor | widget rule | `.tb-report` rule added in 1.3.80 | |
| Intro paragraph (`tb-intro`) | *Tour Book – Intro* (1.3.80) | 20 px bold 700, line height 1.45, 16 px up to 767 px | same | same since 1.3.80 (was a scaling size in muted colour; colour now inherited as in the widget) | **settled** (Loris: 20 px, scaling to 16 px on phones); the old Elementor page still has its own 21 px / 16 px |
| Stats strip, map, profile, facts, stage list | none: generated from the debrief data by widgets or the template | | widgets | template | not content, no pattern needed |

## Unresolved values (still needed, as of plugin 1.3.79)

No styling decision is taken in this file.

| Value | Status | Needed |
|---|---|---|
| Narrative line height | **settled**: 1.75 from the plugin (`--tb-lh`), measured live | nothing |
| Letter spacing | none in `post-125.css` or `post-3.css`, so none is set by Elementor (settled: no Elementor value to copy) | computed value only if it looks wrong |
| Heading space 60 / 37 px | probably explained, **Unverified** (the heading itself has margin 0 and padding 0, measured): heading to text 20 px widget gap + 18 px paragraph top margin = 38 px (measured about 37); before a heading about 10 + 20 + 16 + 16 = 62 px (measured about 60) | computed margins of a heading only if the numbers matter |
| Day label colour | **settled**: kit grey `#6B6B6B`, in plugin 1.3.80 (merged) | nothing |
| XS preset missing in the Gutenberg picker | confirmed missing on 1.3.79 (Loris); **decided: keep the workaround** (`tb-date` / *Day label* style / `tb-t-xs`), no investigation | nothing |
| Plugin's report widget spacing 0.6 em (10.8 px) vs 10 px on the old layout; caption colour and line height | differences found, no decision | Loris decides |

## How to settle the Unresolved values

In Elementor, select the original Text Editor widget: Style tab, Typography (line height, letter spacing, paragraph spacing under Advanced / Style), and for the heading sections the Advanced tab margin and padding. Send those numbers; this file and the CSS are then updated.
