# Qowwa Page Builder for Filament

A WordPress-style visual page builder for [Filament](https://filamentphp.com). Editors build pages out of **rows → columns → blocks** while looking at a **live render of the real page**: click to select, add blocks, open settings, add columns, drag to resize.

The headline feature: **blocks look like your website with zero changes.** The package owns the components (markup, settings, behaviour). Your site owns the appearance: blocks inherit it through your theme assets, design tokens and component classes, never from the Filament admin theme.

> Status: **v0.1 foundation.** See [docs/roadmap.md](docs/roadmap.md).

- Filament `^4.0 | ^5.0`, PHP 8.2+, Laravel 11.28+/12
- Works with Tailwind 4 sites and plain/custom CSS sites (Bootstrap-style class reuse included)

## Install

```bash
composer require qowwa-apps/page-builder
php artisan vendor:publish --tag=page-builder-config   # optional
php artisan migrate
```

Not published yet? See [docs/installing-locally.md](docs/installing-locally.md) to link this repo into an existing (Sail) app.

Register the plugin on a panel:

```php
use Qowwa\PageBuilder\PageBuilderPlugin;

$panel->plugin(PageBuilderPlugin::make()->blocks([App\PageBlocks\Testimonial::class]));
```

Already have a page model and resource? Use them instead: see "Already have a page model?" in [docs/installing-locally.md](docs/installing-locally.md) and [ADR-0007](docs/adr/0007-host-owned-page-model.md).

The resource is served at `/admin/page-builder/pages`. Change it with `->slug()`, `->navigationLabel()`, `->navigationGroup()` and `->navigationSort()`.

## Make blocks look like your site

Point the default theme at your site assets and (optionally) map a few tokens:

```php
// config/page-builder.php
'themes' => [
    'default' => [
        'stylesheets' => [Vite::asset('resources/css/app.css')],
        'layout'      => 'layouts.site',                 // your own layout (header, footer, fonts)
        'tokens'      => ['primary' => 'var(--color-brand-600)'],
        'classes'     => ['button.primary' => 'btn btn-primary'],
    ],
],
```

Tailwind 4 sites can instead import the adapter. Full guide: [docs/theming.md](docs/theming.md).

## Documentation

| Doc | What it covers |
|---|---|
| [docs/architecture.md](docs/architecture.md) | Layers, content model, render pipeline, editor/canvas protocol |
| [docs/theming.md](docs/theming.md) | How blocks inherit your site's look |
| [docs/blocks.md](docs/blocks.md) | Writing and versioning custom blocks |
| [docs/adr/](docs/adr) | Architecture decision records (the *why*) |
| [docs/devlog/](docs/devlog) | Development history, one file per working session |
| [docs/roadmap.md](docs/roadmap.md) | What is built and what is next |

## Develop

No local PHP needed; everything runs in Docker.

```bash
make build && make install
make test      # Pest: unit, feature (Livewire + HTTP), arch
make serve     # Workbench app at http://localhost:8000/admin  (admin@example.com / password)
make lint      # Pint
make analyse   # Larastan
```

The Workbench contains two sample sites (`editorial` = custom CSS + tokens, `bootstrapish` = reused component classes). Switch a page's *Theme* in its settings and the same blocks restyle themselves.
