# Measure checkout performance with an opt-in test fixture

- Date: 2026-12-13
- Status: Accepted

## Context
Browser request counts cannot show how often shipping rates are recalculated.
Also, checking an already selected shipping option does not measure a method change.

## Decision
Run `Test/Playwright/performance-test.spec.ts` only with `CHECKOUT_BENCHMARK=1`.
Keep the order and shipping-switch scenarios separate. Register `Benchmark_RateCounter`
only in disposable test installations. Its frontend plugins count calls to
`Shipping::collectRates` and `Flatrate::collectRates` for marked requests and
return the counts in response headers.

## Consequences
The benchmark needs an isolated store, both themes and test orders. Normal
installations have no new plugins, schema changes or checkout behavior changes.
The carrier-specific measurement covers flat rate, not every possible carrier.
