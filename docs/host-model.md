# Using your own page model

If your app already has pages, keep its model, table, resource and routes, and add the editor to them. A working example is in the repository's `workbench/app/Models/Article.php` with its `ArticleResource`.

## 1. Add a column

A nullable JSON column that will hold the content:

```php
Schema::table('pages', fn (Blueprint $table) => $table->json('builder_content')->nullable());
```

The package migration is skipped when `page-builder.model` is not the bundled model.

## 2. Implement the contract

```php
use Illuminate\Database\Eloquent\Builder;
use Qowwa\PageBuilder\Content\HasPageBuilderContent;
use Qowwa\PageBuilder\Contracts\PageBuilderModel;

class Page extends Model implements PageBuilderModel
{
    use HasPageBuilderContent;

    public function pageBuilderContentColumn(): string { return 'builder_content'; }

    public function scopePageBuilderPublished(Builder $query): Builder { return $query->where('is_published', true); }

    public function makePageBuilderDraft(): void { $this->is_published = false; }
}
```

`Contracts\PageBuilderModel`, with the defaults the trait provides:

| Method | Default |
|---|---|
| `getPageBuilderContent(): Document` | Reads the content column |
| `setPageBuilderContent(Document)` | Writes it |
| `getPageBuilderTitle(): string` | The `title` attribute |
| `getPageBuilderTheme(): ?string` | The `theme` attribute |
| `replicateForPageBuilder(): static` | A copy, with " (copy)" added to the title, a unique slug, as a draft |

Members you can override:

| Member | Default |
|---|---|
| `pageBuilderContentColumn()` | `content` |
| `makePageBuilderDraft()` | `status = 'draft'` and `published_at = null`, when those attributes are loaded |
| `scopePageBuilderPublished($query)` | `status = 'published'` and `published_at` empty or in the past |
| `uniquePageBuilderSlug($slug)` | `slug-copy`, `slug-copy-2`, ... |

Override `scopePageBuilderPublished()` unless your table has `status` and `published_at`. Override `makePageBuilderDraft()` unless it has `status`, otherwise a duplicate may go public at once.

## 3. Configure

```php
// config/page-builder.php
'model' => App\Models\Page::class,
'route' => ['enabled' => false, 'prefix' => 'pages', 'middleware' => ['web']],
```

```php
$panel->plugin(PageBuilderPlugin::make()->resource(false));
```

The bundled public route needs a `slug` column. If your model has none, keep the route disabled and render pages yourself.

## 4. Add the editor to your resource

```php
use Qowwa\PageBuilder\Filament\Resources\PageResource\Pages\EditContent;

class EditPageContent extends EditContent
{
    protected static string $resource = \App\Filament\Resources\PageResource::class;
}

// PageResource::getPages()
'content' => EditPageContent::route('/{record}/content'),
```

The page key must be `content`. Make sure your resource's policy covers `update`.

## 5. Add the actions

Add `Qowwa\PageBuilder\Filament\Actions\EditContentAction::make()` and, if you want it, `DuplicatePageAction::make()` as header or table actions. Give the duplicate action `->authorize(...)` so it respects your `create` permission.

## Rendering on your own page

```blade
@php($theme = app(\Qowwa\PageBuilder\Themes\ThemeResolver::class)->resolve($page->getPageBuilderTheme()))
@push('head') @include('page-builder::partials.head', ['theme' => $theme]) @endpush
{!! app(\Qowwa\PageBuilder\Rendering\Renderer::class)->render($page->getPageBuilderContent(), theme: $theme) !!}
```

`@push('head')` assumes your layout has `@stack('head')` inside `<head>`.

The editor canvas uses the theme's `layout`, not your controller's view. Point `layout` at a view that looks like your public page so the editor matches it.

## Limitations

The editor loads records straight from the model and ignores your resource's query scoping. Multi-tenant panels are not supported yet.
