# Changelog
All notable changes to this project are documented here. Format: [Keep a Changelog](https://keepachangelog.com), versioning: SemVer.

## [Unreleased]
### Changed
- Button: the single `variant` setting (Main / Subtle / Outline) is split into **Colour** (any theme palette colour) and **Style** (Solid / Subtle / Outline). Props upgrade to v2: `primary` becomes solid + primary, `secondary` becomes solid + secondary, `outline` becomes outline + primary. Theme class keys are now `button.{style}.{colour}`; the old keys still work. `button` now adds to the button classes instead of replacing them.
- Quote, List (check marks), Tabs and Image carousel get a palette **Colour** setting (default Primary).
- Palette entries carry `on` (text colour on top) and `swatch` (admin preview colour). The palette CSS adds `--pb-on-color-*` and `.pb-accent-*` rules.
- Theme tokens and palette variables are declared on `.pb-page` instead of `:root`, so they can reference variables your layout defines on a wrapper, and a `block-gap` token now applies.
- Canvas overlay (outlines, toolbar, add buttons) uses the Filament panel's primary colour instead of a fixed indigo.
- The Composer dist archive no longer ships development files (tests, workbench, docs, Docker and tooling config) via `.gitattributes` `export-ignore`.

### Fixed
- The settings form of a block saved with an older `$version` now shows and saves the upgraded props (`Document::upgradeBlock()`), instead of keeping stale keys.

### Fixed
- Canvas: thin blocks (divider, small spacers) are easy to hover, click and double-click: the pointer gets a margin around them and their outline is drawn at least 24px thick.

### Added (blocks)
- Theme palette (`palette` in a theme config, default Primary and Secondary): colour choice on Heading and a palette-limited text colour button on Text.
- Image: size (Small to Full width) and position; never shown wider than the real picture.
- Video: Dailymotion, Loom and Wistia next to YouTube and Vimeo; size and position; the shape option is removed (always wide, props upgraded to v2).
- New blocks: Image carousel, Tabs (holds blocks, at least two tabs, bar centred by default; ADR-0008) and Google Map (share link, any Google Maps link or coordinates, no API key).
- `resources/js/page-builder.js` (inlined with the base CSS) for tabs and the carousel.
- Image carousel takes many pictures in one upload (version 2; carousels saved with per-picture slides are converted, their descriptions/captions are dropped).
- Block hooks `isContainer`, `defaultChildren`, `settingsState`, `applySettings`, `prepareSettings`; `Document::syncTabs`.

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
- Duplicate a page: `Filament\Actions\DuplicatePageAction` copies it as a draft (title "… (copy)", unique `-copy` slug) and opens the copy in the editor. Models control the copy through `replicateForPageBuilder()` / `makePageBuilderDraft()`. Included in the package resource's list and edit page.
- Bring your own page model: `Contracts\PageBuilderModel` + `HasPageBuilderContent` (content column, title, theme and publish rule are overridable), `PageBuilderPlugin::resource(false)`, `Filament\Actions\EditContentAction`, and `EditContent` is subclassable for a host resource (ADR-0007). The package migration only runs for the package's own `Page` model.
- Plugin options `slug()`, `navigationLabel()`, `navigationGroup()`, `navigationSort()` for the pages resource. The default slug is now `page-builder/pages`, so it no longer collides with a host app's own `pages` resource.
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
