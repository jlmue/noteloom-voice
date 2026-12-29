# jlmueller AI Guidelines: UX & Accessibility

These jlmueller AI guidelines apply to every user-facing change, whatever the frontend framework.

## Corporate Identity

Every change must fit seamlessly into the existing UI. Study similar components first, then match their spacing, typography, colors, borders, shadows and container patterns. Your changes should be indistinguishable from the original codebase.

## Standards

- **Accessibility**: WCAG 2.1 AA, keyboard navigation, screen-reader support, text contrast of at least 4.5:1 and contrast of at least 3:1 for UI components (borders, icons, focus rings).
- **Responsive**: mobile-first (sm → md → lg → xl → 2xl) with the default breakpoints sm:640 md:768 lg:1024 xl:1280 2xl:1536. No custom breakpoints. Touch targets are at least 44×44px on mobile.
- **Performance**: cached computed values, lazy-loaded images, skeleton screens, no unnecessary re-renders.

## UX Standards

| Principle                  | Implementation                                                  |
| -------------------------- | --------------------------------------------------------------- |
| **Instant Feedback**       | Every action gets an immediate visual response. No dead clicks. |
| **Progressive Disclosure** | Essential information first, details on demand.                 |
| **Predictable Patterns**   | Similar actions work the same way everywhere.                   |
| **Error Prevention**       | Disable invalid actions and guide users to success.             |
| **Recovery Paths**         | Every error has a clear "fix it" action.                        |
| **Contextual Help**        | Tooltips and hints where they are needed, not buried in docs.   |

Before you design a component, answer these questions:

1. What is the user trying to do?
2. What is their context (mobile on the go, or at a desktop)?
3. Which information matters most?
4. What action comes next?

## States

- **Loading**: skeleton screens that match the shape of the content (6–8 items), not a full-page spinner.
- **Empty**: a helpful message plus an action (for example "Clear filters").
- **Error**: a clear recovery action.
- **Success**: a clear confirmation.
- **Micro-interactions**: transitions, hover states and click feedback. No static, lifeless UI.

## Accessibility

- Semantic HTML (`<main>`, `<nav>`, `<article>`, `<section>`)
- `alt` text on every image, plus `loading="lazy"` on images below the fold
- Every form field has a matching label (`for`/`id`)
- Icon-only buttons have an `aria-label`
- Errors use `role="alert"` or `aria-live="polite"`; loading regions use `aria-busy="true"` with `aria-live="polite"`
- Everything is keyboard operable (Tab, Enter, Space), with a visible focus ring (`focus-visible:ring-2`)
- Buttons for actions, links for navigation. Never use a clickable `<div>` as a button.

## Tailwind Class Order

Order classes as **Layout → Spacing → Visual → Interactive → Responsive**:

```html
<div
    class="flex flex-col items-center justify-between space-y-2 rounded-lg border bg-card p-4 shadow-sm transition-shadow hover:shadow-md"
>
```

## Design Decisions

1. Study the existing patterns in the codebase first.
2. Prefer clarity over cleverness.
3. Check the design in your head on mobile, tablet and desktop.
4. Consider the user's daily workflow: what they do most often must be the fastest.

## UX Checklist

- [ ] First-time user: immediately understandable?
- [ ] Repeat user: is there a faster path for power users?
- [ ] Mobile: usable with thumbs on a small screen?
- [ ] Error case: clear recovery action?
- [ ] Empty case: helpful message plus an action?
- [ ] Loading case: skeleton matching the content's shape?
- [ ] Success case: clear confirmation?
