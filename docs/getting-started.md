# Getting started

## Requirements

| | |
|---|---|
| PHP | 8.2 or newer (Laravel 13 needs 8.3) |
| Filament | 4 or 5, with at least one panel |
| Laravel | 11.28+ or 12. Composer also allows 13, which the package's own tests do not yet cover |
| Cache | A persistent store (`database`, `redis`, `file`). Drafts and undo history live there; `array` loses them |
| Storage | A disk with public URLs for uploads (default `public`) |

## Install

```bash
composer require qowwa-apps/page-builder
php artisan migrate
php artisan storage:link
```

The migration runs from the package and creates the `page_builder_pages` table. **Do not publish the migration**: it is loaded from the package, and a published copy makes `php artisan migrate` fail with "table already exists".

## Register the plugin

```php
use Qowwa\PageBuilder\PageBuilderPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugin(PageBuilderPlugin::make());
}
```

A **Pages** item appears in the panel, at `/admin/page-builder/pages` on a panel whose path is `admin`. Create a page and you land in the visual editor.

Optionally publish the config:

```bash
php artisan vendor:publish --tag=page-builder-config
```

## Make it look like your site

The editor canvas is an iframe that loads **your site's** assets, not the Filament theme. Point the default theme at your stylesheet and layout in `config/page-builder.php`:

```php
'themes' => [
    'default' => [
        'stylesheets' => ['/css/site.css'],
        'layout'      => 'layouts.page',
    ],
],
```

See [Theming](theming.md) for tokens, the colour palette and your own component classes.

## Public pages

The bundled route `GET /pages/{slug}` (route name `page-builder.show`) serves a page when its `status` is `published` and `published_at` is empty or in the past. Anything else returns 404.

To serve pages from your own route, set `route.enabled` to `false` in the config and render them yourself:

```php
use Qowwa\PageBuilder\Rendering\Renderer;
use Qowwa\PageBuilder\Themes\ThemeResolver;

Route::get('/{slug}', function (string $slug, Renderer $renderer, ThemeResolver $themes) {
    $page = \Qowwa\PageBuilder\Models\Page::query()->pageBuilderPublished()->where('slug', $slug)->firstOrFail();

    return $renderer->page(
        $page->getPageBuilderContent(),
        $page->getPageBuilderTitle(),
        theme: $themes->resolve($page->getPageBuilderTheme()),
    );
});
```

## Next steps

- [Using the editor](using-the-editor.md)
- [Blocks](blocks.md)
- [Theming](theming.md)
- [Using your own page model](host-model.md)
- [Authorization and security](authorization.md)
