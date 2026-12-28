# Preserve Luma postcode configuration

- Date: 2026-12-28
- Status: Accepted

## Context

Loki Checkout trims postcode patterns from Magento's composite checkout configuration to reduce its payload. The cleanup also ran when Loki Checkout was disabled for the store, leaving Magento's Luma postcode validator without the patterns it expects.

## Decision

Use the store-scoped Loki Checkout enable setting in `CleanCompositeConfigProviderPlugin` before removing `postCodes`. Keep trimming the payload when Loki Checkout is enabled and leave the configuration untouched otherwise.

## Consequences

- Luma retains Magento's postcode patterns when Loki Checkout is disabled.
- Loki Checkout retains the existing smaller payload when enabled.
- Magento DI supplies `LokiCheckout\Core\Config\Config` to the plugin constructor.
