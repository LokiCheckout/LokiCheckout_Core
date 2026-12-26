# Reuse checkout configuration objects

- Date: 2026-12-26
- Status: Accepted

## Context
Checkout sorting and CSS rendering repeatedly built the same skin and grid layout objects from XML and searched for the applicable country grid.

## Decision
Build each XML object map once per config instance, on first use. Discard both maps when the XML data is merged or reset. Cache the selected grid by layout name and resolved country ID, replacing the cached selections when the layout object changes. Read store settings and the quote country on each call so store changes and address edits are reflected immediately.

## Consequences
Repeated lookups reuse the same immutable definitions until XML data changes. Grid fallback order and the generated CSS stay the same. The memoized objects are held in memory only.
