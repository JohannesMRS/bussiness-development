# Component Guidelines

The stack is **Blade anonymous components + Alpine 3 + Tailwind 3**. There is no shadcn/ui; accessible patterns (dialog, drawer, menu) are built with Alpine and native elements. Brand components sit on top of generic primitives and are kept separate.

## Radius
- Controls (buttons, inputs, selects, badges, chips): `0.25rem`.
- Photo frames, product images, category doors, banners: `0` (hard edges).
- No pill shapes. Assumed default; change here and in `app.css` if the owner decides otherwise.

## Shared components

### Announcement bar — DIHAPUS
> *(Dihapus 2026-12-04, commit `fb536ce`: bar ini tidak ada lagi di UI; voucher aktif tampil di tempat lain.)*

One thin Asphalt row above the header on shop pages. Content: a voucher that is actually usable (code in Lime text on Asphalt, which is allowed); without one, a short service summary (automatic shipping, secure payment). No animation, no marquee. **Hidden on checkout.**

### Header / Navigation
- Asphalt in both themes, Warm White text, wordmark in display font.
- Search, wishlist, account, cart; Alpine drawer for mobile navigation with focus trap and Escape.
- Identical on every page except checkout (simplified: logo, "secure", back to cart).

### Button
| Variant | Light page | Asphalt / Lime surface |
|---|---|---|
| `default` | Asphalt fill, Warm White text | Lime fill, Asphalt text (on Asphalt) · Asphalt fill, Lime label (on Lime stage) |
| `secondary` | quiet neutral fill, Asphalt text | Graphite fill, Warm White text |
| `outline` | 1px Asphalt border | 1px Warm White border |
| `ghost` | text only | text only |
| `destructive` | Destructive fill + icon | same |

Sizes: `sm`, `default`, `lg`, `icon` (min 44px target). One primary action per screen. Labels: "Add to Bag", "Shop Now", "Continue to Checkout".

### Input / Select / Textarea
Consistent height, border, `0.25rem` radius and Signal Blue focus ring. Visible labels; validation message next to the field; placeholder never the only label.

### Badge
For `New`, `Sale`, `Sold out`. Sale uses Lime fill + Asphalt text. One badge per card; never stack. Not on photos as a "sticker": place it in the card's text area or the top-left corner of the frame without rotation.

## Brand components (Fase 3+)

### HeroStage
Lime full-bleed section, height `min(100svh − header, 56rem)`. Layers back→front: flat Lime, two DisplayWords, model cut-out (planted on the ValueStrip), UI layer (lead, CTA, proof line). Responsive rules in `layout.md`.

### DisplayWord
One giant condensed word. Variants: `solid` and `outline`. Decorative echo carries `aria-hidden`; the `<h1>` holds the readable text. Parallax only via `data-parallax` (see `motion.md`).

### CategoryDoor
Large asymmetric panel (7/5 columns) for Sneakers / Hoodies with the newest product photo. Category name in Display L on a solid block so it stays readable on any seller photo.

### ValueStrip
Asphalt strip with four honest facts (secure payment, automatic shipping, trackable order, local stores). Static, no marquee. Doubles as the floor the model stands on.

### FooterWordmark
Giant KLASO wordmark cropped at the bottom of the Asphalt footer. Decorative (`aria-hidden`); real links sit above it.

## Commerce components

### ProductCard
- Image 4:5, `0` radius, no card border, `bg-muted` container with `object-cover` (neutral for seller photos).
- Text directly under the image: name, price, optional compare-at price, one badge, colour swatches.
- Information visible without hover; hover only scales the image to 1.03 (respects reduced motion).

### ProductGallery
Large primary image plus thumbnails; preserve ratio; labelled thumbnail controls.

### SizeSelector / ColorSelector / QuantitySelector
Selected, available and sold-out states are distinguishable without colour (text "sold out", strike-through, check mark). Swatches have accessible names. Quantity min 1, capped by stock.

### CartItem / OrderSummary
Thumbnail, name, size/colour, unit price, quantity, remove. Summary shows subtotal, shipping, discounts and total; costs are never hidden until the last step. No display type, no motion.

## Consistency
Reuse components across pages. Do not introduce one-off colours, radii, shadows or spacing without documenting the reason here.
