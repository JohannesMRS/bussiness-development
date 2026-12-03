# Color System

## Brand palette

| Token | Hex | Role |
|---|---|---|
| Forest Green | `#244C3D` | Primary brand and key actions |
| Deep Green | `#18382E` | Dark campaign surfaces and footer |
| Sage Green | `#8EAD96` | Decorative accents and soft highlights |
| Off White | `#F5F4EF` | Main editorial background |
| White | `#FFFFFF` | Cards and product surfaces |
| Charcoal | `#202522` | Main text |
| Muted Gray | `#747B76` | Secondary text |
| Soft Border | `#E4E7E2` | Dividers and component borders |
| Error | `#B42318` | Validation and destructive feedback |
| Success | `#28734D` | Success and confirmation feedback |

## Usage rules
- Use Off White or White for most shopping and information pages.
- Reserve Deep Green and Forest Green for campaigns, primary actions, selected states, and brand accents.
- Use Sage Green mainly for decorative surfaces and subtle highlights. Verify contrast before using it for text.
- Use Charcoal for body text on light surfaces.
- Do not use every brand color at equal intensity.

## shadcn/ui semantic mapping

| Semantic token | Intended use |
|---|---|
| `background` / `foreground` | Page background / default text |
| `card` / `card-foreground` | Product cards and their content |
| `popover` / `popover-foreground` | Menus, dropdowns, popovers |
| `primary` / `primary-foreground` | Main action and its text |
| `secondary` / `secondary-foreground` | Secondary surfaces |
| `muted` / `muted-foreground` | Quiet surfaces and secondary text |
| `accent` / `accent-foreground` | Hover and selected surfaces |
| `destructive` / `destructive-foreground` | Remove, delete, and error actions |
| `border` | Default border |
| `input` | Form control border |
| `ring` | Keyboard focus indicator |

Use semantic tokens in components instead of hardcoding hex values repeatedly.

## Dark mode
Dark mode is optional. If implemented, define a complete `.dark` token set. Avoid ad-hoc dark colors on individual components and preserve text contrast.
