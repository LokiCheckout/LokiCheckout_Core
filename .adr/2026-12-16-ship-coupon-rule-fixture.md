# Ship the registered coupon rule fixture

- Date: 2026-12-16
- Status: Accepted

## Context
`etc/di.xml` registers `LokiCheckout\Core\Test\Playwright\Fixture\CouponRule` with the functional test module. The Core distribution archive excluded the class, so Magento could not construct the test configuration action when the functional test module was installed.

## Decision
Include `Test/Playwright/Fixture/CouponRule.php` in distribution archives as an exception to the test exclusion. Keep its class name and DI registration unchanged and leave the rest of the test suite out of the archive.

## Consequences
Source and distribution installs can both resolve the registered fixture. This does not change checkout behavior or add a runtime dependency on the functional test module.
