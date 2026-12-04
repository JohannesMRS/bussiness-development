# UX and Accessibility Guidelines

## Navigation
- Users should know where they are and how to go back.
- Clear labels: Shop, Sneakers, Hoodies, About, Search, Cart. Keep top-level navigation short.

## Product discovery
- Understandable category, filter and sort controls; preserve selections when practical.
- Useful no-results state.
- Product cards expose essential information without hover.

## Purchase flow
- Explicit size and colour selection; unavailable variants cannot be added.
- Confirm add-to-cart; provide loading, error, empty and success states.

## Forms
- Visible labels and required indicators; validate near the field and explain the fix.
- Preserve input after recoverable errors.
- Never communicate status by colour alone (Lime vs Success vs Destructive always carry icon + words).

## Accessibility
- Semantic HTML; Alpine patterns must manage focus (trap, Escape, restore).
- Visible keyboard focus: Signal Blue ring, ≥3:1 in both themes.
- Meaningful alt text for product and editorial images (see `photography.md`).
- Text contrast ≥4.5:1 (enforced for token pairs by `DesignTokenContrastTest`).
- Icon-only buttons have accessible names.

### Layered and oversized text
- The `<h1>` carries the full readable heading. Decorative echoes are `aria-hidden="true"`.
- Nothing essential (names, prices, sizes, buttons, voucher codes) lives in a cropped, outlined, parallax or `aria-hidden` layer.
- Text over images needs ≥4.5:1 against the *worst* area behind it; otherwise put it on a solid block.
- Reading order in the DOM matches visual order: heading, lead, CTA, proof line.
- Layout survives 200% zoom and 320px width without horizontal scroll.

### Motion
- Everything animated must be listed in `motion.md`.
- `prefers-reduced-motion: reduce` shows final state immediately: no parallax, no reveals, no scale on hover.
- Content is never hidden if JavaScript fails (reveals are gated by a `js` class).
- No scroll-jacking, no auto-playing loops, no motion in cart or checkout.
