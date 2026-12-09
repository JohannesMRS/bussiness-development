# Page and Layout Guidelines

## Shared layout
- Consistent content container and spacing scale.
- Header and footer are the same Asphalt frame on every page (checkout excepted, see below).
- Stage sections (Lime hero) may bleed full width; commerce pages prioritise readable width.
- Hard cuts between Lime / Asphalt / Warm White. No gradients or curved dividers.
- Do not force every page into the same grid.

## Homepage (high experimentation)
Purpose: brand identity, then collections.
1. Header (Asphalt). *(Announcement bar dihapus, `fb536ce`.)*
2. **Hero stage** (Lime): two display words, model cut-out, CTA lower-left, proof line from real data.
3. **Value strip** (Asphalt): four service facts; the model stands on it.
4. **Category doors**: Sneakers / Hoodies, asymmetric 7/5.
5. **New arrivals**: 4-column grid on Warm White.
6. **Campaign interlude**: Warm White band with the trio photo and a real offer (usable voucher → register invite → explore stores).
7. **Best sellers**: 4-column grid.
8. **Brand story + open-a-store invitation.**
9. **Footer** (Asphalt) with FooterWordmark.

No newsletter and no returns promise: neither exists (returns: docs/issue.md Q-03).

### Hero responsive rules
- **≥1024px:** full layering. Model ≈ 52–56% from the left (gaze points left-down toward the CTA).
- **768–1023px:** model centred, words smaller, CTA below the model.
- **<768px:** model on top, the two words stacked behind it (bleed on the left only), full-width CTA below.
- Heights use `svh`/`dvh`, never `vh`. CTA is never covered by the model.

## Shop / Collection (low)
Normal-width title + product count, category/filter/sort controls (sticky filters, easy to open and clear on mobile), grid 2/3/4, consistent 4:5 images, no banner.

## Product Detail (low)
Desktop: gallery and sticky purchase panel in two columns; mobile: stacked. Show name, price, colour, size, stock, quantity, Add to Bag. Include material, fit, care and size guide where relevant, plus honest service info (secure payment, automatic shipping, tracking). Do not claim returns.

## Cart (minimal)
Items with variants, clear quantity/removal, subtotal and known shipping/discount, one checkout action, useful empty state. No display type, no motion.

## Checkout (minimal)
Distraction-free: no announcement bar, simplified header (logo, secure, back to cart), **no animation**. Group address, delivery and payment; order summary visible where practical; clear validation and payment errors; never obscure the total.

## About (medium)
Lighter layered hero with the trio photo, then restrained editorial copy. Real brand story only.

## Login / Register (medium)
Side panel with the cut-out on Lime; form stays plain. No motion.

## Responsive behaviour
- Mobile-first; recompose rather than shrink.
- Comfortable tap targets (≥44px).
- No horizontal overflow (bleeding display words are clipped by their container).
- Test grids, filters, galleries, forms and cart at 375 / 768 / 1024 / 1440.
