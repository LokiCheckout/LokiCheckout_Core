# Preserve repeated carrier errors in the checkout

- Date: 2026-12-28
- Status: Accepted

## Context

Magento can return multiple unavailable rates for the same carrier without a method code. Indexing the rates only by carrier and method code silently discarded earlier error rows.

## Decision

Reserve each shipping-method key for selectable rates. Give an unavailable row a separate display key when its usual key would overlap another row. Pass the display key to the item template so duplicate disabled controls have distinct IDs without changing their carrier or method codes.

## Consequences

- Carrier errors remain in their original order. Existing selectable method codes, values and IDs are unchanged.
- Themes overriding the shipping method list and item templates should pass the `rate_key` block argument and use it in disabled control IDs.
- No additional rate requests or changes to Magento's rate data are needed.
