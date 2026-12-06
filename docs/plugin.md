# Plugin reference

## `PageBuilderPlugin`

`Qowwa\PageBuilder\PageBuilderPlugin`, plugin id `page-builder`.

```php
PageBuilderPlugin::make()
    ->slug('builder-pages')
    ->navigationLabel('Builder pages')
    ->navigationGroup('Content')
    ->navigationSort(2);
```

| Method | Default | Effect |
|---|---|---|
| `make()` | | A new instance, resolved from the container |
| `get()` | | The instance registered on the current panel |
| `slug(string)` / `getSlug()` | `page-builder/pages` | URL segment of the pages resource. Surrounding slashes are trimmed |
| `navigationLabel(string)` / `getNavigationLabel()` | `Pages` | Menu label |
| `navigationGroup(?string)` / `getNavigationGroup()` | none | Menu group |
| `navigationSort(?int)` / `getNavigationSort()` | none | Menu order |
| `resource(bool $register = true)` | `true` | `false` skips the bundled resource, for [your own page model](host-model.md). The editor route is still registered |
| `blocks(array $classes)` | `[]` | Extra block classes, available in the editor and on public pages. You can also list blocks in the [config](configuration.md) |

## Service provider

`PageBuilderServiceProvider` is auto-discovered (package name `page-builder`). It:

- merges `config/page-builder.php`, registers views under `page-builder::` and loads the routes;
- binds `BlockRegistry`, `ThemeResolver` and `Renderer` as singletons;
- loads the migration when `page-builder.model` is the bundled `Page`;
- registers `config('page-builder.blocks')` at boot. A class that does not extend `Blocks\Block` throws `InvalidArgumentException`.

Publish tags: `page-builder-config`, `page-builder-views` and `page-builder-translations`. The migration is loaded from the package and is not publishable.

## Routes

| Name | Method and URI | Access |
|---|---|---|
| `page-builder.show` | `GET /{route.prefix}/{slug}` | `route.middleware`; published pages only |
| `filament.{panel}.page-builder.canvas` | `GET /{panel path}/page-builder/canvas/{record}` | Panel authentication, and the resource's `canEdit()` |

The editor canvas response sends `X-Frame-Options: SAMEORIGIN` and `Cache-Control: no-store`, and renders the current user's draft if there is one.

## Resource

`Filament\Resources\PageResource` has the pages `index`, `create`, `edit` and `content`.

- **Form:** title (fills an empty slug), slug (unique; letters, numbers, dashes and underscores), status (`draft` or `published`), theme, published at.
- **Table:** title, slug, status, updated. Actions: Edit and Duplicate.

## Actions

| Class | Default name | Behaviour |
|---|---|---|
| `Filament\Actions\EditContentAction` | `editContent` | Links to the current resource's `content` page |
| `Filament\Actions\DuplicatePageAction` | `duplicatePage` | Confirms, saves `replicateForPageBuilder()`, and redirects to the copy's `content` page. Hidden for users who cannot create pages (the resource's `canCreate()`) |

Both need a resource that has a `content` page.

## Editor page

`Filament\Resources\PageResource\Pages\EditContent` is made to be subclassed: set `protected static string $resource`.

| Member | Purpose |
|---|---|
| `public array $tree`, `$dirty`, `$canUndo`, `$canRedo` | Livewire state |
| `addRow(?int $index)`, `addColumn(string $rowId)`, `resizeColumn(string $id, int $span, string $bp = 'md')` | Layout |
| `insertBlock(string $columnId, string $type, ?int $index)` | Returns the new id, or `''` if refused |
| `moveNode(string $id, int $dir)`, `duplicateNode(string $id)`, `removeNode(string $id)` | Node operations |
| `undo()`, `redo()`, `save()`, `discard()` | History and saving |
| `addBlockAction()`, `settingsAction()`, `deleteAction()` | Modals |

## Drafts and history

Drafts and undo history are kept in the cache for 6 hours, per user and page, under `page-builder:draft:{user}:{page}` and `page-builder:history:{user}:{page}`. History holds 50 steps. Map link lookups are cached for an hour under `page-builder:map:*`.

## Extension points

- Blocks: [Writing your own blocks](custom-blocks.md)
- Themes: [Theming](theming.md) and `Contracts\Theme`
- Page model: [Using your own page model](host-model.md)
- Content: [Document API](document-api.md)
- Views: publish `page-builder-views`, see [Upgrading](upgrading.md)
