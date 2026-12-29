# Confirm payment returns with POST

- Date: 2026-12-29
- Status: Accepted

## Context
Payment providers return the shopper to `loki_checkout/index/finalize`. Previously, opening that URL could complete the order immediately.

## Decision
Keep the existing return URL and show an uncached confirmation form on GET without consuming the return token. Submit the form to the same URL with POST. `Finalize::execute()` requires a Magento form key and consumes the existing single-use return token before validating and submitting the quote.

## Consequences
- Existing provider return URLs and configured checkout validators remain valid. Shoppers confirm the order on the storefront after returning from the provider.
- `Finalize::__construct()` takes the HTTP request and receives the page factory and form-key validator through dependency injection. `Finalize::execute()` can now also return a page result.
- `view/frontend/layout/loki_checkout_index_finalize.xml` renders `checkout/finalize.phtml`. Theme overrides must keep the POST method, form key and return token in the form, and keep the page uncached.
