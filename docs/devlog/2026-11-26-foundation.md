# 2026-11-26: Foundation (v0.1)

**Goal:** a WordPress/Elementor-style visual builder for Filament: edit rows/columns/blocks on a live render of the page, with blocks that inherit the host site's look.

## Decisions (see ADRs)
- Iframe canvas + Shadow-DOM overlay, panel ↔ canvas via `postMessage` (ADR-0002).
- Node-tree content model with pure operations (ADR-0001).
- Theme inheritance via CSS layers, `--pb-*` tokens, class maps, Tailwind 4 adapter (ADR-0003).
- Filament `^4|^5` (ADR-0004); Docker dev env (ADR-0005).
- Package `qowwa-apps/page-builder`, namespace `Qowwa\PageBuilder` (given by the owner).

## Built
- `Content\Document` + `DocumentCast` + `HasPageBuilderContent`; 8 unit tests (resize invariants, immutability, edges).
- `Blocks\Block` contract, `BlockRegistry`; heading, text, image, button, spacer.
- `Theme` contract, `ConfigTheme`, `ThemeResolver`, `Css` (inlined base CSS + token style), Tailwind adapter.
- `Renderer` (Public/Canvas) with upgrade → prepare → render pipeline; parity test between modes.
- `Page` model, migration (auto-loaded), public route `/pages/{slug}`.
- Filament `PageResource` + `EditContent` editor page; `CanvasController` inside panel-authenticated routes; `canvas.js` overlay (select, toolbar, add block/row/column, resize handles with snapping, move/duplicate/delete, double-click settings); drafts via cache.
- Workbench with two sample sites (`editorial`, `bootstrapish`) and seeded page.

## Verification
- `make test`: 20 tests / 60 assertions, green on Filament 4.17 and Filament 5.12. Pint + Larastan (level 5) clean.
- Real-browser run (headless Chromium via Playwright against the Workbench): login → editor → select block → toolbar → add column (4,4,4) → drag handle (boundary moved by one grid unit) → settings slide-over opens. Screenshots were reviewed by eye.

## Problems found and fixed along the way
| Problem | Cause | Fix |
|---|---|---|
| Resize threw `count(null)` | row path sliced wrongly (`[row,'children',col]`) | slice to the row index only; test added |
| Livewire test: "schema named content does not exist" | public prop `$content` collides with Filament page schema | renamed to `$tree`; noted in CLAUDE.md |
| Filament v5 would not install | `pest-plugin-livewire` v3 pins Livewire ^3 | dropped it (unused) |
| Editor toolbar unstyled | Tailwind utilities in package views aren't in Filament's prebuilt CSS | scoped plain CSS + Filament components |
| "+ Add row" clipped | `left:50%` inside a zero-width overlay host | pixel position from page width |
| Button label invisible on sample site | site `a {color}` (unlayered) beats layered button rules | button rules unlayered; mapped classes replace ours (ADR-0003 §5) |
| Workbench 404 for Filament assets | assets not published | `testbench filament:assets` in `composer serve` |

## Deviations from the approved plan
- Overlay script is **inlined** by the controller instead of an esbuild bundle registered through `FilamentAsset` (no build step needed yet).
- Migration is auto-loaded (`runsMigrations`) rather than a publishable stub.
- Public route defaults to the prefix `/pages` (not a root catch-all) so it can't hijack host routes.
- CI workflow written but not yet run on GitHub (the Filament 4 and 5 matrix was verified locally in Docker). The PHP 8.2 x Filament 5 exclusion is a guess; adjust it.
- `git init` was run; nothing is committed.

## Open questions / known limitations
- Resizing always edits the `md` breakpoint (`lg` overrides set by hand are not editable in the UI); handles are hidden below 768px where columns stack.
- No drag & drop yet (v0.2). Move is via ↑↓ buttons.
- Deleting a column leaves the row total below 12 (no auto-redistribute).
- Draft cache uses the app cache store; with `array` cache drafts don't survive requests (use file/redis/database).
- Rich text is sanitised with `str()->sanitizeHtml()`; confirm its presence/behaviour per Filament minor.
- Playwright walk-through is not yet an automated test.

## Next
CI workflow, undo/redo, drag & drop, `make:page-block`, column removal redistribute, automate the browser smoke test.
