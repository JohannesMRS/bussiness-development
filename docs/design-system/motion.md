# Motion

Motion is native only: CSS plus a small IntersectionObserver module. **No GSAP or other animation library.**

## Principles
- One or two moving elements per viewport; only `transform` and `opacity`.
- Motion has a purpose (orientation, hierarchy), never decoration.
- No scroll-jacking. No looping or auto-playing animation, with one documented exception: the Homepage hero carousel (see Effects), which is pausable and off under reduced motion.
- Final state is the default; animation is an enhancement.

## Tokens

| Token | Value | Use |
|---|---|---|
| `--motion-fast` | 150ms | Hover, press |
| `--motion-base` | 200ms | Hover on images, links |
| `--motion-reveal` | 500–600ms | Hero mask reveal, section reveal |
| `--ease-out` | `cubic-bezier(0.22, 1, 0.36, 1)` | Entrances |
| `--ease-in` | `cubic-bezier(0.4, 0, 1, 1)` | Exits (≈ 70% of the entrance duration) |
| `--stagger` | 40ms | Between siblings, max 8 items |

## Per-page matrix

| Page | Allowed |
|---|---|
| Homepage | Hero load reveal, hero parallax, category/product reveals, interlude word drift, hover |
| About | Hero reveal (light), section reveals, hover |
| Login / Register | Hover/focus only |
| Shop, Product detail | Hover/focus only (card image scale 1.03, arrow nudge 2px, link underline) |
| Cart | None |
| Checkout | None |

## Effects
- **Hero load:** words rise out of a mask 500–600ms, 80ms gap, model fades up 24px → 0. **CSS only, no JS**, so the `<h1>` never waits for a script (LCP).
- **Hero parallax:** left/right words shift ±4–6% on x, model −3% on y while the hero is visible. Decorative layers only. **Off below 768px.**
- **Reveal:** category doors and grids fade/translate in with 40ms stagger, max 8 items, once. Gated by a `js` class on `<html>`; without JS everything is visible. Image space is reserved to avoid CLS.
- **Hero carousel (Homepage only):** the cut-out slides sideways every 6s (700ms, `--ease-out`). Model solo and the group photo alternate, each with its own Warm White block; slides are added by extending `$slides` in `public/home.blade.php`. Rules: a pause/play button and prev/next always exist; autoplay stops while the pointer is over the controls, on keyboard focus and when the tab is hidden (not on hovering the picture: the carousel fills the hero, so that would freeze it); **no autoplay under reduced motion** (manual controls only, pause button hidden); off-screen slides are `inert`; `aria-live` is `off` while playing and `polite` when the user drives it; without JS only the first slide shows. Auto-moving content must stay pausable (WCAG 2.2.2).
- **Interlude:** the outline word drifts horizontally with scroll. Max two such elements.
- **Hover:** 150–200ms, exits faster than entrances.
- **Page transitions:** none. `@view-transition` (cross-document, Chromium) is an optional later enhancement.

## Implementation
- CSS `animation-timeline: view()` where supported (progressive enhancement), otherwise a ≈1KB IntersectionObserver module, with `requestAnimationFrame` for parallax.
- Animate through `data-reveal` and `data-parallax` attributes; no per-page scripts.

## Reduced motion
Under `prefers-reduced-motion: reduce`: no hero reveal, no parallax, no reveals, no hover scale, no drift. Everything shows in its final state at once. Colour/underline hover feedback may remain.

## Budget
Hero WebP ≤180KB at 1280, `fetchpriority="high"` plus preload; one display font file preloaded; no animation library; nothing animated in cart or checkout.
