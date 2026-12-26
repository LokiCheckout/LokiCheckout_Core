# Reuse payment method availability within a checkout request

- Date: 2026-12-26
- Status: Accepted

## Context
`PaymentMethodsRepository::getPaymentMethods()` can run several times in one
checkout request. Each call to Magento's payment method manager reloads the
quote and repeats payment method availability checks.

## Decision
Keep one filtered list on the repository instance for the current quote ID,
grand total, and base grand total. Discard the list and its derived default
when those values change or the repository sets or clears the payment method.

## Consequences
Repeated reads of the same quote state reuse the list, including an empty
result. The cache stays within the checkout request and preserves the existing
zero-total filtering and explicit availability check before saving a method.
