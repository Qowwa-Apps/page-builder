# Writing your own blocks

A block is a PHP class (its settings) and a Blade view (its markup).

**Editors are non-technical.** Use plain-language labels and choices (`ToggleButtons` with words), never CSS, HTML or code fields. Avoid numeric-looking option keys: PHP turns `'12'` into the integer `12`. Use words or prefixed keys such as `c3`.

## A complete example

```php
namespace App\PageBlocks;

use Filament\Forms\Components\TextInput;
use Qowwa\PageBuilder\Blocks\Block;

final class Testimonial extends Block
{
    public static int $version = 2;                        // bump when the settings change shape

    public static function name(): string { return 'testimonial'; }   // stored in content: never rename

    public static function category(): string { return 'Components'; }

    public static function icon(): string { return 'heroicon-o-chat-bubble-left-right'; }

    public static function view(): string { return 'page-blocks.testimonial'; }

    public static function schema(): array                 // the settings panel
    {
        return [TextInput::make('quote')->required(), TextInput::make('author')];
    }

    public static function defaults(): array
    {
        return ['quote' => 'Great.', 'author' => ''];
    }

    public static function upgrade(array $props, int $from): array   // v1 -> v2
    {
        if ($from < 2) {
            $props['quote'] = $props['text'] ?? '';
            unset($props['text']);
        }

        return $props;
    }

    public static function prepare(array $propsById): array           // batch-load once per block type
    {
        return [];   // [nodeId => ['avatar' => ...]], available as $data in the view
    }
}
```

```blade
{{-- resources/views/page-blocks/testimonial.blade.php --}}
<blockquote class="{{ $cls('testimonial', 'testimonial') }}"{!! $pb !!}>
    <p>{{ $props['quote'] }}</p>
    <cite>{{ $props['author'] }}</cite>
</blockquote>
```

## Register it

```php
// config/page-builder.php
'blocks' => [
    // ...the built-in blocks you want to keep
    App\PageBlocks\Testimonial::class,
],
```

A published config replaces the default list, so keep the built-ins you want. A block with the same `name()` as a built-in replaces it.

`PageBuilderPlugin::make()->blocks([...])` also registers blocks, but at the moment they reach the editor only and not public pages. Use the config.

## View variables

| Variable | Content |
|---|---|
| `$props` | Stored settings, upgraded and merged over `defaults()` |
| `$pb` | Editor hooks. Print it on the single root element: `{!! $pb !!}`. Empty on the public page |
| `$cls($key, $own)` | Your classes plus the theme's classes for `$key` |
| `$data` | This node's entry from `prepare()` |
| `$panels` | Container blocks only: `id`, `title`, `html`, `pb` per child |
| `$node` | The raw node |

## Optional hooks

- `$version` and `upgrade()`: change the shape of stored settings without breaking existing pages.
- `prepare(array $propsById)`: load data for all blocks of this type in one go.
- `prepareSettings(array $data)`: adjust submitted settings before they are stored (the Image block measures the upload, the Map block parses the pasted link). Read-only side effects only.
- `settingsState(array $node)` and `applySettings(Document $doc, string $id, array $data)`: translate between the settings form and the tree when settings touch more than `props` (Tabs maps its "tabs" list to child nodes). `applySettings` returns a new `Document`, so it stays a single undo step.

## Container blocks

A block that holds other blocks returns `true` from `isContainer()` and its starting children from `defaultChildren()`. Its view receives `$panels`, one entry per child node (`id`, `title`, `html`, `pb`). Print `{!! $panel['pb'] !!}` on the element that wraps `{!! $panel['html'] !!}`.

Children of type `tab` hold ordinary blocks. Container blocks cannot be placed inside a tab. Behaviour that must work on the public page, such as tabs and the carousel, lives in `resources/js/page-builder.js`. Keep such behaviour delegated so editor updates don't break it.

## Rules

- One root element, with no wrapper that changes layout.
- Never hardcode colours or fonts. Use a `--pb-*` token with an `inherit`-style fallback, or a `$cls()` hook. See [Theming](theming.md).
- Escape every value you print. Block views are developer code and are not sanitised for you.

## Helpers

| Helper | Use |
|---|---|
| `Support\Media::url($src)` | URL for a stored upload, an absolute URL, or an upload state array |
| `Support\Media::dimensions($src)` | `['w' => , 'h' => ]` or `null` |
| `Support\Media::safeLink($url)` | The URL if its scheme is allowed, otherwise `#` |
| `Support\Palette::options()`, `accentClass($key)`, `has($key)`, `use($theme)` | Theme colour palette |
| `Blocks\Concerns\HasThemeColor` | `self::colorField($label)`: a palette colour setting |
| `Blocks\Concerns\HasMediaSize` | `self::sizeFields()` and `self::sizeClasses($props)` |
| `Support\BlockRegistry` | `register()`, `resolve($name)`, `all()`, `grouped()` |

A colour setting offers the theme's palette. In the view, add `Palette::accentClass($props['color'])` to the element's classes. If you build block forms outside the editor, call `Palette::use($themeName)` first.
