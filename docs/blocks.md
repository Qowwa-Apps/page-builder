# Built-in blocks

| Category | Block (`name`) | Editor settings | Theme class key |
|---|---|---|---|
| Text | Heading (`heading`) | text, size (page title to small), alignment, colour | `heading` |
| Text | Text (`text`) | rich text: bold, italic, underline, link, headings, lists, quote, palette colours where Filament supports it | `text` |
| Text | Quote (`quote`) | quote, who said it, role, line colour | `quote` |
| Text | List (`list`) | bullets, numbers or check marks; check colour; items | `list` |
| Media | Image (`image`) | upload with editor, size, position, description, caption. Never shown wider than the real picture | `image` |
| Media | Gallery (`gallery`) | several images, 2, 3 or 4 per row | `gallery` |
| Media | Image carousel (`carousel`) | several images (drag to reorder), arrows, dots, colour, auto-advance every 5 s | `carousel` |
| Media | Video (`video`) | YouTube, Vimeo, Dailymotion, Loom or Wistia link; size; position | `video` |
| Components | Button (`button`) | text, link, colour, style (solid, subtle, outline), alignment, new tab | `button`, `button.{style}.{colour}` |
| Components | Google Map (`map`) | Google Maps link or coordinates, zoom, height. No API key | `map` |
| Components | Card (`card`) | image, title, text, optional button | `card` (its button uses the `button.solid.primary` mapping) |
| Components | FAQ / Accordion (`accordion`) | questions and answers, first one open | `accordion` |
| Layout | Spacer (`spacer`) | height | none |
| Layout | Divider (`divider`) | solid, dashed or dotted; short or full | `divider` |
| Layout | Tabs (`tabs`) | tab names and order (at least two), bar position, colour. Each tab holds blocks; no tabs inside tabs | `tabs` |

## Links

Link fields accept addresses starting with `https://`, `http://`, `/`, `#`, `mailto:` or `tel:`. `www.example.com` is turned into `https://www.example.com`. Anything else becomes `#`.

## Removing a block from the editor

Delete it from `blocks` in `config/page-builder.php`. Existing content of that type is then no longer rendered.

## Adding your own

See [Writing your own blocks](custom-blocks.md).
