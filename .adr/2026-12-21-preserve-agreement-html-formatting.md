# Preserve structural formatting in HTML checkout agreements

- Date: 2026-12-21
- Status: Accepted

## Context
The [agreement HTML sanitization decision](2026-12-11-sanitize-agreement-html-content.md)
removed tables along with unsupported markup. This made structured content such
as address tables harder to read because the cells no longer rendered separately.

## Decision
Extend the tag allowlist in
`view/frontend/templates/checkout/other/agreement/modal/content.phtml` to include
basic table elements, horizontal rules, blockquotes, and level-five and level-six
headings. Keep `Magento\Framework\Escaper::escapeHtml()` and its attribute and
URL filtering rather than allowing raw HTML or introducing a configuration flag.

## Consequences
- HTML agreements retain these elements; unsupported tags and attributes remain filtered.
- Plain-text rendering and malformed-HTML logging are unchanged.

## Upgrade notes
Theme overrides of the agreement content template should update their tag
allowlist without bypassing the escaper.
