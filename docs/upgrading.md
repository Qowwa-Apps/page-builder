# Customising and upgrading

## Publishing files

| Command | Publishes |
|---|---|
| `php artisan vendor:publish --tag=page-builder-config` | `config/page-builder.php` |
| `php artisan vendor:publish --tag=page-builder-views` | Views to `resources/views/vendor/page-builder` |
| `php artisan vendor:publish --tag=page-builder-translations` | Language files to `lang/vendor/page-builder`, see [Translations](translations.md) |

The migration runs from the package and cannot be published.

**Published views no longer receive package fixes.** Override only what you need and delete the rest.

## Upgrading

1. `composer update qowwa-apps/page-builder`
2. `php artisan migrate`
3. `php artisan view:clear`
4. Compare your published config with the package's, for new keys and new blocks. A published `blocks`, `themes`, `media` or `route` array replaces the package's, so new built-in blocks are not added to it automatically.
5. If you published the views, compare them with the package's.

Release notes are in the [changelog](../CHANGELOG.md).

## Stored content

Content is stored as a versioned tree. Blocks carry their own version, and a block's `upgrade()` converts old settings when a page is opened or rendered, so existing pages keep working after an upgrade. Never rename a block's `name()`: it is stored in the content.
