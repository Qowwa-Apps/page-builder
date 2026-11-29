# Blocks

## Shipped blocks
| Category | Block (`name`) | Editor settings |
|---|---|---|
| Text | Heading (`heading`) | text, size, alignment |
| Text | Text (`text`) | rich text (bold, links, lists…) |
| Text | Quote (`quote`) | quote, who said it, role |
| Text | List (`list`) | bullets / numbers / check marks, items |
| Media | Image (`image`) | image, description, caption |
| Media | Gallery (`gallery`) | images, images per row |
| Media | Video (`video`) | YouTube or Vimeo link, shape |
| Components | Button (`button`) | text, link, style, alignment, new tab |
| Components | Card (`card`) | image, title, text, optional button |
| Components | FAQ / Accordion (`accordion`) | questions + answers, first open |
| Layout | Spacer (`spacer`) | height |
| Layout | Divider (`divider`) | line, length |

Theme class-map keys: `heading`, `text`, `quote`, `list`, `image`, `gallery`, `video`, `card`, `accordion`, `divider`, `button`, `button.primary|secondary|outline`.

# Writing a block

**Editors are non-technical (ADR-0006).** Use plain-language labels and choices (`ToggleButtons` with words), never CSS/HTML/code fields. Avoid numeric-looking option keys (`'12'` becomes int `12` in PHP arrays); use words or prefixed keys (`c3`).

```php
namespace App\PageBlocks;

use Filament\Forms\Components\TextInput;
use Qowwa\PageBuilder\Blocks\Block;

final class Testimonial extends Block
{
    public static int $version = 2;                       // bump when props change shape

    public static function name(): string { return 'testimonial'; }   // stored forever: never rename
    public static function icon(): string { return 'heroicon-o-chat-bubble-left-right'; }
    public static function view(): string { return 'blocks.testimonial'; }

    public static function schema(): array                // settings slide-over
    {
        return [TextInput::make('quote')->required(), TextInput::make('author')];
    }

    public static function defaults(): array { return ['quote' => 'Great.', 'author' => '']; }

    public static function upgrade(array $props, int $from): array   // v1 -> v2
    {
        if ($from < 2) { $props['quote'] = $props['text'] ?? ''; unset($props['text']); }
        return $props;
    }

    public static function prepare(array $propsById): array          // batch-load once per type
    {
        return [];   // [nodeId => ['avatar' => …]] available as $data in the view
    }
}
```

View variables: `$props` (upgraded + defaults), `$data` (from `prepare()`), `$pb` (echo it on the root element: `{!! $pb !!}`; it's empty on the public page and holds the editor hooks in the canvas), `$cls($key, $own)`.

```blade
<blockquote class="{{ $cls('testimonial', 'pb-testimonial '.($props['css_class'] ?? '')) }}"{!! $pb !!}>…</blockquote>
```

Rules: one root element, no wrappers that change layout, no hardcoded colours or fonts ([theming.md](theming.md)).

Register: `PageBuilderPlugin::make()->blocks([Testimonial::class])` or `config('page-builder.blocks')`.
