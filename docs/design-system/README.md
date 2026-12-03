# URBANRA Design System

Design direction: **Modern Fashion Editorial × Minimalist Streetwear**.

This folder is the source of truth for the visual language of the casual sneakers and hoodie store.

## Relationship with shadcn/ui
shadcn/ui is the component foundation, not the brand identity. Use its accessible primitives and semantic CSS variables, then apply the URBANRA visual identity through tokens and reusable components.

## Files
- `design.md`: visual direction and principles.
- `colors.md`: palette and semantic token mapping.
- `typography.md`: font pairing and type scale.
- `components.md`: reusable UI and commerce components.
- `layout.md`: page structures and responsive rules.
- `ux-guidelines.md`: interaction and accessibility rules.
- `claude-instructions.md`: instructions for Claude Code.
- `theme.css`: example Tailwind CSS v4 + shadcn/ui theme.

Important: inspect the project's framework, Tailwind version, shadcn configuration, and global stylesheet before applying `theme.css`. Merge tokens into the existing setup; do not blindly replace project configuration.
