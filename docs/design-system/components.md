# Component Guidelines

Use shadcn/ui primitives where appropriate. Customize their appearance through semantic tokens and variants. Build commerce-specific components on top of those primitives.

## Shared components

### Header / Navigation
- Keep the logo and navigation clear.
- Include search, account, and cart actions when supported.
- Use an accessible Sheet/Drawer pattern for mobile navigation.
- Keep header behavior consistent across pages.

### Button
Variants:
- `default`: Forest Green background, white text.
- `secondary`: soft neutral/sage surface, Deep Green text.
- `outline`: transparent with subtle border.
- `ghost`: low-emphasis action.
- `destructive`: remove/delete action.

Sizes: `sm`, `default`, `lg`, and `icon`.
Use clear labels such as “Add to Bag”, “Shop Now”, and “Continue to Checkout”.

### Input / Select / Textarea
- Keep height, border, radius, and focus ring consistent.
- Always provide visible labels.
- Show validation messages near the relevant field.
- Do not use placeholder text as the only label.

### Badge
Use sparingly for `New`, `Best Seller`, `Sale`, and `Out of Stock`. Avoid stacking badges.

### Dialog / Sheet / Dropdown Menu
Use for quick view, mobile navigation, account menu, and cart drawer. Preserve keyboard navigation and focus behavior.

## Commerce components

### ProductCard
- Product image with consistent aspect ratio.
- Product name and price.
- Optional compare-at price, one status badge, and color swatches.
- Product information must be visible without hover.
- Keep navigation and quick actions predictable.

### ProductGallery
- Large primary image and supporting thumbnails.
- Preserve image ratio; do not crop important details.
- Provide accessible labels for thumbnail controls.

### SizeSelector
- Clearly distinguish selected, unavailable, and available sizes.
- Do not communicate availability through color alone.
- Provide a size guide where needed.

### ColorSelector
- Give each swatch an accessible name.
- Show selected state with an outline or check indicator.
- Include a readable color label.

### QuantitySelector
- Provide decrement/increment controls.
- Prevent values below one and respect stock limits.

### CartItem
Show thumbnail, product name, size/color, unit price, quantity, and remove action. Reflow cleanly on mobile.

### OrderSummary
Clearly show subtotal, shipping, discounts, and total. Do not hide important costs until the final step.

## Consistency
Reuse components across pages. Do not introduce one-off colors, radii, shadows, or spacing without documenting the reason.
