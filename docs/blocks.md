# Blocks

## Shipped blocks
| Category | Block (`name`) | Editor settings |
|---|---|---|
| Text | Heading (`heading`) | text, size, alignment, colour |
| Text | Text (`text`) | rich text (bold, links, lists, colours…) |
| Text | Quote (`quote`) | quote, who said it, role, line colour |
| Text | List (`list`) | bullets / numbers / check marks, check mark colour, items |
| Media | Image (`image`) | image, size, position, description, caption |
| Media | Gallery (`gallery`) | images, images per row |
| Media | Image carousel (`carousel`) | several pictures at once (drag to reorder), arrows, dots, arrow and dot colour, move on its own |
| Media | Video (`video`) | YouTube, Vimeo, Dailymotion, Loom or Wistia link, size, position |
| Components | Button (`button`) | text, link, colour (theme palette), style (solid / subtle / outline), alignment, new tab |
| Components | Card (`card`) | image, title, text, optional button |
| Components | FAQ / Accordion (`accordion`) | questions + answers, first open |
| Components | Google Map (`map`) | Google Maps link or coordinates, how close, height |
| Layout | Spacer (`spacer`) | height |
| Layout | Divider (`divider`) | line, length |
| Layout | Tabs (`tabs`) | tab names and order, tab bar position, active tab colour; each tab holds blocks |

Theme class-map keys: `heading`, `text`, `quote`, `list`, `image`, `gallery`, `carousel`, `video`, `map`, `tabs`, `card`, `accordion`, `divider`, `button`, `button.{style}.{colour}` (legacy `button.primary|secondary|outline` still read).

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

## Hooks beyond `schema()`
- `prepareSettings(array $data)`: adjust submitted settings before they are stored (Image measures the upload, Map parses the pasted link). Read-only side effects only.
- `settingsState(array $node)` / `applySettings(Document $doc, string $id, array $data)`: translate between the form and the tree when settings touch more than `props` (Tabs maps its "tabs" list to child nodes). `applySettings` returns a new `Document`, so it stays one undo step.

## Container blocks
A block that holds other blocks (see [ADR-0008](adr/0008-container-blocks.md)) returns `true` from `isContainer()` and its starting children from `defaultChildren()`. Its view receives `$panels`, one entry per child node (`id`, `title`, `html`, `pb`): echo `{!! $panel['pb'] !!}` on the element that wraps `{!! $panel['html'] !!}`. Children of type `tab` hold ordinary blocks, and container blocks cannot be placed inside a tab. Behaviour that must work on the public page (tabs, carousel) lives in `resources/js/page-builder.js`; keep it delegated so editor patches don't break it.

Rules: one root element, no wrappers that change layout, no hardcoded colours or fonts ([theming.md](theming.md)).

Register: `PageBuilderPlugin::make()->blocks([Testimonial::class])` or `config('page-builder.blocks')`.
