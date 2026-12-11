# Add layout handle and grid fallback for an empty country

- Date: 2026-12-11
- Status: Accepted

## Context
Modules like `LokiCheckout_EmptyCountry` customize the address form for a quote without a selected country, using the
layout handle `loki_checkout_country_unknown` and a grid with `countryId="UNKNOWN"` in `etc/loki_checkout.xml`.
Neither ever activated: `LokiCheckout\Core\Layout\CountrySpecificLayoutHandler::get()` returned the handles unchanged
when both the shipping and billing country were empty, and `LokiCheckout\Core\Config\Config::getGrid()` skipped the
country lookup for an empty country (`GridLayout::getGridByCountryId('')` throws). Because `LokiCheckout\Core\Filter\CountryId`
limits a saved country to two letters, the value `UNKNOWN` can also never come from the quote itself.

An empty country only reaches these classes when the store has no default country: `CheckoutState::parseQuote()`
fills empty address countries with `general/country/default`.

## Decision
Core treats an empty country (with an existing quote) as the reserved country ID `unknown`
(`CountrySpecificLayoutHandler::UNKNOWN_COUNTRY_ID`):

- `CountrySpecificLayoutHandler::get()` adds `loki_checkout_country_unknown`,
  `loki_checkout_billing_address_country_unknown` and the matching `loki_checkout_skin_*` / `loki_checkout_address_*`
  variants. No shipping handle is added, as with other quotes without a shipping country.
- `removeCurrentCountryHandles()` also removes `*_country_unknown` handles, so a stale handle from the page (for
  instance in AJAX requests) is replaced once a country is selected.
- `Config::getGrid()` looks up the grid with `countryId="UNKNOWN"` for an empty country and falls back to the
  `default` grid as before when no such grid exists.

Doing this in Core instead of in `LokiCheckout_EmptyCountry` keeps that module declarative (no plugin on `Config`).

## Consequences
- Backward compatibility: no method signatures changed. Pages for a quote without any country now get the extra
  `*_country_unknown` handles; without layout files for these handles nothing changes.
- Behavior: when no quote exists the handles stay unchanged, as before. When an empty country is used and no
  `UNKNOWN` grid is defined, the `default` grid is still used.

## Upgrade notes
Third-party modules can target a checkout without a selected country with `loki_checkout_country_unknown.xml` layout
files and a `<grid countryId="UNKNOWN">` in `etc/loki_checkout.xml`.
