# Silence HTML parse errors when sanitizing checkout agreements

- Date: 2026-12-22
- Status: Accepted

## Context
`Magento\Framework\Escaper::escapeHtml()` with an allowlist turns every libxml warning into an exception and
logs it as `CRITICAL`. Malformed HTML in an active checkout agreement (for example a `<ul>` closed by `</ol>`)
therefore added a CRITICAL log entry on every checkout render, although libxml recovers and the content still renders.

## Decision
The HTML sanitization moved from `view/frontend/templates/checkout/other/agreement/modal/content.phtml` into the
view model `LokiCheckout\Core\Component\Checkout\Other\Agreements\AgreementContent::sanitizeHtml()`. It still calls
`Escaper::escapeHtml()` with the same allowlist, but enables `libxml_use_internal_errors()` around the call, clears
the collected errors and restores the previous state. Malformed content is recovered silently and nothing is logged.
Tag and attribute filtering is unchanged. Logging the parse errors at a lower level was considered and rejected
to avoid log noise on every render.

## Consequences
- Backward compatibility: output for valid HTML is unchanged; malformed HTML renders as before, without CRITICAL logs.
- New class `AgreementContent` (view model, resolved via `ViewModelFactory`); no DI, config, schema or API change.
- Templates: `content.phtml` now uses `$viewModelFactory`; theme overrides of this template can keep calling the
  escaper directly, but then keep the CRITICAL log noise.

## Upgrade notes
Agreement content should still be valid HTML. Invalid nesting is repaired by libxml, so the result may differ from
what the merchant intended, and is no longer reported in the logs.
