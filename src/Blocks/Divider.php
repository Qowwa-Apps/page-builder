<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\ToggleButtons;

final class Divider extends Block
{
    public static function name(): string
    {
        return 'divider';
    }

    public static function icon(): string
    {
        return 'heroicon-o-minus';
    }

    public static function category(): string
    {
        return 'Layout';
    }

    public static function schema(): array
    {
        return [
            ToggleButtons::make('style')->label('Line')->inline()->default('solid')
                ->options(['solid' => 'Solid', 'dashed' => 'Dashed', 'dotted' => 'Dotted']),
            ToggleButtons::make('width')->label('Length')->inline()->default('full')
                ->options(['short' => 'Short', 'full' => 'Full width']),
        ];
    }

    public static function defaults(): array
    {
        return ['style' => 'solid', 'width' => 'full'];
    }
}
