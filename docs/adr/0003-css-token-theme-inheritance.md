# ADR-0003: Blocks inherit the site theme through layers, tokens and class maps

**Status:** accepted · 2026-11-26

## Context
Package-owned blocks must look native on arbitrary sites (Tailwind 4, Bootstrap-like, hand-written CSS) without anyone editing block views.

## Decision
1. Package CSS lives in `@layer page-builder`, so any unlayered site CSS wins. Only structure is opinionated; typography/colour inherit.
2. Remaining visual choices read `--pb-*` custom properties with `inherit`/system-colour fallbacks. A `Theme` supplies token values (config or class); a Tailwind 4 adapter maps tokens to `@theme` variables.
3. A theme can map element keys to the site's own component classes (`button.primary → btn btn-primary`). When mapped, the package's classes are **not emitted**, so the site's component CSS is never fought.
4. A `Theme` also provides site stylesheets/scripts and a layout, shared by the public page and the canvas.
5. Exception: button rules are unlayered (specificity 0,1,1) because sites style `a {}` globally and would otherwise erase button colours (found in the first browser run, see devlog).

## Consequences
+ Zero edits to blocks for a themed look; per-page themes are a config name.
− Visual fidelity for exotic sites relies on tokens/class maps; documented escape hatches: `css_class` field and publishable views.
