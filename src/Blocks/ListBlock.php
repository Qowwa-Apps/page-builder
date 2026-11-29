<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;

/** "List" is a reserved word in PHP, hence the class name. Stored name stays "list". */
final class ListBlock extends Block
{
    public static function name(): string
    {
        return 'list';
    }

    public static function label(): string
    {
        return 'List';
    }

    public static function icon(): string
    {
        return 'heroicon-o-list-bullet';
    }

    public static function category(): string
    {
        return 'Text';
    }

    public static function schema(): array
    {
        return [
            ToggleButtons::make('style')->label('Style')->inline()->default('bullets')
                ->options(['bullets' => 'Bullets', 'numbers' => 'Numbers', 'checks' => 'Check marks']),
            Repeater::make('items')->label('Items')->simple(TextInput::make('text')->required())
                ->addActionLabel('Add item')->reorderable()->minItems(1),
        ];
    }

    public static function defaults(): array
    {
        return ['style' => 'bullets', 'items' => ['First point', 'Second point', 'Third point']];
    }
}
