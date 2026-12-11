# Sanitize payment and shipment icon output

- Date: 2026-12-11
- Status: Accepted

## Context
Payment and shipment icons come from icon resolvers (`LokiCheckout\Core\Payment\Icon\IconResolverInterface` and
`LokiCheckout\Core\Shipment\Icon\IconResolverInterface`) that live in many third-party modules. The view models
`LokiCheckout\Core\ViewModel\PaymentMethodIcon` and `LokiCheckout\Core\ViewModel\ShipmentMethodIcon` returned the
resolver output unchanged, and the templates `checkout/payment/payment-methods/icon.phtml` and
`checkout/shipping/shipping-methods/icon.phtml` print it unescaped. A resolver that built its HTML from carrier, PSP
or configuration data could therefore inject scripts into the checkout page.

## Decision
Both view models now pass the resolved icon through the new `LokiCheckout\Core\Util\Html\IconSanitizer`. The
sanitizer parses the markup with DOM (XML first, HTML as a fallback) and keeps only an allowlist:

- elements: `img`, `span`, `div`, `picture`, `source` and the SVG shape, gradient, filter, text and animation elements;
- attributes: everything except event handlers (`on*`), Alpine.js directives (`x-*` other than `x-ignore`, `@*`,
  `:*`), `srcset`, and `style` values with script-like CSS;
- URLs (`href`, `xlink:href`, `src`): relative, `http(s)`, fragments and `data:image/*` only;
- SVG `attributeName` only for presentation attributes, so animations can't target links.

Disallowed elements are removed with their content; comments are dropped. Magento's `Escaper::escapeHtml()` was
rejected, because it removes `img` and all SVG attributes except `id`, `class`, `href`, `title` and `style`.

## Consequences
- Backward compatibility: icons are no longer printed byte-for-byte. Self-closing tags are normalized
  (`<img ... />` becomes `<img .../>`), and SVG comments, `<a>`, `<script>`, `<foreignObject>` and unknown elements are
  removed. All SVG icons in the Loki modules render unchanged apart from comments.
- Changed method signatures: `PaymentMethodIcon::__construct()` and `ShipmentMethodIcon::__construct()` got a new
  required argument `IconSanitizer $iconSanitizer` before `bool $enabled`. Code creating these view models via DI is
  not affected; code calling `new` or subclassing them must pass the sanitizer.
- Templates and layout: none.
- Configuration, DB schema, DI, events, API: none.
- Behavior: plugins on `getIcon()` (after-plugins) still see and can change the sanitized output.

## Upgrade notes
Icon resolvers should return output built with `IconResolverContext::getIconOutput()`, `getIconAsset()` or
`Loki\Components\Util\Block\ImageRenderer`. Resolvers returning custom markup should check that it only uses the
allowed elements listed above.
