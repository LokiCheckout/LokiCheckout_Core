# Check the date of birth age limits against calendar birthdays

- Date: 2026-12-30
- Status: Accepted

## Context
`LokiCheckout\Core\Validator\Component\DobValidator` counted a year as 365 days. Leap days were ignored, so a customer could pass the minimum age several days before their birthday, and the date picker bounds in `DobViewModel` were off in the same way.

## Decision
Age limits are compared as calendar dates. A customer reaches an age on their birthday; someone born on 29 February reaches it on 1 March in non-leap years. The validator exposes the allowed bounds so that the date picker and the validation share one calculation.

## Consequences
- Backward compatibility: no breaking changes.
- New public methods: `DobValidator::getEarliestDateOfBirth()` and `DobValidator::getLatestDateOfBirth()`.
- Behavior: results differ only for dates of birth within a few weeks of the minimum or maximum age boundary. The `min` and `max` attributes of the date of birth field shift accordingly.
