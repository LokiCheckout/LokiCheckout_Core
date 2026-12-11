# Only add CSP nonces to scripts of script templates

- Date: 2026-12-11
- Status: Accepted

## Context
`LokiCheckout\Core\Plugin\AddCspInlineScriptsPlugin` (an `afterToHtml` plugin on
`Magento\Framework\View\Element\Template`) passed the output of every block whose layout name starts with `loki`
to `Yireo\CspUtilities\Util\ReplaceInlineScripts::replace()`. That method trusts every `<script>` in the HTML and
adds a nonce or hash to it. Content blocks (agreements, addresses, cart items, payment and shipping method blocks)
may contain HTML that does not come from a developer-authored template, for instance admin-supplied content or
child blocks of other modules. Any script in that HTML would be allowed by a strict Content Security Policy.

## Decision
The plugin now only processes `loki*` blocks whose template is a script template, matching
`<Vendor>_<Module>::script/...`. All inline scripts of LokiCheckout_Core already live in `view/frontend/templates/script/`,
and so do nearly all scripts of other Loki modules. Content templates are no longer processed.

A stricter marker-based approach (only scripts carrying a marker attribute) was considered, but would have broken
the inline scripts of many dependent modules at once under a strict CSP. Restricting to script templates closes the
problem for content blocks while keeping the existing convention working.

## Consequences
- Backward compatibility: inline scripts in `loki*` blocks with a template outside `::script/` no longer receive a
  CSP nonce or hash.
- Changed method signatures: none.
- Templates and layout: none changed.
- Configuration, DB schema, DI, events, API: none; the plugin registration is unchanged.
- Behavior: under a strict CSP, scripts injected into content blocks of the checkout are blocked.

## Upgrade notes
Third-party modules that render inline scripts in `loki*` blocks should move those scripts into a template under
`view/frontend/templates/script/`, or add their block to the `allowedBlocks` argument of
`Yireo\CspUtilities\Plugin\AddCspInlineScripts`, or mark the script with the `Yireo\CspUtilities\ViewModel\CspMarker`
attribute together with the `csp_utilities` block argument.
