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
