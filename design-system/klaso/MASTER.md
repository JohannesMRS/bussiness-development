# Design System Master File

> **LOGIC:** When building a specific page, first check `design-system/pages/[page-name].md`.
> If that file exists, its rules **override** this Master file.
> If not, strictly follow the rules below.

---

**Project:** KLASO
**Generated:** 2026-12-09 23:44:32
**Category:** E-commerce

---

## Global Rules

### Color Palette

| Role | Hex | CSS/Tailwind token | Home-page use |
|------|-----|--------------------|---------------|
| Electric lime | `#C8F03C` | `--lime` / `lime` / `accent` | Home hero stage, campaign blocks, highlights; use as a filled surface, never as text or a thin line on a light surface |
| Asphalt black | `#0F1110` | `--asphalt` / `asphalt` / light `primary` | Headline/body text on light surfaces, header/footer frame, primary button, text on lime |
| Warm white | `#F4F2EC` | `--warm-white` / `warm-white` / `background` | Main shop-page floor and button label on Asphalt |
| Clean white | `#FFFFFF` | `card`, `popover` | Card/popover surfaces; it is not the page-wide background |
| Graphite | `#2B2F2C` | `--graphite` / `graphite` | Dark surfaces and the hover state of the stage button |
| Signal blue | `#2F5BFF` light / `#7FA3FF` dark | `signal` / `ring` | Functional focus/link color only, not a brand CTA |

**Color direction:** Electric lime + deep near-black + clean white accents, with Warm White as the actual page canvas. On light surfaces, use Asphalt text/buttons; on the lime hero, use Asphalt text and Asphalt buttons with Lime labels. Keep the hero Lime in both themes. Do not substitute pure white for the Warm White page background.

### Typography

- **Display / campaign headings:** Archivo variable, condensed instance (approximately `font-stretch: 68%`, width axis 62–75), weight 800–900; uppercase, tight leading (`0.88`), slightly negative tracking. Used for the home hero, campaign headings, category names, and wordmark.
- **Regular headings:** Archivo variable at normal width, typically weight 700. Section headings use responsive display sizing; supporting campaign headings use 30px, scaling to 36px.
- **Body and interface:** Manrope variable, weight 400–800; use for navigation, product text, prices, labels, and body copy. Body copy is generally 16px with 1.5+ line-height; lead copy is 18px.
- **Mood:** Street-poster editorial: oversized condensed display type contrasted with a clean, legible sans-serif interface.

Fonts are self-hosted as `Archivo` and `Manrope` variable WOFF2 files with `font-display: swap`. Tailwind maps `font-heading` to Archivo and `font-sans` to Manrope. Do not add a Google Fonts import or replace these families.

#### Heading scale used on Home

| Role | Responsive size | Weight / treatment | Example |
|------|-----------------|-------------------|---------|
| Hero H1 | `clamp(3.5rem, 11vw, 9.5rem)` | Archivo condensed, 900, uppercase, `0.88` line-height | Oversized Lime-stage headline |
| Decorative echo | `clamp(5rem, 18vw, 18rem)` | Archivo condensed, 900, outline only, `aria-hidden="true"` | Layered hero word |
| Section display H2 | `clamp(2.25rem, 5vw, 4rem)` | Archivo condensed, 900 | Story and standard section heading |
| Campaign / supporting H2 | `1.875rem` / `2.25rem` from `sm` | Archivo normal width, 700, tight leading | Voucher/invite block |
| Category display | `clamp(2.5rem, 6vw, 5rem)` | Archivo condensed, 900 | Category door name |

Keep display type out of dense forms, product details, filters, and utility labels. Balance wrapping; only the hero treatment intentionally crops/overflows, and its complete accessible heading remains in the document.

### Spacing Variables

| Token | Value | Usage |
|-------|-------|-------|
| `--space-xs` | `4px` / `0.25rem` | Tight gaps |
| `--space-sm` | `8px` / `0.5rem` | Icon gaps, inline spacing |
| `--space-md` | `16px` / `1rem` | Standard padding |
| `--space-lg` | `24px` / `1.5rem` | Section padding |
| `--space-xl` | `32px` / `2rem` | Large gaps |
| `--space-2xl` | `48px` / `3rem` | Section margins |
| `--space-3xl` | `64px` / `4rem` | Hero padding |

### Shadows

The home-page visual language does not use card/button drop shadows. Separate content with whitespace, image crops, solid-color blocks, and rules; reserve the existing popover shadow token for actual floating overlays.

---

## Component Specs

### Buttons

