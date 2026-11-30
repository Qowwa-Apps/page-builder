# ADR-0008: Container blocks (Tabs hold real blocks)

**Status:** accepted · 2026-11-30

## Context
Until now only a *column* held blocks, and blocks were leaves. The Tabs block needs each tab to hold ordinary blocks (images, buttons, text…), so a block must be able to own children.

## Decision
- A block node may carry `children`, exactly like a column. Tabs is `tabs` → `tab` → blocks:
  `{type:'tabs', props:{align}, children:[{type:'tab', props:{title}, children:[…blocks]}, …]}`.
- `Document` knows two kinds of block holders (`BLOCK_CONTAINERS = column, tab`). `insertBlock` accepts either and refuses a container block inside a tab (no tabs in tabs: depth stays bounded and the canvas stays understandable).
- Tab titles live on the child nodes, so tab changes are a pure `Document` operation, `syncTabs`, which renames, reorders, adds and removes in one step. The minimum of two tabs is enforced in `Document` (`MIN_TABS`), not just in the form.
- `Block` gets `isContainer()`, `defaultChildren()`, `settingsState()` and `applySettings()` so the settings form can translate between its fields and the tree. `applySettings` returns a new `Document`, so a settings change that touches children is still ONE undo step.
- `Renderer` pre-renders a container's children and passes them to its view as `$panels` (`id`, `title`, `html`, `pb`). Each tab is rendered through the same node routine as every other node, so the canvas gets `data-pb-*` on it and the public/canvas parity test still holds.
- The canvas treats a tab like a column (empty placeholder, "+ Block", move left/right). Inactive panels are hidden, so `canvas.js` reveals the panel that holds a selected node and restores each tabs block's active tab after a patch.
- Tabs behaviour (switching, arrow keys) lives in `resources/js/page-builder.js`, which is inlined by the head partial like the base CSS: no build step for hosts, and delegated events survive the editor's HTML patches.

## Consequences
+ Tabs hold anything; the same mechanism will carry nested rows (roadmap v0.2) and other containers (columns inside a card, etc.).
+ Content stays one JSON tree; duplicate, move, undo and the draft cache work unchanged.
− Every walk of the tree must handle children on blocks (the renderer's context walk now does).
− Hidden panels need editor awareness (reveal/restore), a small amount of canvas code.
