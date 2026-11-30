# Architecture

## Goals
1. Editors see and manipulate a **live render of the real page**, not a form.
2. Blocks are **owned by the package, styled by the site**: no component edits are needed to match a website's look.
3. One render pipeline for editor and visitors, so what you edit is what ships.

## Layers

```
 Filament panel (admin chrome)                     Visitor request
 ┌───────────────────────────────┐                ┌─────────────────────────┐
 │ PageResource / EditContent    │                │ routes/web.php          │
 │  Livewire state ($tree)       │                │ ShowPageController      │
 │  Actions: addBlock, settings… │                └───────────┬─────────────┘
 └───────┬───────────▲───────────┘                            │
   postMessage     patch HTML                                 │
 ┌───────▼───────────┴───────────┐                            │
 │ iframe canvas (CanvasController)                           │
 │  site layout + site CSS + data-pb-* + overlay (Shadow DOM) │
 └───────────────┬───────────────┘                            │
                 └───────────────┬────────────────────────────┘
                                 ▼
                      Rendering\Renderer  ── Theme (assets, tokens, classes, layout)
                                 ▼
                       Blocks (Blade views)  ◄── BlockRegistry
                                 ▼
                       Content\Document (JSON tree)
```

## Content model (`src/Content`)

`Document` is an immutable value object holding rows → columns → blocks. Stored as JSON in a `content` column (via `DocumentCast`; any model can opt in with `HasPageBuilderContent`).

```json
{ "version": 1, "nodes": [
  { "id": "01H…", "type": "row", "props": {"gap": "md"}, "children": [
    { "id": "01H…", "type": "column", "props": {"span": {"base": 12, "md": 6}}, "children": [
      { "id": "01H…", "type": "heading", "v": 1, "props": {"text": "Hi", "level": "h2"} } ] } ] } ] }
```

- Every node has a ULID `id`: stable addresses for editor messages.
- 12-column grid. `span` is mobile-first and per breakpoint (`base`, `md` ≥768px, `lg` ≥1024px); a missing key falls back to the smaller one. Below 768px columns stack.
- Operations (`addRow`, `addColumn`, `resizeColumn`, `insertBlock`, `updateProps`, `move`, `duplicate`, `remove`) return a **new** `Document`. `resizeColumn` moves the boundary with the neighbouring column so a row always totals 12 (min 1 per column).
- A block may own children like a column does (container blocks, e.g. `tabs` → `tab` → blocks; [ADR-0008](adr/0008-container-blocks.md)). `syncTabs` renames/reorders/adds/removes tabs in one step and keeps at least two.
- Blocks carry `v`, the props schema version they were saved with, so `Block::upgrade()` can migrate old JSON lazily at render time.

## Blocks (`src/Blocks`, `src/Support/BlockRegistry`)
A block class is the contract between the Filament settings form (`schema()`) and the Blade view that renders it (`view()`). See [blocks.md](blocks.md).

## Theming (`src/Contracts/Theme`, `src/Themes`, `resources/css`)
See [theming.md](theming.md). In short: a `Theme` supplies site stylesheets/scripts, a layout, design tokens and element-class mappings; package CSS is layered under the site's CSS and only structural.

## Renderer (`src/Rendering`)
`Renderer` runs: collect blocks → `upgrade()` stale props → group by type and call `prepare()` once per type (batch loading) → render nodes bottom-up with Blade (`nodes/row`, `nodes/column`, block views).
- `RenderMode::Public`: clean HTML.
- `RenderMode::Canvas`: identical HTML plus `data-pb-id` / `data-pb-type` attributes (and `data-pb-root`). **No extra wrappers**, so layout is pixel-identical. A feature test strips the attributes and compares with the public output.
- Container blocks get their children pre-rendered as `$panels`. `partials/head` inlines the base CSS, the palette/token styles and `resources/js/page-builder.js` (tabs, carousel).
- `Renderer::page()` pushes the HTML through the theme layout, so host headers/footers/fonts apply in both modes.

## Editor (`src/Filament`, `src/Http/Controllers/CanvasController`, `resources/js/canvas.js`)

**Panel side**: `EditContent` is a resource page. Its public `$tree` holds the document; every user intent is a method (`addRow`, `addColumn`, `resizeColumn`, `insertBlock`, `moveNode`, `duplicateNode`, `removeNode`, `undo`, `redo`, `save`, `discard`) that calls a pure `Document` operation through `apply()`. `apply()` stores the draft, re-renders (one row when the change is local, otherwise the whole page) and dispatches `pb-patch`. Modals (add block/row, settings) are Filament Actions whose forms come from `Block::settingsSchema()`.

**Canvas side**: `CanvasController` is registered inside the panel's authenticated routes (`/admin/page-builder/canvas/{record}`), authorised through `PageResource::canEdit`. It renders the draft (or the saved page) in Canvas mode through the site layout and injects `canvas.js` before `</body>`. The overlay (hover/selection outlines, toolbars, "+ Add block" placeholders, column resize handles, "+ Add row") lives in a **Shadow DOM** so site CSS can't break it and it can't leak into the site.

**Protocol**: `window.postMessage({pb: 1, type, …})`, same-origin checks both ways (`origin` and `source`).

| Direction | Type | Payload |
|---|---|---|
| iframe → panel | `ready`, `select` | `id` |
| | `settings`, `remove`, `duplicate` | `id` |
| | `move` | `id`, `dir` (±1) |
| | `add-block` | `columnId`, `index` (null = append) |
| | `add-column` | `rowId` |
| | `resize` | `id` (left column of the boundary), `span`, `bp` |
| | `add-row` | `index` (null = end) |
| | `undo`, `redo` | (keyboard shortcuts pressed inside the canvas) |
| panel → iframe | `patch` | `rowId` (null = whole page), `html`, `full` |
| | `select` | `id` |

**Undo/redo**: `Editor\History` keeps per user + page snapshot stacks in the cache (50 steps). `apply()` pushes the previous document for every user action (a drag-resize is one action: the canvas sends a single `resize` on release); `undo()`/`redo()` re-apply without recording. History is cleared on save and discard.

**Audience**: editors are non-technical (ADR-0006). Nothing in the editor asks for CSS, ratios or code.

**Drafts**: unsaved state is cached per user + page (`Editor\Draft`), so reloading the canvas or the page never loses work; `save` writes the model and clears the draft, `discard` clears it.

## Extension points
- `PageBuilderPlugin::make()->blocks([...])` and `config('page-builder.blocks')`
- Themes: config arrays or any class implementing `Contracts\Theme`
- Swappable page model via `config('page-builder.model')` (`HasPageBuilderContent` trait)
- Publishable views (`page-builder-views`) for per-block markup overrides
