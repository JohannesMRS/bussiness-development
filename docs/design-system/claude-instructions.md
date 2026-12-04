# Instructions for Claude Code

Treat this folder as the source of truth for the store's visual design and UI behaviour.

## Before implementation
1. Inspect the repository, routing, Blade components, `resources/css/app.css`, `tailwind.config.js` (Tailwind 3; no shadcn/ui).
2. Read the relevant files here, including `photography.md` and `motion.md`.
3. Inspect existing components before creating new ones.
4. Identify conflicts between the code and this design system and record them in `docs/issue.md`.
5. Present a concise plan before broad UI changes.

## During implementation
- Follow `design.md`, `colors.md`, `typography.md`, `photography.md`, `motion.md`, `components.md`, `layout.md`, `ux-guidelines.md`.
- Use semantic tokens; palette primitives (`asphalt`, `warm-white`, `lime`, `graphite`, `signal`) only for hero, header, footer.
- **Layered type and parallax only on Homepage and About.** Other pages get their own static identity (see `design.md` "Page identities"); never reuse the same composition on two pages. Checkout has no decoration, no motion and no announcement bar.
- **Never put essential information (names, prices, sizes, buttons, voucher codes) in a decorative, cropped, outlined or `aria-hidden` layer.**
- Lime is never text, icon or line on a light surface.
- Radius: 0.25rem for controls, 0 for photo frames. No pills.
- Seller photos: neutral `bg-muted` 4:5 container, no campaign treatment.
- No stickers, marquee, gradients, glass blur or motion outside `motion.md`.
- Do not claim features that do not exist (returns, newsletter).
- Reuse shared components; keep brand components separate from primitives.
- TDD: add or update the failing test first, then implement.

## After implementation
- Check 375 / 768 / 1024 / 1440 px, light and dark, keyboard focus, reduced motion.
- Check hover, focus, active, disabled, loading, empty, error and success states.
- Run the full suite, Pint and the build; report shared components reused or created.
- Update this documentation when an approved design decision changes.

When styling conflicts with usability or accessibility, keep usability and accessibility and retain the brand direction wherever possible.
