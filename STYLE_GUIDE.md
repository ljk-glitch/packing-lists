# Style guide (Tour Book)

Single place for exact styling values. **Status: first version, to be expanded** after the cycling PR; the design principles stay in [docs/design-system.md](docs/design-system.md). Values live in code in `tourbook-wp/tourbook/assets/tourbook-tokens.css` (tokens) and `tourbook.css`; change them there, then update this file.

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
| Multi-day stage table | Roboto 14 px (scales down to 11 px with the table width), headings and totals 700, date column News Cycle 11 px 400 | Confirmed (Loris's table and message) |
| Stats numbers | scale 14 to 32 px, bold (unchanged) | Existing design |
| Links | colour inherits, underlined | Existing |

## How to settle the Unresolved values

In Elementor, select the original Text Editor widget: Style tab, Typography (line height, letter spacing, paragraph spacing under Advanced / Style), and for the heading sections the Advanced tab margin and padding. Send those numbers; this file and the CSS are then updated.
