# ADR-0001: Typed node tree (rows → columns → blocks) as the content model

**Status:** accepted · 2026-11-26

## Context
The editor needs rows, resizable columns and blocks. Filament's `Builder` field stores a flat list of `{type, data}`, which cannot express layout, and it edits through forms, not the rendered page.

## Decision
Store one JSON document: a tree of nodes with ULID ids. Rows contain columns, columns contain blocks. Columns hold a mobile-first, per-breakpoint `span` on a 12-grid. The tree is wrapped in an immutable `Document` whose pure operations are the only way to change it. Structural nodes (row/column) and blocks share the node shape, so nesting can be allowed later without a schema change.

## Consequences
+ The editor, tests and any future API share one set of tested operations (resize keeps rows at 12, etc.).
+ Stable ids make canvas ↔ panel messaging trivial.
− JSON is not queryable per block (acceptable; revisit with a projection table if search is needed).
− Block props schema changes need `Block::upgrade()` + the stored per-node `v`.