```css
/* Default / primary on the light shop floor */
.btn-primary {
  min-height: 44px;
  padding: 0 20px;
  border: 0;
  border-radius: 3px; /* Tailwind rounded-md, from --radius: 4px */
  background: #0F1110;
  color: #F4F2EC;
  font: 600 14px/1.5 Manrope, sans-serif;
  transition: color 150ms, background-color 150ms;
}

/* Stage CTA on lime, also used by the home hero */
.btn-stage {
  background: #0F1110;
  color: #C8F03C;
}

.btn-stage:hover { background: #2B2F2C; }

/* In dark mode / on Asphalt, semantic primary becomes Lime */
.dark .btn-primary,
.frame .btn-primary {
  background: #C8F03C;
  color: #0F1110;
}

/* Outline variant */
.btn-outline {
  border: 1px solid var(--input);
  background: transparent;
  color: #0F1110;
}
```

Use the shared button component: default height 44px, horizontal padding 20px, bold Manrope, compact ~3px corners; large buttons are 48px high with 28px horizontal padding. Icon buttons are 44×44px. The home CTA uses the stage variant (Asphalt fill, Lime label). Hover changes color only—no lift/scale or layout shift. Keep visible keyboard focus rings.

### Borders and Corners

- The home uses crisp, restrained edges: controls that require framing use a 1px semantic border and compact `rounded-md` corners (~3px), not 8–16px rounded cards. The hero, category doors, and home product cards are unframed blocks/images.
- Use explicit strong rules only for editorial structure: e.g. a 1px horizontal campaign divider and a 6px Asphalt story divider. Category-door panels and the Lime hero stage are square-edged blocks.
- Button default and stage variants are borderless. Outline buttons use a 1px input-colored border; selected controls can strengthen to foreground color. Avoid decorative shadows and rounded/pill styling unless the component is semantically circular (e.g. avatar).

### Cards

```css
/* Home product cards are editorial, unframed product tiles. */
.card {
  display: flex;
  flex-direction: column;
  min-width: 0;
  /* Image and text sit directly in the grid; no card fill, border, or shadow. */
}
```

### Inputs

```css
.input {
  min-height: 44px;
  padding: 10px 14px;
  border: 1px solid var(--input);
  border-radius: 3px;
  font-size: 16px;
  transition: border-color 150ms;
}

.input:focus {
  border-color: var(--ring);
  outline: none;
}
```

### Modals

```css
.modal-overlay {
  background: rgba(0, 0, 0, 0.5);
  backdrop-filter: blur(4px);
}

.modal {
  background: #FFFFFF;
  border: 1px solid var(--border);
  border-radius: 3px;
  padding: 32px;
  max-width: 500px;
  width: 90%;
}
```

---

## Style Guidelines

**Style:** Street Poster / editorial block-based

**Keywords:** Oversized condensed typography, electric Lime stage, Asphalt frame, clean Warm White shop floor, square-edged image blocks, high contrast, editorial commerce

**Best For:** Startups, creative agencies, gaming, social media, youth-focused, entertainment, consumer

**Key Effects:** Large type, editorial Lime/Asphalt blocks, asymmetric image panels, restrained borders, color-only 150ms interaction states, subtle motion that respects reduced-motion

### Page Pattern

**Pattern Name:** Lime Poster Hero + Editorial Commerce Sections

- **Conversion Strategy:** One clear Lime-stage hero CTA, then browse-led category/product sections and a contextual campaign CTA. Do not invent a sticky CTA.
- **CTA Placement:** Hero, campaign/interlude, and seller-story block
- **Section Order:** 1. Lime hero, 2. Asphalt trust strip, 3. Category doors, 4. New products, 5. Campaign/interlude, 6. Best sellers on Asphalt, 7. Story/seller CTA, 8. Footer

---

## Anti-Patterns (Do NOT Use)

- ❌ Generic navy/blue palette or replacing Lime/Asphalt with unrelated brand colors
- ❌ Cormorant/Montserrat or external Google Fonts in place of Archivo/Manrope
- ❌ Rounded, shadow-heavy cards or gradient decoration that conflicts with the crisp poster blocks
- ❌ Using Lime text or thin Lime borders on a light surface

### Additional Forbidden Patterns

- ❌ **Emojis as icons** — Use SVG icons (Heroicons, Lucide, Simple Icons)
- ❌ **Missing cursor:pointer** — All clickable elements must have cursor:pointer
- ❌ **Layout-shifting hovers** — Avoid scale transforms that shift layout
- ❌ **Low contrast text** — Maintain 4.5:1 minimum contrast ratio
- ❌ **Instant state changes** — Always use transitions (150-300ms)
- ❌ **Invisible focus states** — Focus states must be visible for a11y

---

## Pre-Delivery Checklist

Before delivering any UI code, verify:

- [ ] No emojis used as icons (use SVG instead)
- [ ] All icons from consistent icon set (Heroicons/Lucide)
- [ ] `cursor-pointer` on all clickable elements
- [ ] Hover states with smooth transitions (150-300ms)
- [ ] Light mode: text contrast 4.5:1 minimum
- [ ] Focus states visible for keyboard navigation
- [ ] `prefers-reduced-motion` respected
- [ ] Responsive: 375px, 768px, 1024px, 1440px
- [ ] No content hidden behind fixed navbars
- [ ] No horizontal scroll on mobile
