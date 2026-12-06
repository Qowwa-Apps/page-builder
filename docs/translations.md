# Translations

Everything editors read in the plugin comes from language files, not from code: the editor toolbar, the on-page editing controls (in the preview), block settings and their labels, notices, the block picker, and the default content of new blocks. English ships with the package. Filament's own interface (form fields, buttons, validation messages) is translated by Filament.

## Publish the language files

```bash
php artisan vendor:publish --tag=page-builder-translations
```

This copies the English files to `lang/vendor/page-builder/en/`:

| File | What it holds |
|---|---|
| `editor.php` | Toolbar, notices, dialogs, row settings |
| `canvas.php` | Controls drawn on the page while editing (toolbar buttons, "+ Add block", resize hint) |
| `blocks.php` | Block names, setting labels, option names, helper texts and the default content of new blocks |
| `actions.php` | Duplicate and Edit actions |
| `resource.php` | The pages resource |

## Add a language

Copy the folder and translate the values (keep the keys and the `:placeholders`):

```
lang/vendor/page-builder/en/  ->  lang/vendor/page-builder/ar/
```

Laravel uses the application's locale. Any line you leave out falls back to English, so you can translate gradually.

## Change a single line

Publish the files and edit the value in the English folder. For example, to rename the block picker entry for the FAQ block, change `labels.accordion` in `blocks.php`.

## Translating your own blocks

Use `__()` in your block's `schema()`, `defaults()` and views. To translate a block's name in the picker, either override `label()` or add a line under `labels` in a `blocks.php` file in your language folder:

```php
// lang/vendor/page-builder/en/blocks.php
return [
    'labels' => [
        'testimonial' => 'Testimonial',
    ],
];
```

## What is not translated

- Content that editors have already written. Pages keep the text they were saved with.
- The text of settings stored in a page, such as a button label, is whatever the editor typed.
- Image descriptions are entered by editors.
