# Reject unavailable shipping rates at order placement

- Date: 2026-12-28
- Status: Accepted

## Context

Magento quote addresses can contain error rows alongside selectable shipping rates. When no method was selected, `FinalStep::submit()` could use the first row and place an order with an error rate as its shipping method.

## Decision

Refresh rates with Magento's quote totals collectors before placing a physical order. Keep the requested method only if it is still selectable. When no method was requested, retain the first-rate fallback but skip unavailable rows and recalculate totals for the chosen rate. Recheck if a checkout task changes the shipping destination or method. If no valid method is found, redirect the shopper to checkout with an error.

## Consequences

- A stale selection is rejected rather than silently switched to another method.
- Virtual orders do not need shipping rates.
- Physical orders require a selectable rate from the current quote address.
