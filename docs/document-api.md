# Rendering and editing content in code

```php
use Qowwa\PageBuilder\Content\Document;
use Qowwa\PageBuilder\Rendering\Renderer;

$html = app(Renderer::class)->render($page->getPageBuilderContent());   // markup only, no <html>

$row = Document::newRow([6, 6]);
$row['children'][0]['children'][] = Document::newBlock('heading', ['text' => 'Hello', 'level' => 'h1', 'align' => 'start']);

$page->setPageBuilderContent(Document::empty()->addRow($row));
$page->save();
```

`render()` does not include CSS or the script: put `@include('page-builder::partials.head', ['theme' => $theme])` in the surrounding layout. `Document` is immutable, so every operation returns a new one. Change content only through these operations, never by editing the stored arrays.

## Stored shape

A tree of rows, columns and blocks. Container blocks hold tabs, and tabs hold blocks.

```json
{ "version": 1, "nodes": [
  { "id": "01H…", "type": "row", "props": {"gap": "md", "align": "stretch"}, "children": [
    { "id": "01H…", "type": "column", "props": {"span": {"base": 12, "md": 6}}, "children": [
      { "id": "01H…", "type": "heading", "v": 1, "props": {"text": "Hi", "level": "h2", "align": "start"} }
    ] } ] } ] }
```

`Document::fromArray()` does not validate node shape. Only pass data that you built with these methods or stored yourself.

Constants: `SCHEMA_VERSION = 1`, `GRID = 12`, `BREAKPOINTS = ['base', 'md', 'lg']`, `BLOCK_CONTAINERS = ['column', 'tab']`, `MIN_TABS = 2`.

## Create and read

| Method | Result |
|---|---|
| `Document::empty()` | No rows |
| `Document::fromArray(?array)` | From stored data |
| `toArray()` | `['version' => 1, 'nodes' => [...]]` |
| `$document->rows` | Read-only list of rows |
| `isEmpty()` | Whether there are no rows |
| `find($id)` / `has($id)` | The node or `null` / a bool |
| `rowIdOf($id)` | Id of the containing row |
| `Document::effectiveSpan($column, $bp = 'md')` | 1 to 12, falling back to smaller breakpoints |

## Node factories

| Method | Notes |
|---|---|
| `newRow(array $spans = [12], array $props = [])` | One column per span |
| `newColumn(array\|int $span = 12, array $children = [])` | An integer means `base: 12, md: $span` |
| `newBlock(string $type, array $props = [], int $version = 1, ?array $children = null)` | Pass the block's `$version`. `children` only for containers |
| `newTab(string $title, array $children = [])` | |

## Operations

All of these throw `InvalidArgumentException` for an unknown id.

| Method | Behaviour |
|---|---|
| `addRow(?array $row = null, ?int $index = null)` | Appends by default |
| `addColumn(string $rowId)` | Adds a column and spreads the row evenly. Maximum 12 |
| `resizeColumn(string $id, int $span, string $bp = 'md')` | Moves the boundary with the neighbour; the total is preserved, minimum 1 |
| `insertBlock(string $columnId, array $block, ?int $index = null)` | Into a column or tab. Containers are refused inside tabs |
| `updateProps(string $id, array $props)` | Shallow merge |
| `upgradeBlock(string $id, string $class)` | Runs the block's `upgrade()` and stores the new version |
| `syncTabs(string $tabsId, array $tabs)` | Entries `['id' => ?, 'title' => ?]`. Known ids keep their content, omitted tabs are deleted with theirs. Minimum 2 |
| `move(string $id, int $direction)` | Swaps with a sibling; does nothing at the edge |
| `duplicate(string $id)` | A deep copy with new ids, placed after the original |
| `remove(string $id)` | Refuses to go below two tabs |

## Rendering

| `Rendering\Renderer` method | Output |
|---|---|
| `render(Document, RenderMode = Public, ?Theme)` | `<div class="pb-page …">` and its rows |
| `renderRow(Document, string $rowId, RenderMode = Canvas, ?Theme)` | One row; 404 if the id is not a row |
| `page(Document, string $title, RenderMode = Public, ?Theme)` | Full HTML through the theme layout |

`RenderMode::Canvas` adds only `data-pb-*` attributes. Unknown block types render as an HTML comment on the public page and as a labelled box in the editor.

## Persisting

`Content\DocumentCast` is added to the model by `HasPageBuilderContent`. It accepts a `Document` or an array and always returns a `Document`.
