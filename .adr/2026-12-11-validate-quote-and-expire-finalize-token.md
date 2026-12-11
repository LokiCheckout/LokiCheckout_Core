# Validate the quote and expire the token in the finalize action

- Date: 2026-12-11
- Status: Accepted

## Context
The finalize action (`LokiCheckout\Core\Controller\Index\Finalize`, route `loki_checkout/index/finalize`) is used
as a return URL by payment integrations. After checking the single-use token of
`LokiCheckout\Core\Step\FinalStep\FinalizeToken`, it submitted the quote right away. Unlike the step forward button,
it did not run the step validation of the checkout first. The token itself stayed valid in the session until it was
used, without any time limit.

## Decision
- `FinalizeToken` stores the creation time of a token in the checkout session. A token older than its lifetime is
  rejected by `validate()` and replaced by a new token in `getToken()`. The lifetime is a new constructor argument
  `lifetime` (seconds, default `3600`), so that slow payment flows can be accommodated via DI.
- `Finalize` validates the quote before submitting it: it runs `LokiCheckout\Core\Step\FinalStep::validate()` and
  the validators of its new constructor argument `validators` (instances of
  `LokiCheckout\Core\Validator\ValidatorInterface`). In `etc/frontend/di.xml` these are the shipping step and
  billing step validators (`LokiCheckout\Core\Validator\VirtualShippingStepValidator`,
  `LokiCheckout\Core\Validator\VirtualBillingStepValidator`). Errors are added as messages and the customer is
  redirected back to the checkout without submitting the quote.

The step validators are injected directly instead of using `LokiCheckout\Core\Step\StepNavigator`, because the
navigator depends on the checkout layout and its components, which are not loaded in the finalize request.

## Consequences
- Backward compatibility: tokens created before this change have no creation time and are treated as expired once;
  a customer returning from a payment provider exactly during the upgrade is sent back to the checkout.
- Changed method signatures: `FinalizeToken::__construct()` and `Finalize::__construct()` have a new optional last
  argument (`int $lifetime = 3600` and `array $validators = []`).
- Configuration, DB schema, DI, events, API: new `validators` argument for `Finalize` in `etc/frontend/di.xml`.
- Behavior: an incomplete quote is no longer submitted via the finalize URL; the customer sees the validation errors
  in the checkout instead. Validators of individual checkout fields are still only run in the checkout itself.

## Upgrade notes
Modules adding their own checkout steps with extra quote validation can add their validator to the `validators`
argument of `LokiCheckout\Core\Controller\Index\Finalize` in `etc/frontend/di.xml`. Payment integrations with flows
that take longer than an hour can raise the `lifetime` argument of `FinalizeToken`.
