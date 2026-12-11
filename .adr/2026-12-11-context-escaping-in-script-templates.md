# Use context-appropriate escaping in script templates

- Date: 2026-12-11
- Status: Accepted

## Context
Several templates printed values inside JavaScript string literals, or inside a JavaScript regular expression
literal, using `Escaper::escapeHtml()`. HTML escaping does not escape backslashes or line breaks, and HTML entities
are not decoded inside `<script>` elements, so it is the wrong escaping for these contexts.

## Decision
- Values inside JavaScript strings now use `Escaper::escapeJs()`: `script/checkout-store.phtml` (theme, current
  step), `script/directive/money-directive.phtml` (locale, currency), `script/validator/email.phtml`,
  `script/validator/number.phtml`, `script/validator/postcode.phtml`, `script/component/newsletter-component.phtml`
  and `script/component-partial/login-component-partial.phtml` (translated messages).
- `script/validator/postcode.phtml` no longer writes each postcode pattern into a regular expression literal. The
  patterns are passed as one JSON object (encoded with `JSON_HEX_*` flags) and turned into `RegExp` objects in
  JavaScript.
- Alpine attributes filled from block data use `escapeHtmlAttr()` (`checkout/login/form.phtml`) or an integer cast
  (`checkout/other/agreement.phtml`).

## Consequences
- Backward compatibility: none for the rendered behavior; the `postcodePatterns` object has the same structure.
- Templates and layout: the templates listed above changed; theme overrides should apply the same escaping.
- Behavior: translations containing quotes or other special characters are now shown correctly in JavaScript
  messages instead of as HTML entities.

## Upgrade notes
Themes overriding `script/validator/postcode.phtml` should switch to the JSON-based pattern list.
