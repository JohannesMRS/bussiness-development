# Instructions for Claude Code

Treat this folder as the source of truth for the store's visual design and UI behavior.

## Before implementation
1. Inspect the repository, framework, routing, styling system, Tailwind version, and shadcn/ui setup.
2. Read the relevant files in this `design-system/` folder.
3. Inspect existing components before creating new ones.
4. Identify conflicts between the implementation and this design system.
5. Present a concise implementation plan before broad UI changes.

## During implementation
- Follow `design.md`, `colors.md`, `typography.md`, `components.md`, `layout.md`, and `ux-guidelines.md`.
- Use shadcn/ui semantic tokens and existing components wherever practical.
- Reuse shared components across pages.
- Keep brand-specific components separate from generic UI primitives.
- Do not introduce arbitrary colors, typography, spacing, radii, or shadows.
- Do not replace project configuration or global styles without inspecting them.
- Match the existing stack; do not assume a framework or directory structure.
- Keep interactions functional, accessible, and responsive.

## After implementation
- Check mobile, tablet, and desktop widths.
- Check hover, focus, active, disabled, loading, empty, error, and success states where relevant.
- Verify consistency of cards, buttons, forms, and navigation.
- Report shared components reused or created.
- Update this documentation when an approved design decision changes.

When visual styling conflicts with usability or accessibility, preserve usability and accessibility while retaining the brand direction wherever possible.
