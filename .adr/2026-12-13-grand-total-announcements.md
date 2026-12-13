# Announce changes to the checkout grand total

- Date: 2026-12-13
- Status: Accepted

## Context
Checkout refreshes can replace the totals without moving focus. Making the whole breakdown live would repeat unchanged rows and could replace the live region itself.

## Decision
Keep an initially empty, polite, atomic status region in `checkout/sidebar.phtml`, outside the refreshed totals. `loki_checkout_script.xml` loads `script/grand-total-status.phtml`, which compares the displayed grand total after `loki-components.ajax.done` with the previous amount. It uses the rendered label and price to preserve translation and currency formatting.

## Consequences
Initial rendering and unchanged amounts stay silent. A changed amount updates the status without moving focus. Theme overrides of `checkout/sidebar.phtml` must retain the status inside the aside, and overrides of `checkout/sidebar/totals/grand_total.phtml` must retain the label `dt` followed by `dd[data-code="grand_total"]` to support announcements.
