# Configuration

Publish the file with:

```bash
php artisan vendor:publish --tag=page-builder-config
```

Laravel merges only the top level of a package config. A published `blocks`, `themes`, `media` or `route` array therefore **replaces** the package's, so keep the entries you still want.

## Top level

| Key | Type | Default | Notes |
|---|---|---|---|
| `model` | class-string | `Qowwa\PageBuilder\Models\Page` | Must implement `Contracts\PageBuilderModel`. Any other class also stops the package migration. See [Using your own page model](host-model.md) |
| `table` | string | `page_builder_pages` | Used by the bundled model and migration. Set it before migrating |
| `blocks` | list of class-strings | the 15 built-in blocks | Order sets the picker order within a category |
| `theme` | string | `default` | Key in `themes`, used when a page names none |
| `themes` | array | one `default` entry | Each value is an array or the class name of a `Contracts\Theme` |

## Theme array

See [Theming](theming.md) for what each key does.

| Key | Default | Notes |
|---|---|---|
| `stylesheets` | `[]` | URLs, loaded before the package CSS |
| `scripts` | `[]` | URLs, deferred by the layout |
| `layout` | `page-builder::layouts.default` | Receives `$title`, `$content`, `$theme` |
| `tokens` | `[]` | `--pb-*` names without the prefix. Characters `<>{};` are stripped from values |
| `palette` | `[]` | `key => colour` or `key => [label, color, on, swatch]`. Keys are reduced to letters, digits and dashes. Quotes are stripped from colours |
| `classes` | `[]` | Element key => class string |
| `body_class` | `''` | Class for `<body>` |
| `container_class` | `''` | Added to the `.pb-page` wrapper |

Block categories in the picker appear as Text, Media, Components, Layout, then any others alphabetically.

## `media`

| Key | Default |
|---|---|
| `disk` | `public` |
| `directory` | `page-builder` |

Uploads are stored with public visibility. For remote disks, image dimensions are read by downloading the file when settings are applied.

## `route`

| Key | Default | Notes |
|---|---|---|
| `enabled` | `true` | Register the public page route |
| `prefix` | `pages` | Pages are served at `/{prefix}/{slug}` |
| `middleware` | `['web']` | Middleware of the public route |

Run `php artisan route:clear` (or re-cache routes) after changing these.
