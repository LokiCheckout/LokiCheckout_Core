# Require the Components release that reloads stale checkout pages

- Date: 2027-01-01
- Status: Accepted

## Context
Logging in through the checkout login modal, or a customer group change, invalidates the AJAX signatures rendered into the open page. From `loki/magento2-components` 2.13.1 the server answers such a request with HTTP 409 and the page reloads itself. With older releases the checkout does not recover on its own, while `composer.json` still allowed them to be installed.

From 2.13.2 an update that is first rejected with "Invalid Form Key" after such a login is retried, so that it reaches that reload.

## Decision
Require `loki/magento2-components` `^2.13.2`. Implementing a separate reload in the checkout module was not chosen, because the behavior belongs to Components, which renders and verifies the signatures.

## Consequences
- Backward compatibility: installations pinned to Components older than 2.13.2 can no longer install this release without also upgrading Components.
- Behavior: after a modal login, the next checkout update reloads the page and later updates succeed.

## Upgrade notes
Upgrade `loki/magento2-components` together with this module.
