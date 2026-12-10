# Read the address field visibility settings in store scope

- Date: 2026-12-10
- Status: Accepted

## Context
The settings `customer/address/company_show`, `customer/address/prefix_show`, `customer/address/taxvat_show`, `customer/address/gender_show` and `customer/address/dob_show` can be set per website. The `isRequired()` methods of `LokiCheckout\Core\Component\Checkout\Address\Company\CompanyViewModel`, `LokiCheckout\Core\Component\Checkout\Address\Prefix\PrefixViewModel`, `LokiCheckout\Core\Component\Checkout\Address\VatId\VatIdViewModel`, `LokiCheckout\Core\Component\Checkout\Customer\Gender\GenderViewModel` and `LokiCheckout\Core\Component\Checkout\Customer\Dob\DobViewModel` read them without a scope, so only the global default applied. This is the same problem that `2026-12-10-street-lines-store-scope.md` fixed for `customer/address/street_lines`.

## Decision
All five reads now pass `Magento\Store\Model\ScopeInterface::SCOPE_STORE`, consistent with the street lines reads and `LokiCheckout\Core\Config\Config`.

## Consequences
- Backward compatibility: no change to method signatures, templates or layout.
- Configuration: the five `customer/address/*_show` settings are now read for the current store, so website and store values apply.
- Behavior: whether company, prefix, VAT ID, gender and date of birth are required in the checkout now follows website- and store-level overrides.

## Upgrade notes
Check any website- or store-level value of these settings: after upgrading, it applies to the checkout as well. Integration tests that set these values with a `ConfigFixture` must use the store scope (`'store', 'default'`).
