# UX and Accessibility Guidelines

## Navigation
- Users should understand where they are and how to return.
- Prefer clear labels: Shop, Sneakers, Hoodies, About, Search, Cart.
- Keep top-level navigation limited.

## Product discovery
- Make category, filter, and sort controls understandable.
- Preserve filter selections when practical.
- Provide a useful no-results state.
- Product cards must expose essential information without hover.

## Purchase flow
- Make size and color selection explicit.
- Prevent unavailable variants from being added.
- Confirm successful add-to-cart actions.
- Provide loading, error, empty, and success states.
- Preserve cart contents according to the application's data architecture.

## Forms
- Use visible labels and clear required-field indicators.
- Validate near the field and explain how to fix errors.
- Preserve user input after recoverable errors.
- Do not communicate status through color alone.

## Accessibility
- Use semantic HTML and accessible shadcn/ui primitives.
- Support keyboard navigation and visible focus states.
- Provide meaningful alt text for product and editorial images.
- Maintain sufficient text/background contrast.
- Give icon-only buttons accessible names.
- Respect reduced-motion preferences.

## Motion
- Keep transitions subtle and purposeful.
- Use motion to clarify state changes, not as decoration.
- Avoid motion that interferes with shopping.
