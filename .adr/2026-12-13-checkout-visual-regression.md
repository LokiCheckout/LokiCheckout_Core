# Compare checkout screenshots by storefront theme

- Date: 2026-12-13
- Status: Accepted

## Context
Functional tests can pass when checkout fields overlap or the layout changes at a responsive breakpoint.

## Decision
Use Playwright locator screenshots of `.loki-checkout` rather than the whole storefront. Separate Luma and Hyvä CSP specs follow the existing CI filename filters and share the same checkout setup. Each captures shipping, billing and one-step checkout at desktop and mobile widths.

## Consequences
CI rejects missing or changed baselines and keeps screenshot differences for seven days. Intentional changes require review of the affected Linux Chromium baselines. No storefront templates, configuration or APIs change.
