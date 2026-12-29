# Changelog
All notable changes to this project are documented here. Format: [Keep a Changelog](https://keepachangelog.com), versioning: SemVer.

## [Unreleased]

## [0.1.2] - 2026-12-29
### Changed
- Minimum PHP is now 8.3. On PHP 8.2 Composer refuses to install Filament's `openspout/openspout` dependency, because the version that fixes its [security advisory](https://github.com/openspout/openspout/security/advisories/GHSA-84qc-g7hh-cwgg) needs PHP 8.3.

### Documentation
- Security policy (`.github/SECURITY.md`) with a private way to report vulnerabilities.

## [0.1.1] - 2026-12-06
### Documentation
- Complete user documentation: a short README and guides under `docs/`.

### Fixed
- Blocks registered with `PageBuilderPlugin::blocks()` now render on public pages (they were registered only for panel requests).
- The Duplicate action respects the resource's `create` permission.
- The editor re-checks edit permission on every request, so a revoked permission takes effect at once.
- The package migration can no longer be published, which made `php artisan migrate` fail with "table already exists".
- The editor's `tree` is locked against browser changes, and malformed stored or submitted nodes are dropped when content is loaded.
- Moving, duplicating or resizing an item that no longer exists shows a notice instead of an error.
- Links typed as `www.example.com` become `https://www.example.com`.
- The Card button follows the theme's `button.solid.primary` class mapping.
- Primary and secondary colours defer to `--pb-primary` and `--pb-secondary` set in CSS, and the Tailwind adapter now sets tokens on `.pb-page`, so its colours and gaps apply.

### Changed
- Minimum Filament is now 4.17.1 (Filament 4) or 5.12.1 (Filament 5). Earlier releases have published security advisories, including ones for the rich-text editor and action authorization that this plugin relies on.
- Minimum Laravel is now 12. Laravel 11 releases all have open security advisories, which makes them uninstallable with default Composer settings, so they could not be tested.
- Laravel 13 is now tested (Testbench 11, Pest 4), together with Filament 4 and 5 and a lowest-versions run. The CI matrix lists each combination explicitly.
- `composer.json`: removed `minimum-stability: dev`, added `homepage` and `support`.

### Added
- Translations: every editor-facing string (toolbar, notices, dialogs, block settings and names, the on-page editing controls, default content of new blocks) now comes from language files (`page-builder-translations` publish tag). English is included and is the fallback.
- `LICENSE.md` (MIT).

## [0.1.0] - 2026-12-01
### Added
- Theme palette (`palette` in a theme config, default Primary and Secondary): colour choice on Heading and a palette-limited text colour button on Text.
- Image: size (Small to Full width) and position; never shown wider than the real picture.
- Video: Dailymotion, Loom and Wistia next to YouTube and Vimeo; size and position; the shape option is removed (always wide, props upgraded to v2).
- New blocks: Image carousel, Tabs (holds blocks, at least two tabs, bar centred by default) and Google Map (share link, any Google Maps link or coordinates, no API key).
- `resources/js/page-builder.js` (inlined with the base CSS) for tabs and the carousel.
- Image carousel takes many pictures in one upload (version 2; carousels saved with per-picture slides are converted, their descriptions/captions are dropped).
- Block hooks `isContainer`, `defaultChildren`, `settingsState`, `applySettings`, `prepareSettings`; `Document::syncTabs`.
- Duplicate a page: `Filament\Actions\DuplicatePageAction` copies it as a draft (title "… (copy)", unique `-copy` slug) and opens the copy in the editor. Models control the copy through `replicateForPageBuilder()` / `makePageBuilderDraft()`. Included in the package resource's list and edit page.
- Bring your own page model: `Contracts\PageBuilderModel` + `HasPageBuilderContent` (content column, title, theme and publish rule are overridable), `PageBuilderPlugin::resource(false)`, `Filament\Actions\EditContentAction`, and `EditContent` is subclassable for a host resource. The package migration only runs for the package's own `Page` model.
- Plugin options `slug()`, `navigationLabel()`, `navigationGroup()`, `navigationSort()` for the pages resource. The default slug is now `page-builder/pages`, so it no longer collides with a host app's own `pages` resource.
- Undo/redo (toolbar + keyboard, also inside the canvas), 50 steps per page and user.
- Blocks: Quote, List, Video, Card, FAQ/Accordion, Gallery, Divider. Block categories in the picker.
- "+ Add row" between rows; Delete/Escape shortcuts in the canvas.
- Round "+" on the edge of the active row and "+ Column" in the column toolbar.
- Content model: `Document` tree (rows → columns → blocks) with pure operations (add row/column, resize, insert, move, duplicate, remove, update props) and an Eloquent cast.
- Block contract + registry; blocks: heading, text, image, button, spacer.
- Theme layer: `Theme` contract, config theme, `--pb-*` design tokens, per-element class mapping, Tailwind 4 adapter.
- Renderer shared by the public page and the editor canvas (`RenderMode::Public|Canvas`).
- Public page route (`/pages/{slug}`) and `Page` model + migration.
- Filament `PageResource` and the live editor: iframe canvas, Shadow-DOM overlay, add row/column/block, settings slide-over, column resize handles, move/duplicate/delete, device preview, drafts, save/discard.
- Docker dev environment, Workbench app with two sample site themes, Pest test suite.

### Changed
- Button: the single `variant` setting (Main / Subtle / Outline) is split into **Colour** (any theme palette colour) and **Style** (Solid / Subtle / Outline). Props upgrade to v2: `primary` becomes solid + primary, `secondary` becomes solid + secondary, `outline` becomes outline + primary. Theme class keys are now `button.{style}.{colour}`; the old keys still work. `button` now adds to the button classes instead of replacing them.
- Quote, List (check marks), Tabs and Image carousel get a palette **Colour** setting (default Primary).
- Palette entries carry `on` (text colour on top) and `swatch` (admin preview colour). The palette CSS adds `--pb-on-color-*` and `.pb-accent-*` rules.
- Theme tokens and palette variables are declared on `.pb-page` instead of `:root`, so they can reference variables your layout defines on a wrapper, and a `block-gap` token now applies.
- Canvas overlay (outlines, toolbar, add buttons) uses the Filament panel's primary colour instead of a fixed indigo.
- The Composer dist archive no longer ships development files (tests, workbench, docs, Docker and tooling config) via `.gitattributes` `export-ignore`.
- Editors are treated as non-technical: no CSS class field, no ratio presets, plain-language settings, friendly delete confirmation.
- New rows start as one full-width column; columns are sized only by dragging the (now visible) grips.
- Block settings open automatically after adding a block; settings title names the block.

### Fixed
- The settings form of a block saved with an older `$version` now shows and saves the upgraded props (`Document::upgradeBlock()`), instead of keeping stale keys.
- Canvas: thin blocks (divider, small spacers) are easy to hover, click and double-click: the pointer gets a margin around them and their outline is drawn at least 24px thick.
- `make serve` no longer dies after 5 minutes (Composer process timeout disabled for the serve script).
- Column resize: the grip no longer disappears under the cursor, an interrupted drag no longer freezes the editor, and columns no longer jump when released.
- Selected device tab was invisible (invalid `rgb(oklch…)` colour + hover overriding the active state).
- "Add row" crashed with a TypeError (numeric option key cast to int).
