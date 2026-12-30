# Reset the cached default country after each request

- Date: 2026-12-30
- Status: Accepted

## Context
`CheckoutState` reads `general/country/default` once and keeps it. The instance is shared, so in a long-running application process a value read for one request or store view would be reused for later ones.

## Decision
`LokiCheckout\Core\ViewModel\CheckoutState` implements `Magento\Framework\ObjectManager\ResetAfterRequestInterface`. `_resetState()` discards only the cached default country. The existing `reset()` method, which clears quotes and totals within a request, is unchanged. The interface exists since Magento 2.4.7, so the module now requires that version instead of supporting older versions through a separate mechanism.

## Consequences
- Backward compatibility: breaking; Magento 2.4.6 and older are no longer supported.
- Changed method signatures: new `CheckoutState::_resetState(): void`.
- Configuration, DB schema, DI, events, API: `magento/framework` requirement raised from `^103.0` to `^103.0.7`.
- Behavior: the default country is read again for every request. Cached quotes and totals are not affected.

## Upgrade notes
Upgrade to Magento 2.4.7 or newer before updating. Subclasses of `CheckoutState` must not declare an incompatible `_resetState()` method.
