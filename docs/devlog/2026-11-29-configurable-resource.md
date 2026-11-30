# 2026-11-29 — Configurable pages resource (slug, navigation)

## Reported
Trying the plugin in a real host app (a Filament 5 / Laravel 13 conference site): the app already has its own `PageResource` for `App\Models\Page`. Both resources derived the slug `pages`, so `admin/pages` and the `filament.admin.resources.pages.*` route names collided.

## Changes
- `PageBuilderPlugin`: `slug()`, `navigationLabel()`, `navigationGroup()`, `navigationSort()` (+ getters).
- `PageResource` reads them from the plugin on the current (or given) panel and falls back to the defaults when the plugin isn't registered there.
- Default slug is now `page-builder/pages` (was the derived `pages`). It matches the existing `page-builder/canvas/{record}` route prefix.
- Docs: README, `installing-locally.md` step 4.

## Verification
- `tests/Feature/PluginTest.php`: default slug, URL and list page; options change slug, label, group and sort.
- `make test` (48 passed), `make lint`, `make analyse`: clean.

## Open
- Only checked against Filament 5 locally (`getSlug(?Panel $panel = null)` has the same signature in 4).

## Later the same day: host-owned model (ADR-0007)
Second trial finding: the host already had a `Page` model/table/resource, so the package's own table was the wrong default.
- `HasPageBuilderContent` is now the contract (`getPageBuilderContent/Title/Theme`, `setPageBuilderContent`, `pageBuilderContentColumn`, `scopePageBuilderPublished`); `Contracts\PageBuilderModel` types it. Controllers, `EditContent` and the public route use only these.
- `EditContent` took `$page->theme` straight from the attribute; now `getPageBuilderTheme()`.
- Canvas authorises via `Filament::getModelResource($page)`; `->resource(false)`; `EditContentAction`; migration only for the package model.
- Workbench: `Article` model (column `layout`, `is_live` flag) + `ArticleResource` + `EditArticleContent`; `tests/Feature/HostModelTest.php`.
- `make analyse` now passes `--memory-limit=1G` (128M crashed once the project grew).
- `make test` 52 passed, lint, analyse clean.
