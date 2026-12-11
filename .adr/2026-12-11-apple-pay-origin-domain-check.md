# Restrict the Apple Pay merchant validation to store domains

- Date: 2026-12-11
- Status: Accepted

## Context
`LokiCheckout\Core\Component\Base\Payment\ApplePay\ApplePayRepository::saveValue()` passes the `validationUrl` and
`originDomain` posted by the browser to `onValidateMerchant()`, where payment integrations request an Apple Pay
merchant session. The validation URL was already restricted to Apple's payment gateway hosts, but the origin domain
was passed on unchecked, so merchant sessions could be requested for any domain.

## Decision
Add `isValidOriginDomain()`, which only accepts an origin domain that equals the host of one of the store base URLs
(link and web URLs, secure and unsecure). The host list is provided by the new class
`LokiCheckout\Core\Util\StoreHostnames`. The abstract repository receives it via a new optional constructor
argument; when a subclass does not pass it, it is loaded lazily, so existing subclasses keep working.

## Consequences
- Backward compatibility: subclasses are not affected, unless they serve Apple Pay on a domain that is not a store
  base URL.
- Changed method signatures: new `ApplePayRepository::__construct(?StoreHostnames $storeHostnames = null)` and new
  protected method `isValidOriginDomain(string $originDomain): bool`.
- Behavior: merchant validation requests with a foreign origin domain are ignored.

## Upgrade notes
Subclasses that need to allow additional domains can override `isValidOriginDomain()`.
