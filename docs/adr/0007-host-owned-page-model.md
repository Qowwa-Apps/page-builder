# ADR-0007: The host can bring its own page model

**Status:** accepted · 2026-11-29

## Context
The package shipped its own `Page` model and `page_builder_pages` table, plus a Filament resource. Trying it in an existing app showed the common case is different: the app already has a `Page` model, a table, a resource, public routes and publishing rules. A second table means migrating twice and two page lists in the admin.

## Decision
- The package talks to a page model only through `Contracts\PageBuilderModel` (content, title, theme), implemented with overridable defaults by the `HasPageBuilderContent` trait. The content column name (`pageBuilderContentColumn()`, default `content`) and the publish rule (`scopePageBuilderPublished()`) are overridable too.
- `config('page-builder.model')` points at the host model. The package migration only runs when that is the package's own `Page`; a host adds its own column with its own migration.
- `PageBuilderPlugin::resource(false)` skips the package's `PageResource`. The host reuses `EditContent` by subclassing it with its own `$resource`, and opens it with `EditContentAction`.
- Controllers authorise through the model's own resource (`Filament::getModelResource()`), not the package's.
- The package resource moved to the default slug `page-builder/pages` and takes `slug()`/`navigationLabel()`/`navigationGroup()`/`navigationSort()`, for hosts that use it next to their own `pages` resource.

- **Duplicate** is a package action (`DuplicatePageAction`), not host code: the copy logic is the same everywhere. The host only says what "draft" means (`makePageBuilderDraft()`) and which pages may be copied. Node ids are copied as-is: they only need to be unique inside one document, and drafts/undo are keyed by page id.
- Templates ("start from a pre-built page") are a later phase on top of the same copy logic.

## Consequences
+ An existing app adopts the builder one page at a time: add a `content` column, keep the old column until every page is moved.
+ No duplicate admin lists or tables.
− More surface to keep stable (the model contract). Tests use a Workbench host model with different column names to hold it.
