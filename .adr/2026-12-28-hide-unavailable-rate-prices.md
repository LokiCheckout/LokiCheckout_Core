# Hide prices for unavailable shipping rates

- Date: 2026-12-28
- Status: Accepted

## Context

Magento can return an unavailable rate with an error message and a zero price. The shipping amount template labeled that row “Free,” even though the shopper could not choose it.

## Decision

Render the price in the standard shipping-method amount template only when the rate is available. Leave the error row and its message visible.

## Consequences

- Selectable rates retain the same prices and free-shipping labels.
- Themes overriding `checkout/shipping/shipping-methods/item/amount.phtml` can apply the same availability check.
