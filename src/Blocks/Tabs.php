<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Qowwa\PageBuilder\Blocks\Concerns\HasThemeColor;
use Qowwa\PageBuilder\Content\Document;

/**
 * A container block: each tab is a child node ('tab') that holds ordinary blocks.
 * Tab titles live on the child nodes, so the form's "tabs" list is translated by settingsState()/applySettings().
 */
final class Tabs extends Block
{
    use HasThemeColor;

    public static function name(): string
    {
        return 'tabs';
    }

    public static function icon(): string
    {
        return 'heroicon-o-rectangle-group';
    }

    public static function category(): string
    {
        return 'Layout';
    }

    public static function isContainer(): bool
    {
        return true;
    }

    public static function defaultChildren(): array
    {
        return [Document::newTab('Tab 1'), Document::newTab('Tab 2')];
    }

    public static function schema(): array
    {
        return [
            Repeater::make('tabs')->label('Tabs')
                ->schema([
                    Hidden::make('id'),
                    TextInput::make('title')->label('Tab name')->required(),
                ])
                ->itemLabel(fn (array $state) => $state['title'] ?? null)
                ->addActionLabel('Add tab')->reorderable()->minItems(Document::MIN_TABS)
                ->helperText('Add blocks to a tab by selecting it on the page.'),
            ToggleButtons::make('align')->label('Tab bar position')->inline()->default('center')
                ->options(['start' => 'Left', 'center' => 'Center', 'end' => 'Right'])
                ->icons(['start' => 'heroicon-m-bars-3-bottom-left', 'center' => 'heroicon-m-bars-3', 'end' => 'heroicon-m-bars-3-bottom-right']),
            self::colorField('Active tab colour'),
        ];
    }

    public static function defaults(): array
    {
        return ['align' => 'center', 'color' => 'primary'];
    }

    public static function settingsState(array $node): array
    {
        return ($node['props'] ?? []) + [
            'tabs' => array_map(fn (array $tab) => ['id' => $tab['id'], 'title' => $tab['props']['title'] ?? ''], $node['children'] ?? []),
        ];
    }

    public static function applySettings(Document $document, string $id, array $data): Document
    {
        $tabs = array_values((array) ($data['tabs'] ?? []));
        unset($data['tabs']);

        return $document->syncTabs($id, $tabs)->updateProps($id, $data);
    }
}
