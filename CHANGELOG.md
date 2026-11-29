# Changelog
All notable changes to this project are documented here. Format: [Keep a Changelog](https://keepachangelog.com), versioning: SemVer.

## [Unreleased]
### Fixed
- `make serve` no longer dies after 5 minutes (Composer process timeout disabled for the serve script).
- Column resize: the grip no longer disappears under the cursor, an interrupted drag no longer freezes the editor, and columns no longer jump when released.
- Selected device tab was invisible (invalid `rgb(oklch…)` colour + hover overriding the active state).
- "Add row" crashed with a TypeError (numeric option key cast to int).

### Changed
- Editors are treated as non-technical (ADR-0006): no CSS class field, no ratio presets, plain-language settings, friendly delete confirmation.
- New rows start as one full-width column; columns are sized only by dragging the (now visible) grips.
- Block settings open automatically after adding a block; settings title names the block.

### Added
- Undo/redo (toolbar + keyboard, also inside the canvas), 50 steps per page and user.
- Blocks: Quote, List, Video, Card, FAQ/Accordion, Gallery, Divider. Block categories in the picker.
- "+ Add row" between rows; Delete/Escape shortcuts in the canvas.
- Round "+" on the edge of the active row and "+ Column" in the column toolbar.
- `docs/installing-locally.md`: trying the plugin in an existing Sail app via a Composer path repository.

### Added
- Content model: `Document` tree (rows → columns → blocks) with pure operations (add row/column, resize, insert, move, duplicate, remove, update props) and an Eloquent cast.
- Block contract + registry; blocks: heading, text, image, button, spacer.
- Theme layer: `Theme` contract, config theme, `--pb-*` design tokens, per-element class mapping, Tailwind 4 adapter.
- Renderer shared by the public page and the editor canvas (`RenderMode::Public|Canvas`).
- Public page route (`/pages/{slug}`) and `Page` model + migration.
- Filament `PageResource` and the live editor: iframe canvas, Shadow-DOM overlay, add row/column/block, settings slide-over, column resize handles, move/duplicate/delete, device preview, drafts, save/discard.
- Docker dev environment, Workbench app with two sample site themes, Pest test suite.
