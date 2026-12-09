# Design Direction

## Brand experience
KLASO is a multi-seller marketplace for sneakers and hoodies. It should feel like a contemporary streetwear label's campaign poster that happens to sell things: loud at the front door, calm where money changes hands.

## Main style
**Experimental Streetwear × Fashion Editorial × Oversized Typography**, named **"Street Poster"**.

One sentence: *a campaign poster on an Electric Lime stage, framed in Asphalt, standing on a Warm White shop floor.*

- **Stage (Lime):** the homepage hero and a few campaign moments. Giant condensed type layered behind one cut-out model.
- **Frame (Asphalt):** header, footer (announcement bar dihapus, `fb536ce`). Present on every page so homepage and checkout read as one brand.
- **Floor (Warm White):** shop, product detail, cart, checkout. Calm typography, readable content width.

This evolves the previous "Modern Fashion Editorial × Minimalist Streetwear" direction. What changes is the palette (forest green → Lime/Asphalt), the display type (condensed, much larger) and the hero composition. What stays: semantic tokens, accessibility rules, "info visible without hover", honest copy.

## Visual principles
1. Photography leads. The cut-out model is the only hero image; type supports it, never competes with product info.
2. Typography is the identity, but only on stage pages (Homepage, About).
3. Intentional asymmetry: left word solid, right word outline, model slightly right of centre because the gaze points left-down toward the CTA.
4. Hard cuts between Lime, Asphalt and Warm White. No gradients, no curves between sections.
5. One display moment per page, one accent colour per surface, one primary action per screen.
6. Price, size, colour, stock and purchase actions are never placed in a decorative or cropped layer.
7. Reuse spacing, colours, radii and component patterns.

## Homepage signature
- Lime hero stage with two giant condensed words (ID "SIAP KE" + "JALAN.", EN "STREET" + "READY.").
- One cut-out model planted on the Asphalt value strip below.
- CTA lower-left (Asphalt button, Lime label), honest proof line from real data.
- Depth without decoration: one outline word (brand name, top-right) behind the model; the stage stays flat Lime (no Asphalt layer behind the model: it disappears on it). The earlier flat Warm White block was removed with the carousel. No gradients, stickers or noise.
- Asphalt value strip, asymmetric category doors, product grids on Warm White, campaign interlude, Asphalt footer with giant wordmark.

See `layout.md` for the full order and `photography.md` for the asset rules.

## Experimentation level per page

| Page | Level | Allowed |
|---|---|---|
| Homepage | High | Layered display type, bleed, parallax, reveals |
| About | Medium | Light layered hero, calm reveals |
| Login / Register | Medium | Side panel with cut-out on Lime, no motion |
| Shop / Collection | Low | Normal-width heading, no banner, no parallax |
| Product detail | Low | Hover/focus only |
| Cart | Minimal | None |
| Checkout | Minimal | None; simplified header; no animation |

## Page identities
Every storefront page has its own character, built from the same parts (display type, Lime blocks, Asphalt frame) but never the same composition. Layered type and parallax stay on Homepage/About; the others use static composition only (no motion).

| Page | Identity |
|---|---|
| Homepage | Lime stage, layered words, model on Asphalt strip |
| About | Display title on Warm White, model in a framed 4:5 box |
| Catalog | Lime banner (`x-page-banner lime`) with title, count and outline brand echo |
| Store directory | Asphalt banner (`x-page-banner asphalt`), Lime title, flat Lime side bar |
| Store page | Store name highlighted by a Lime marker (`data-page-banner="marker"`) |
| Product detail | Gallery on a hard Lime offset block (desktop only) |
| Cart | Display title with a Lime item-count badge |
| Checkout | Minimal chrome, no decoration, no motion |
| Account | Display title, "locker" tabs: active tab is a Lime block under a heavy rule |
| Login / Register | Lime side stage with the cut-out |
| 404 | Lime banner with outline "404" echo |

## Avoid
- Stickers, badges stuck on photos, marquee/ticker tape, noise or grain overlays.
- Gradients, glass blur, floating decorations, drop shadows used as decoration.
- Pill shapes, 10px "shadcn template" corners (see radius rules in `components.md`).
- Display type in forms, cart rows, checkout, filters or product cards.
- Lime as text, icon or thin line on Warm White (1.17:1); see `colors.md`.
- Important information (names, prices, sizes, buttons, voucher codes) in a cropped, outlined, parallax or `aria-hidden` layer.
- Campaign grading on seller photos; see `photography.md`.
- Unsupported claims (returns, newsletter, ratings) that the product does not have.
- Motion that is not listed in `motion.md`.
