# Stack order summary item details on small screens

- Date: 2026-12-13
- Status: Accepted

## Context
At narrow checkout widths the product image leaves too little room for two
equal columns. Prices and quantity controls can overflow their cells even
when the page itself has no horizontal scrollbar.

## Decision
Use a single column for the item detail list in
`view/frontend/templates/checkout/sidebar/items/item.phtml` below the `sm`
breakpoint. Each value follows its label and can use the full available width.

## Consequences
Items take more vertical space on small screens. The existing two-column
layout from `sm` upwards is unchanged. Themes overriding this template need
to apply the same grid change to benefit from the fix.
