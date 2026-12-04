# URBANRA Design System

Design direction: **Experimental Streetwear × Fashion Editorial × Oversized Typography** ("Street Poster"): a Lime stage, an Asphalt frame, a Warm White shop floor.

This folder is the source of truth for the visual language of the sneakers and hoodies marketplace.

## Stack note
The project uses Blade components, Alpine and **Tailwind 3**. It does not use shadcn/ui. `theme.css` is a Tailwind v4/shadcn reference only; real tokens live in `resources/css/app.css` and `tailwind.config.js`.

## Files
- `design.md`: direction, principles, experimentation level per page, Avoid list.
- `colors.md`: palette, contrast matrix, Lime/Asphalt rules, token mapping.
- `typography.md`: Archivo condensed display, Manrope UI, scale, experimental-type rules.
- `photography.md`: asset spec, stage choice, grading, seller photos, alt text.
- `motion.md`: tokens, budget, per-page matrix, reduced motion.
- `components.md`: shared, brand and commerce components; radius rules.
- `layout.md`: page structures and responsive rules.
- `ux-guidelines.md`: interaction and accessibility, including layered text and motion.
- `claude-instructions.md`: instructions for Claude Code.
- `theme.css`: token reference (not drop-in).

## Core rules in one place
1. Lime lives on dark; black lives on light. Never Lime text/icon/line on Warm White.
2. Experiments (layered type, parallax) only on Homepage and About.
3. Nothing essential in a decorative, cropped or `aria-hidden` layer.
4. Radius 0.25rem for controls, 0 for photo frames.
5. Seller photos get a neutral container, never campaign treatment.
