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

## Implementation deviations (Fase 7, 2026-12-03)
Measured with `tests/Unit/DesignTokenContrastTest.php` (WCAG AA 4.5:1):

| Token | Spec | Used | Why |
|---|---|---|---|
| light `muted-foreground` | `#747B76` | `#666D68` | `#747B76` is 3.94:1 on Off White and 4.34:1 on White |
| dark `destructive-foreground` | `#FFFFFF` | `#17251F` | white on `#E06B61` is 3.26:1 |
| `success` / `success-foreground` | — | light `#28734D`/`#FFFFFF`, dark `#7FC29B`/`#17251F` | success feedback needed a token pair for both themes |

Tokens live in `resources/css/app.css` as RGB channels and are mapped in `tailwind.config.js` (Tailwind v3; the project does not use shadcn/ui or Tailwind v4).

## Deviasi: radius 0 (2026-12-04)

Atas permintaan user (bento kaku tanpa lengkungan), aplikasi memakai `--radius: 0` di `resources/css/app.css`, bukan 0.625rem seperti `theme.css` di folder ini. Pengecualian yang tetap bulat hanya swatch warna dan titik indikator kecil. Dijaga oleh `tests/Feature/NoLegacyStylesTest.php`.
