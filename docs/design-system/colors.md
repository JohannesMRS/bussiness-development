# Color System

Rule of thumb: **Lime lives on dark; black lives on light.**

## Street Poster palette

| Token | Hex | RGB | Role |
|---|---|---|---|
| Asphalt | `#0F1110` | 15 17 16 | Frame (announcement bar, header, footer), body text on light, primary button on light, dark-mode background |
| Warm White | `#F4F2EC` | 244 242 236 | Shop floor background, text on Asphalt |
| Electric Lime | `#C8F03C` | 200 240 60 | Hero stage, discount badge, primary action on dark, dark-mode accent |
| Graphite | `#2B2F2C` | 43 47 44 | Dark-mode card/surface, lines on Asphalt |
| Signal Blue | `#2F5BFF` light / `#7FA3FF` dark | 47 91 255 / 127 163 255 | **Functional only**: focus ring, links, info status |
| Destructive | `#B42318` | | Errors, remove actions (always with icon + text) |
| Success | `#28734D` | | Confirmation (always with icon + text) |

Hex values are starting points: Lime may be toned down after seeing it on real screens. Change the token, the contrast tests keep guarding the pairs.

Supporting neutrals (muted surfaces, borders, muted text) are defined in `resources/css/app.css` and verified by `DesignTokenContrastTest`.

## Contrast matrix (WCAG, measured)

| Foreground on background | Ratio | Use |
|---|---:|---|
| Asphalt on Warm White | 16.93 | Body text, primary button |
| Warm White on Asphalt | 16.93 | Header, footer |
| Asphalt on Lime | 14.43 | Hero copy, badge |
| Lime on Asphalt | 14.43 | Hero button label, Lime button on dark |
| Warm White on Graphite | 12.14 | Dark-mode cards |
| Warm White on Signal Blue | 4.62 | Text on blue (rare) |
| Signal Blue (light) on Warm White | 4.62 | Links, focus ring |
| Signal Blue (dark) on Asphalt | 7.75 | Links, focus ring in dark mode |
| **Lime on Warm White** | **1.17** | **Forbidden as text, icon or line** |

`tests/Unit/DesignTokenContrastTest.php` enforces ≥4.5:1 for every allowed pair, ≥3:1 for the focus ring in both themes, and keeps Lime-on-Warm-White flagged as forbidden.

## Usage rules
- Lime is a **filled block with Asphalt text** (badge, hero stage, button on dark). Never Lime text, Lime icon or Lime hairline on a light surface.
- Buttons: on light pages Asphalt fill + Warm White text. On the Lime stage: Asphalt fill + Lime label. On Asphalt surfaces: Lime fill + Asphalt text.
- Signal Blue is never a brand colour or background. Focus ring, links, info status only.
- Status colours (Destructive/Success) always come with an icon and words, so they are not confused with Lime or each other.
- Do not use all palette colours at equal intensity: a surface has one accent.
- Hero stays Lime in **both** themes. Header and footer are identical in both themes.

## Semantic token mapping (Tailwind 3 in this project)

| Semantic token | Light | Dark |
|---|---|---|
| `background` / `foreground` | Warm White / Asphalt | Asphalt / Warm White |
| `card` | White | Graphite |
| `primary` / `primary-foreground` | Asphalt / Warm White | Lime / Asphalt |
| `secondary` | quiet warm neutral | quiet asphalt neutral |
| `muted` / `muted-foreground` | quiet neutral / ≥4.5:1 grey | same logic |
| `accent` / `accent-foreground` | Lime / Asphalt | Lime / Asphalt |
| `destructive`, `success` (+ foregrounds) | as above | lightened pair |
| `border`, `input` | warm grey | Graphite |
| `ring` | Signal Blue | light Signal Blue |
| Palette primitives | `asphalt`, `warm-white`, `lime`, `graphite`, `signal` | `signal` overridden |

Components use semantic tokens; palette primitives are for the hero, header and footer only.

## Dark mode
Complete and tested (not optional). Background Asphalt, cards Graphite, accent Lime. No ad-hoc dark colours on individual components.

## Implementation notes
Tokens live in `resources/css/app.css` as RGB channels and are mapped in `tailwind.config.js` (Tailwind v3). The project does not use shadcn/ui or Tailwind v4; `theme.css` here is a reference, not a drop-in.

Previous forest-green values (`#244C3D`, `#18382E`, `#8EAD96`, `#747B76`) are retired. The matching `forest`/`deep`/`sage` aliases were removed from the code in Fase 2. The Asphalt frame (`.frame` class in `app.css`) re-maps semantic tokens so header, announcement bar and footer look identical in both themes.
