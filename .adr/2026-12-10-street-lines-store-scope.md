# Read the number of street lines in store scope

- Date: 2026-12-10
- Status: Accepted

## Context
The setting `customer/address/street_lines` can be set per website, and Magento applies that value in its own address forms. The checkout read it in three places without a scope: `LokiCheckout\Core\Util\StreetLinesFactory::getNumberOfStreetLines()`, `LokiCheckout\Core\Component\Checkout\Address\StreetLine\StreetLineRepository::getValue()` and `LokiCheckout\Core\Component\Checkout\Address\StreetLine\StreetLineViewModel::isAllowRendering()`. Without a scope, `ScopeConfigInterface::getValue()` returns only the global default, so the checkout ignored website and store overrides.

## Decision
All three reads now pass `Magento\Store\Model\ScopeInterface::SCOPE_STORE`, the same scope `LokiCheckout\Core\Config\Config` already uses. Changing only the factory would make it split the street into a different number of lines than the number of fields rendered, so the three reads were changed together.

## Consequences
- Backward compatibility: no change to method signatures, templates or layout.
- Configuration: `customer/address/street_lines` is now read for the current store, so website and store values apply.
- Behavior: shops with a website- or store-level override now get that number of street fields in the checkout, and the street is split and joined using the same number.

## Upgrade notes
Check any website- or store-level value of `customer/address/street_lines`: after upgrading, it applies to the checkout as well. Integration tests that set this value with a `ConfigFixture` must use the store scope (`'store', 'default'`), because a default-scope fixture no longer reaches the store-scoped read.
