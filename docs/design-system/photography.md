# Photography

## Assets

| File | Content | Source size | Notes |
|---|---|---|---|
| `public/images/model.png` | One model, black jacket, mustard lining, dark jeans; cropped at upper thigh, touching the bottom edge; low angle; gaze left-down | 4173×5990 | Hero cut-out. Trim to subject box (≈3079×4982, ratio ≈0.62) |
| `public/images/casualmodel.png` | Three models, warm knitwear, cropped at the knees | 3936×2624 | Interlude / About / auth panel |

Licences for both are unconfirmed (docs/issue.md I-42, I-45). Resolve before launch.

## Export spec
- Trim transparent margins to the subject box before resizing (`media:campaign` gets `--trim` and a source-name option in Fase 3).
- WebP with alpha at 640 / 960 / 1280 / 1600 plus a PNG fallback. Hero WebP ≤180 KB at 1280.
- Serve with `<picture>`, explicit `width`/`height`, `fetchpriority="high"` and a preload for the hero only.
- Never upscale; never ship the 4000px+ source.

## Choosing the stage colour
Measure **all subject pixels** (not a few sample points) against each candidate stage. A stage is acceptable when **≤10% of subject pixels have contrast <1.5:1** with it.

| Stage | `model.png` <1.5:1 | `casualmodel.png` <1.5:1 | Verdict |
|---|---:|---:|---|
| Asphalt | 49% | 32% | Rejected |
| Graphite | 67% | 40% | Rejected |
| Cool Blue | 21% | 29% | Rejected |
| Concrete | 2% | 15% | Marginal |
| Warm White | 0% | 6% | OK |
| Electric Lime | 0% | 10% | OK (hero chosen) |

Conclusions: both photos need a **light** stage. Hero = Lime. The trio goes on Warm White (the interlude), not on Asphalt. Asphalt stages are only for a photo that is genuinely light; none exists yet. Re-run the measurement for every new campaign photo.

## Grading consistency
`model.png` is dark and techwear; `casualmodel.png` is soft and warm. To avoid two brands on one page: keep them on different stages (Lime vs Warm White), never side by side in one viewport, and do light colour matching (shared black point and slightly lifted warm highlights) at export time, not with CSS filters.

## Seller photos (user-generated)
- No campaign treatment, no filters, no outlines, no cut-out expectations.
- Container: `bg-muted`, ratio 4:5, `object-cover` (hero-style `object-contain` only in the gallery so details are not cropped).
- Recommend to sellers: plain background, 4:5, product fills ~80% of frame.
- Placeholder: `ProductImage::PLACEHOLDER_PATH`; never fake editorial imagery.

## Alt text
- Describe what is visible: model and clothing, e.g. "Model in a black jacket with mustard lining and dark jeans, looking down to the left".
- Decorative duplicates (outline words, echo layers, background crops) have empty alt or `aria-hidden`.
- Product photos: product name + colour + view, no marketing copy.
