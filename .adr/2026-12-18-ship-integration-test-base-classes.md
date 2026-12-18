# Ship integration test base classes and fixtures

- Date: 2026-12-18
- Status: Accepted

## Context
Compatibility modules extend `LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase` and use the data fixtures in `LokiCheckout\Core\Test\Fixture` in their own integration tests. Since the `.gitattributes` file excludes `/Test/*` from distribution archives, installing Core as a dist package left these classes out, so those integration test suites failed with `Class "LokiCheckout\Core\Test\Integration\LokiCheckoutTestCase" not found`.

## Decision
Include `Test/Integration` and `Test/Fixture` in distribution archives as exceptions to the test exclusion. The remaining test folders stay excluded.

## Consequences
Modules depending on Core can run their integration tests against a dist install of Core. The archive grows by the size of the Core integration tests. No runtime behavior changes.
