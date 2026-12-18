# Separate the terms control and hide decorative payment icons

- Date: 2026-12-18
- Status: Accepted

## Context
On checkout, payment icons can repeat the visible radio labels. Agreement text and its modal trigger shared a checkbox label, and the trigger had no native keyboard behavior.

## Decision
Hide the icon from assistive technology in the payment radio template while leaving the radio and its visible title exposed. Keep the agreement checkbox and its text inside a label, and put a native “View terms” button outside that label.

## Consequences
Payment resolver interfaces and icon rendering elsewhere do not change. Agreement checkbox text can still contain permitted formatting; anchors in that text are rendered as text instead of separate interactive controls. Theme overrides should keep the checkbox label and dialog trigger separate.
