# Design Direction

## Brand experience
URBANRA is a multi-seller marketplace for sneakers and hoodies. It should feel like a contemporary streetwear label's campaign poster that happens to sell things: loud at the front door, calm where money changes hands.

## Main style
**Experimental Streetwear × Fashion Editorial × Oversized Typography**, named **"Street Poster"**.

One sentence: *a campaign poster on an Electric Lime stage, framed in Asphalt, standing on a Warm White shop floor.*

- **Stage (Lime):** the homepage hero and a few campaign moments. Giant condensed type layered behind one cut-out model.
- **Frame (Asphalt):** announcement bar, header, footer. Present on every page so homepage and checkout read as one brand.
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
| Checkout | Minimal | None; no announcement bar; no animation |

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
