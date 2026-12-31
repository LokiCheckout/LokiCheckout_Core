# Show the address VAT ID with Magento's storefront VAT visibility

- Date: 2026-12-31
- Status: Accepted

## Context
The `vat_id` blocks were only added to the layout when `customer/address/taxvat_show` was set. That setting is about
the customer account Tax/VAT number, while Magento controls the address VAT number with
`customer/create_account/vat_frontend_visibility` (issue #113).

## Decision
The address VAT ID is enabled when either setting is on, so existing shops keep the field. The `ifconfig` on the two
`vat_id` blocks is removed, because `ifconfig` can't express this rule. `Config::isVatIdEnabled()` holds the rule;
`VatIdViewModel` uses it to decide about rendering. When it is off, the frontend plugin `SkipDisabledVatIdDispatchPlugin`
on `RepositoryDispatcher::dispatch()` ignores values submitted for `VatIdRepository`. Guarding inside
`saveValue()` was rejected, because other modules' plugins on that method would still write and look up data.

## Consequences
- Backward compatibility: no breaking changes
- Templates and layout: `loki-checkout.shipping.address.vat_id` and `loki-checkout.billing.address.vat_id` are now
  always part of the layout, but not rendered when both settings are off
- DI: new frontend plugin `LokiCheckout_Core::skipDisabledVatIdDispatch`
- Configuration: `customer/create_account/vat_frontend_visibility` now also enables the field
- Behavior: whether the VAT ID is required still depends on `customer/address/taxvat_show` and the address attribute

## Upgrade notes
Modules that add blocks next to `vat_id` or save its value should not assume `taxvat_show` is the only setting
that enables it; use `Config::isVatIdEnabled()`.
