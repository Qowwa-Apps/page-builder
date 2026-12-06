# Qowwa Page Builder for Filament

A visual page builder for [Filament](https://filamentphp.com). Editors build pages from **rows, columns and blocks** while looking at a **live render of the real page**: click to select, add blocks, open settings, add columns and drag to resize.

**Blocks look like your website.** The package owns the components (markup, settings, behaviour). Your site owns the appearance: blocks inherit it from your stylesheets, design tokens and component classes, never from the Filament admin theme.

<!-- TODO screenshot: cover image, 16:9, at least 2560x1440, JPEG, the editor canvas cropped without sidebar and top bar -->

## Features

- Live editor canvas that renders your real layout and CSS in an iframe
- 12-column layout: rows, columns, drag-to-resize
- 15 built-in blocks, including tabs (blocks inside blocks), image carousel, video and Google Map (no API key)
- Undo and redo (50 steps), unsaved drafts, desktop / tablet / mobile preview
- Duplicate a page as a draft
- Themes: inheritance, CSS tokens, a named colour palette, your own component classes and layout
- Custom blocks written with Filament form components and Blade
- Works with the bundled page model or your own
- Plain-language settings: editors never see CSS, HTML or ratios
- Translatable: all editor text lives in publishable language files

## Requirements

| | |
|---|---|
| PHP | 8.2 or newer (Laravel 13 needs 8.3) |
| Filament | 4.17.1+ or 5.12.1+, with at least one panel |
| Laravel | 12 or 13 |

## Installation

```bash
composer require qowwa-apps/page-builder
php artisan migrate
php artisan storage:link
```

Register the plugin on a panel:

```php
use Qowwa\PageBuilder\PageBuilderPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugin(PageBuilderPlugin::make());
}
```

A **Pages** item appears in the panel. Create a page and you land in the visual editor. Published pages are served at `/pages/{slug}`.

The migration runs from the package; there is nothing to publish.

## Make it look like your site

Point the default theme at your stylesheet and layout in `config/page-builder.php` (publish it with `php artisan vendor:publish --tag=page-builder-config`):

```php
'themes' => [
    'default' => [
        'stylesheets' => ['/css/site.css'],
        'layout'      => 'layouts.page',
        'tokens'      => ['primary' => '#b4231a', 'font-heading' => 'Georgia, serif'],
    ],
],
```

## Documentation

- [Getting started](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/getting-started.md)
- [Using the editor](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/using-the-editor.md)
- [Built-in blocks](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/blocks.md)
- [Theming](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/theming.md)
- [Writing your own blocks](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/custom-blocks.md)
- [Configuration](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/configuration.md)
- [Plugin reference](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/plugin.md)
- [Using your own page model](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/host-model.md)
- [Rendering and editing content in code](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/document-api.md)
- [Authorization and security](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/authorization.md)
- [Translations](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/translations.md)
- [Customising and upgrading](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/upgrading.md)
- [Troubleshooting and known limitations](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/troubleshooting.md)
- [Changelog](https://github.com/Qowwa-Apps/page-builder/blob/main/CHANGELOG.md)

## Authorization

Editing follows your resource's policy. Without a policy, every user who can open the panel can edit and publish pages. See [Authorization and security](https://github.com/Qowwa-Apps/page-builder/blob/main/docs/authorization.md).

## Development

Everything runs in Docker.

```bash
make build && make install
make test      # Pest
make lint      # Pint
make analyse   # Larastan
make serve     # demo app at http://localhost:8000/admin  (admin@example.com / password)
```

## License

MIT. See [LICENSE.md](https://github.com/Qowwa-Apps/page-builder/blob/main/LICENSE.md).
