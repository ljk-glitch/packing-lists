# Style guide (Tour Book)

Single place for exact styling values. **Status: expanded in plugin 1.3.63 (Open PR); only values read from code or confirmed by Loris, no new styling decisions;** the design principles stay in [docs/design-system.md](docs/design-system.md). Values live in code in `tourbook-wp/tourbook/assets/tourbook-tokens.css` (tokens) and `tourbook.css`; change them there, then update this file.

Legend: **Confirmed** = read from Loris's Elementor panel or from the plugin's saved template. **Measured** = derived from screenshots (assumes a 2x display, 3024 px = 1512 CSS px); close, not exact. **Unresolved** = not known; needs a value from Loris's Elementor (Typography panel of the widget or Inspect in the browser). The live site cannot be read from here.

Status of the match with the original Elementor reports (plugin 1.3.58, Open PR, **untested in real Elementor**).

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
| Line height | 1.75 (31.5 px at 18 px) | Measured: about 31 px in the screenshot, Loris: "approximately 32 px"; the original Elementor value is **Unresolved** |
| Paragraph spacing | 0.6 em (10.8 px at 18 px) | Measured (original extra gap about 11 px); **Unresolved** exact Elementor value |
| Spacing set in the editor | always wins: block gap, per-block margin and padding override the defaults above (the plugin sets only the bottom paragraph margin; photo and gallery defaults are zero-specificity) | Implemented in 1.3.59 |
| Letter spacing, colour | inherited from Elementor kit, colour #3a3a3a | Colour as in the saved template; kit letter spacing **Unresolved** |

## Section headings (stage headings)

| Property | Value | Status |
|---|---|---|
| Font | Roboto 700, 24 px, lowercase, centred, line height 1.2 | Confirmed (Loris's table); line height not read |
| Space before / after | 60 px before, 37 px before the narrative | Measured from the original (about 84 and 67 px centre to centre); **Unresolved** exact Elementor padding |
| With a day label above | no space between label and heading beyond 10 px (grouped) | Measured |

## Day label (date above a stage heading)

How to write it in the editor: a centred paragraph with the class `tb-date`, or a paragraph with the XS size preset (both get the look below).

| Property | Value | Status |
|---|---|---|
| Font | Roboto 500, 11 px, uppercase, letter spacing 2 px, line height 1.4 | **Confirmed**: read from the original Elementor Heading widget's Typography panel (Roboto, size 11, weight 500, uppercase, line height 1.4 em, letter spacing 2 px) |
| Colour | #6e6e6e | **Unresolved**: grey in the screenshot, exact value not read |
| Space | 60 px above, 10 px below | Measured |

News Cycle is not used for the day label: the original heading used Roboto.

## Other elements

| Element | Value | Status |
|---|---|---|
| Image captions | News Cycle 400, 14 px, centred, colour rgba(58,58,58,.7) | Confirmed (Loris), colour from code |
| Tour facts and conditions | Roboto 16 px, semibold (unchanged) | Confirmed (Loris: keep original) |
| Multi-day stage overview (day list, plugin 1.3.74, Open PR) | Replaces the stage table: mockup A chosen by Loris. Day number Roboto 26 px 700, km Roboto 22 px 700 (20 px on phones), climb / time / high point and the evening-run line in the mono caps of the header strip (11 px, 10 px), date 11 px | Confirmed layout (mockup A); the sizes are from the mockup, not yet re-confirmed |
| Stats numbers | scale 14 to 32 px, bold (unchanged) | Existing design |
| Links | colour inherits, underlined | Existing |

## Size presets XS to XXL (Gutenberg and Elementor)

| Preset | Size | Gutenberg (slug / class) | Elementor (CSS class on the widget) | Status |
|---|---|---|---|---|
| XS | 11 px | `xs` / `has-xs-font-size` | `tb-t-xs` | Confirmed sizes. XS in the Gutenberg picker did not show for Loris in 1.3.59; 1.3.60 adds pixel fallbacks in the editor and the *Day label* block style. **Unverified** in a real editor, cause not reproduced |
| S | 14 px | `s` | `tb-t-s` | Confirmed |
| M | 16 px | `m` | `tb-t-m` | Confirmed |
| L | 18 px, 15 px on phones (max 767 px) | `l` | `tb-t-l` | Confirmed |
| XL | 24 px | `xl` | `tb-t-xl` | Confirmed |
| XXL | 32 px, 28 px on phones | `xxl` | `tb-t-xxl` | Confirmed |

WordPress's own default sizes are hidden in tour editors. Typography set on a widget in Elementor's panel wins over the class.

## Stage pattern ("Tour Book – Stage", plugin 1.3.63, Open PR)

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
| Captions | News Cycle 400, 14 px, centred, rgba(58,58,58,.7) | Confirmed |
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

## Unresolved values (needed from Loris, as of plugin 1.3.79)

No styling decision is taken in this file. Each row needs the number from Elementor (Text Editor widget: Style tab, Typography; Advanced tab for margin and padding; Site Settings → Typography for the kit):

| Value | Currently in CSS | Needed |
|---|---|---|
| Narrative line height | 1.75 (measured) | Elementor line-height value |
| Narrative paragraph spacing | 0.6 em (measured) | Elementor paragraph spacing |
| Kit letter spacing | inherited, unread | Elementor kit letter spacing |
| Heading space before / after | 60 / 37 px (measured) | Elementor padding of the heading section |
| Day label colour | #6e6e6e (screenshot) | exact grey |
| XS preset missing in the Gutenberg picker | editor fallbacks added in 1.3.60 | screenshot of the picker on 1.3.79, cause unknown |

## How to settle the Unresolved values

In Elementor, select the original Text Editor widget: Style tab, Typography (line height, letter spacing, paragraph spacing under Advanced / Style), and for the heading sections the Advanced tab margin and padding. Send those numbers; this file and the CSS are then updated.
