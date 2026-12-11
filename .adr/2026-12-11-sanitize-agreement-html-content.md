# Sanitize HTML content of checkout agreements

- Date: 2026-12-11
- Status: Accepted

## Context
Checkout agreements (Stores > Terms and Conditions) can be marked as HTML. The template
`view/frontend/templates/checkout/other/agreement/modal/content.phtml` printed that content without any escaping.
Any markup in it, including scripts, iframes and event handler attributes, ended up on the checkout page, where
payment data is entered.

## Decision
HTML agreement content is now passed through `Magento\Framework\Escaper::escapeHtml()` with an allowlist of
formatting tags (`p`, `br`, `ul`, `ol`, `li`, `strong`, `em`, `b`, `i`, `u`, `a`, `span`, `div`, `h1`-`h4`).
The escaper also limits attributes to `id`, `class`, `href`, `title` and `style`, and removes `javascript:` and
similar schemes from links. A configuration flag to keep raw output was considered and rejected, because agreement
texts do not need active content.

## Consequences
- Backward compatibility: scripts, iframes, forms, images, tables and other non-formatting markup in HTML
  agreements are no longer rendered in the checkout.
- Changed method signatures: none.
- Templates and layout: `view/frontend/templates/checkout/other/agreement/modal/content.phtml` changed; theme
  overrides of this template should apply the same escaping.
- Configuration, DB schema, DI, events, API: none.
- Behavior: plain-text agreements are rendered as before.

## Upgrade notes
Merchants relying on other HTML tags in agreement texts should simplify the content to the allowed formatting tags,
or link to a CMS page for richer content.
