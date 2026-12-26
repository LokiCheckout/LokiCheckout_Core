# Cache empty shipping method results per request

- Date: 2026-12-26
- Status: Accepted

## Context
`ShippingMethodsRepository::getShippingMethods()` only cached a non-empty list (`$this->shippingMethods !== []`).
Every call that ended in an empty list (virtual quote, no items, no shipping country, a `StateException` or
`NoSuchEntityException`, or no rates) repeated the work: it set `collect_shipping_rates` again, collected the totals
and asked the shipping method management for rates. The repository is called several times per render (view model,
`getValue()`, `sanitizeShippingMethod()`, `getDefaultShippingMethod()`), so this was repeated within one request.
`FixFreeShippingSubtotalPlugin` also fetched the quote and its totals again for every `freeshipping` method.

## Decision
`ShippingMethodsRepository` now keeps the result in a nullable array (`null` means not computed), so an empty list is
cached as well. The cache is tied to a key built from the quote ID, shipping country, postcode and items count, and is
recomputed as soon as one of these changes. The second `collectTotals()` after requesting the rates is kept on purpose:
requesting rates resets the shipping amount, and that call restores the fees of the total collectors.
`FixFreeShippingSubtotalPlugin` now determines the (tax-inclusive) subtotal once, lazily, for the first
`freeshipping` method, and reads the quote totals only when tax is included.

## Consequences
- Backward compatibility: no API, DI, config or schema change. Plugins on `getShippingMethods()` still run on every call.
- An error from a failed rates request is added to the global message registry once per cache key instead of once per call.
- Changes to other rate inputs than the key (quantities, region, carrier specific data) made after the first call in
  a request are not noticed, as was already the case for a non-empty list.
- The 2 + 7 rate collections in `PERFORMANCE.md` are counted per response. Reading the code shows one collection per
  uncached call plus intentional recollections after method or coupon changes, and no collection that can be shown
  to be redundant without a runtime trace. They are left untouched.

## Upgrade notes
Code that changes the shipping address or cart after calling `getShippingMethods()` in the same request should change
a key field (country, postcode, items count) or use a new repository instance to get a fresh list.
