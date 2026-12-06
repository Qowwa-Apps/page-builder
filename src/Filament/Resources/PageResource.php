<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Filament\Resources;

use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Qowwa\PageBuilder\Filament\Actions\DuplicatePageAction;
use Qowwa\PageBuilder\Filament\Resources\PageResource\Pages;
use Qowwa\PageBuilder\PageBuilderPlugin;

class PageResource extends Resource
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-duplicate';

    public static function getModel(): string
    {
        return config('page-builder.model');
    }

    // Slug and navigation come from the plugin (PageBuilderPlugin::make()->slug(...)), so a host panel
    // with its own "pages" resource can move this one out of the way.
    public static function getSlug(?Panel $panel = null): string
    {
        return self::plugin($panel)?->getSlug() ?? 'page-builder/pages';
    }

    public static function getModelLabel(): string
    {
        return __('page-builder::resource.model_label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('page-builder::resource.plural_model_label');
    }

    public static function getNavigationLabel(): string
    {
        return self::plugin()?->getNavigationLabel() ?? __('page-builder::resource.pages');
    }

    public static function getNavigationGroup(): ?string
    {
        return self::plugin()?->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return self::plugin()?->getNavigationSort();
    }

    private static function plugin(?Panel $panel = null): ?PageBuilderPlugin
    {
        $panel ??= Filament::getCurrentOrDefaultPanel();

        /** @var PageBuilderPlugin|null */
        return $panel?->hasPlugin('page-builder') ? $panel->getPlugin('page-builder') : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label(__('page-builder::resource.title'))->required()->live(onBlur: true)
                ->afterStateUpdated(fn ($state, $set, $get) => $get('slug') ?: $set('slug', Str::slug((string) $state))),
            TextInput::make('slug')->label(__('page-builder::resource.slug'))->required()->unique(ignoreRecord: true)->alphaDash(),
            Select::make('status')->label(__('page-builder::resource.status'))->options(['draft' => __('page-builder::resource.draft'), 'published' => __('page-builder::resource.published')])->default('draft')->required(),
            Select::make('theme')->label(__('page-builder::resource.theme'))->options(fn () => collect(array_keys(config('page-builder.themes')))->mapWithKeys(fn ($k) => [$k => Str::headline($k)]))
                ->placeholder(__('page-builder::resource.default_theme')),
            DateTimePicker::make('published_at')->label(__('page-builder::resource.published_at')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label(__('page-builder::resource.title'))->searchable()->sortable(),
                TextColumn::make('slug')->label(__('page-builder::resource.slug'))->prefix('/'),
                TextColumn::make('status')->label(__('page-builder::resource.status'))->badge()->formatStateUsing(fn (?string $state): ?string => $state !== null && Lang::has('page-builder::resource.'.$state) ? __('page-builder::resource.'.$state) : $state),
                TextColumn::make('updated_at')->label(__('page-builder::resource.updated_at'))->since()->sortable(),
            ])
            ->recordActions([EditAction::make(), DuplicatePageAction::make()])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
            'content' => Pages\EditContent::route('/{record}/content'),
        ];
    }
}
