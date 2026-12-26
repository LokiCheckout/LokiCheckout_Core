# Memoize the customer in CustomerProvider

- Date: 2026-12-26
- Status: Accepted

## Context
`LokiCheckout\Core\Util\CustomerProvider::getCustomer()` called `CustomerRepositoryInterface::getById()` on every
call. `getAddresses()`, `getDefaultShippingAddressId()` and `getDefaultBillingAddressId()` all use it, so a single
checkout render loaded the same customer several times.

## Decision
`CustomerProvider` keeps the loaded `CustomerInterface` in a private per-customer-id array. The key is the customer
id from the customer session, resolved on every call, so a different session customer id loads that customer
instead of returning a stale one. A failing `getById()` throws and caches nothing.

## Consequences
- Backward compatibility: public API and constructor are unchanged; returned values are the same.
- `CustomerProvider` is a shared instance, so changes to the customer (for example a changed default address)
  made after the first read in the same request are not seen by it until the next request.
- No DI, config, schema or template change.

## Upgrade notes
None.
