# Align checkout column spans with the grid breakpoint

- Date: 2026-12-13
- Status: Accepted

## Context
At 800 CSS pixels the checkout steps spanned two columns in a single-column grid.
The browser created an implicit column, leaving the order summary narrower than the steps.

## Decision
Use `lg:col-span-2` in `view/frontend/templates/theme/default/checkout.phtml`
and `view/frontend/templates/theme/onestep/checkout.phtml` so the steps span two
columns only when the parent grid switches to three columns.

## Consequences
The summary stacks at full width below the large breakpoint, including when
desktop zoom reduces the available width. The wide layout still uses two columns
for the steps and one for the summary.

## Upgrade notes
Rebuild the storefront CSS or deploy a matching stylesheet that includes
`lg:col-span-2`. Older precompiled stylesheets without this utility leave the
steps only one column wide on desktop. Themes overriding either template should
also align the breakpoints.
