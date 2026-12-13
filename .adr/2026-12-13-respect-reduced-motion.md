# Respect reduced motion in checkout

- Date: 2026-12-13
- Status: Accepted

## Context
The checkout animated the loading icon and declared a tooltip transition regardless of the shopper's motion preference. A theme could also make the scroll to the top of a checkout step smooth.

## Decision
Use `motion-safe:animate-spin` in `view/frontend/templates/form/button/step-forward-button-icon.phtml` and limit the transition in `view/frontend/tailwind/tooltip.css` to `prefers-reduced-motion: no-preference`. In `view/frontend/templates/script/component/progress-bar-component.phtml`, check the preference on each step change and scroll instantly when motion is reduced.

## Consequences
The loading icon stays visible while busy. Normal scrolling still follows the theme. No global rule affects third-party components. Themes overriding these templates should merge the changes and rebuild their Tailwind CSS.
