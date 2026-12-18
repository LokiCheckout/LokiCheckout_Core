# Name the checkout login dialog

- Date: 2026-12-18
- Status: Accepted

## Context
The native login dialog in `view/frontend/templates/checkout/login/form.phtml` had a dialog role but no accessible name.

## Decision
Give the dialog a translated “Sign In” label through `aria-label`. The label describes the dialog even when a skin uses different wording on the trigger. Keep the existing visual layout and native modal behavior.

## Consequences
Assistive technology can identify the dialog as sign-in. Theme overrides of this template should preserve an accessible dialog name.
