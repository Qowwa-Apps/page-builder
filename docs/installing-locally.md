# Try the plugin in an existing project (local, Laravel Sail)

Use this to test the plugin inside a real app **before it is published**. Composer links the plugin folder into the app (a *path repository*), so edits you make in this repo show up in the app immediately: no reinstall, no asset publishing (the canvas script is inlined by `CanvasController`).

Requirements of the host app: PHP 8.2+, Laravel 11.28+ or 12, Filament 4 or 5 with at least one panel.

## 1. Make the plugin folder visible inside the Sail container

Sail runs Composer inside the `laravel.test` container, which only sees the app folder. Mount the plugin into it. In the **host app's** `docker-compose.yml` (or `compose.yaml`):

```yaml
services:
  laravel.test:
    volumes:
      - '.:/var/www/html'
      - '/absolute/path/to/filament-plugins/page-builder:/var/www/html/packages/page-builder'
```

Add `/packages` to the host app's `.gitignore`, then recreate the container:

```bash
sail down && sail up -d
sail exec laravel.test ls packages/page-builder   # should list composer.json, src/, ...
```

## 2. Point Composer at it

In the host app's `composer.json`:

```json
"repositories": [
    { "type": "path", "url": "packages/page-builder", "options": { "symlink": true } }
]
```

Then:

```bash
sail composer require qowwa-apps/page-builder:@dev
```

`@dev` is needed because the plugin has no tagged release yet. If Composer still complains about stability, add `"minimum-stability": "dev", "prefer-stable": true` to the host app.

## 3. Database

```bash
sail artisan migrate
```

The plugin registers its migration automatically (`page_builder_pages` table).

## 4. Register the plugin on your panel

`app/Providers/Filament/AdminPanelProvider.php`:

```php
use Qowwa\PageBuilder\PageBuilderPlugin;

return $panel
    // ...
    ->plugin(PageBuilderPlugin::make());
```

A **Pages** item appears in the panel. Create a page, then click **Edit content** to open the visual editor.

The resource lives at `/admin/page-builder/pages`, so it doesn't collide with a host `Pages` resource. Move or rename it from the plugin:

```php
PageBuilderPlugin::make()
    ->slug('builder-pages')            // /admin/builder-pages
    ->navigationLabel('Builder pages')
    ->navigationGroup('Content')
    ->navigationSort(2);
```

### Already have a page model? Use it

If the app already has a `Page` model and resource, don't use the package's table or resource. Add a JSON column, then:

```php
// config/page-builder.php
'model' => App\Models\Page::class,
'route' => ['enabled' => false],   // keep your own routes
```

```php
use Qowwa\PageBuilder\Content\HasPageBuilderContent;
use Qowwa\PageBuilder\Contracts\PageBuilderModel;

class Page extends Model implements PageBuilderModel
{
    use HasPageBuilderContent;

    // Only if your columns differ from the defaults (content / title / theme / status):
    public function pageBuilderContentColumn(): string { return 'builder_content'; }

    public function scopePageBuilderPublished(Builder $query): Builder { return $query->published(); }

    // What a duplicated page looks like when it is not public (default: status = draft):
    public function makePageBuilderDraft(): void { $this->is_published = false; }
}
```

Register the plugin without its own resource, and reuse the editor in yours:

```php
$panel->plugin(PageBuilderPlugin::make()->resource(false));

// app/Filament/Resources/Pages/Pages/EditPageContent.php
class EditPageContent extends \Qowwa\PageBuilder\Filament\Resources\PageResource\Pages\EditContent
{
    protected static string $resource = PageResource::class;
}

// PageResource::getPages(): add  'content' => EditPageContent::route('/{record}/content')
// EditPage::getHeaderActions(): add  \Qowwa\PageBuilder\Filament\Actions\EditContentAction::make()
// and \Qowwa\PageBuilder\Filament\Actions\DuplicatePageAction::make() (header and/or table row action)
```

Render it in your own page view with `app(Qowwa\PageBuilder\Rendering\Renderer::class)->render($page->getPageBuilderContent(), theme: ...)`. See ADR-0007.

## 5. Make blocks look like your site (recommended)

```bash
sail artisan vendor:publish --tag=page-builder-config
```

In `config/page-builder.php`, point the default theme at your site's CSS and layout:

```php
'themes' => [
    'default' => [
        'stylesheets' => ['/build/assets/app.css'],   // or Vite::asset('resources/css/app.css')
        'layout'      => 'layouts.site',              // your public layout; include page-builder::partials.head in <head>
        'tokens'      => ['primary' => 'var(--color-brand-600)'],
        'classes'     => ['button.primary' => 'btn btn-primary'],
    ],
],
```

Run `sail npm run build` (or keep `sail npm run dev` running) so the stylesheet exists. Full guide: [theming.md](theming.md).

Published pages are served at `/pages/{slug}` (change the prefix with `route.prefix` in the config).

## 6. Check the cache driver

Drafts and undo history live in Laravel's cache. Sail's defaults (`database` or `redis`) work. The `array` driver forgets them on every request, so undo and drafts won't work with it.

## Day-to-day

- Edit PHP, Blade or `canvas.js` in this repo, then refresh the browser. If PHP changes don't appear, run `sail artisan optimize:clear`.
- Changed the plugin's `composer.json` (new dependency, new autoload path)? Run `sail composer update qowwa-apps/page-builder`.
- Your IDE on the host sees `vendor/qowwa-apps/page-builder` as a symlink into the container path. Open this repo separately to edit the plugin.

## Remove it again

```bash
sail composer remove qowwa-apps/page-builder
```

Then delete the `repositories` entry and the extra volume line.

## Uploaded images don't show?
Images are stored on the `public` disk and served from `/storage`. Run `php artisan storage:link` once, and make sure `APP_URL` matches the address you open the site on (including the port): the image URL is built from it, so `APP_URL=http://localhost` with the site on `localhost:8000` gives broken images.
