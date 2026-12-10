# Look up related address fields within the same address block

- Date: 2026-12-10
- Status: Accepted

## Context
The postcode validator in `view/frontend/templates/script/validator/postcode.phtml` looked up the country with
`Alpine.store('LokiCheckout').getComponentByFieldNameAndStep('country_id', component.step)`, which returns the
first `country_id` component of a step. In the multi-step skin every step holds a single address, so this worked.
In the `onestep` skin both the shipping and the billing address live in step `one`, so the billing postcode was
validated against the shipping country.

## Decision
Add `getSiblingComponentByFieldName(component, fieldName)` to the `LokiCheckout` Alpine store in
`view/frontend/templates/script/checkout-store.phtml`. It returns the component with the given field name in the
same step whose `blockId` shares the parent block prefix of the given component (for example
`loki-checkout.billing.address.`). When no such sibling exists, it falls back to the first matching component of
the step, preserving the previous behavior for custom blocks. Matching on `blockId` (the layout name) was chosen
over `elementId`, because it does not depend on how field names are converted into DOM IDs.

The postcode validator now uses this helper.

## Consequences
- Backward compatibility: none; `getComponentByFieldNameAndStep()` is unchanged.
- Templates and layout: `script/checkout-store.phtml` and `script/validator/postcode.phtml` changed; themes overriding
  these templates should add the new store method and use it in the validator.
- Behavior: in the `onestep` skin, the billing postcode is validated against the billing country and the shipping
  postcode against the shipping country.

## Upgrade notes
Third-party components that look up a related field of the same address (like `country_id`) should prefer
`Alpine.store('LokiCheckout').getSiblingComponentByFieldName(component, 'country_id')` over
`getComponentByFieldNameAndStep()`.
