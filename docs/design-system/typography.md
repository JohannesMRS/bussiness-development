# Typography

## Font pairing
- **Display:** Archivo, **condensed instance** (width axis `wdth` ≈ 62–75, weight 800–900). Hero, campaign banners, About hero, wordmark.
- **Headings on shop pages:** Archivo normal width, weight 700, sentence/normal case.
- **Body and interface:** Manrope (navigation, product names, prices, labels, forms).

Fallbacks: `sans-serif`. Alternatives considered and not chosen: Barlow Condensed, Anton (single weight, most clichéd for posters).

## Loading
- Self-host a Latin subset (Fase 2); replace the Google Fonts `@import`.
- Preload **one** display file only. `font-display: swap` with `size-adjust` on the fallback so layout shift is ~0.
- Display font is on the LCP path: no extra weights, no italic.

## Type scale

| Role | Size | Weight | Usage |
|---|---:|---:|---|
| Display XXL | `clamp(6rem, 22vw, 22rem)` | 800–900 condensed | Homepage hero words only |
| Display XL | `clamp(4rem, 12vw, 9rem)` | 800–900 condensed | Banner, About hero, footer wordmark |
| Display L | `clamp(3rem, 7vw, 6rem)` | 800 condensed | Category door names |
| H1 (shop pages) | 36–48px | 700 | Page title |
| H2 | 28–36px | 700 | Section title |
| H3 | 22–28px | 600–700 | Card/section heading |
| Body Large | 18px | 400–500 | Lead copy |
| Body | 14–16px | 400 | Interface copy |
| Caption | 12–13px | 500 | Metadata and labels |

Display leading 0.82–0.9, `text-wrap: balance`, uppercase. Letter-spacing slightly negative.

## Experimental type rules
- Only on Homepage hero, Homepage interlude/footer wordmark, About hero.
- The `<h1>` always holds the full readable text. A decorative echo (e.g. the outline word) is `aria-hidden="true"` and never the only copy of anything.
- Each word shows at least ~60% of its width inside the viewport; whatever bleeds off-screen or sits behind the model is decorative only.
- Outline words use a 2–3px Asphalt stroke; never outline on a photo-busy area.
- No prices, sizes, buttons or voucher codes inside layered/cropped type.
- Never use display type in forms, cart, checkout, filters or product cards.

## General rules
- Product names and prices stay in Manrope and easy to scan.
- Body text keeps comfortable line height (≥1.5).
- Sizes are responsive starting points; verify at 375 / 768 / 1024 / 1440.
