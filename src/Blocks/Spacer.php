<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\ToggleButtons;

final class Spacer extends Block
{
    public static function name(): string
    {
        return 'spacer';
    }

    public static function icon(): string
    {
        return 'heroicon-o-arrows-up-down';
    }

    public static function category(): string
    {
        return 'Layout';
    }

    public static function schema(): array
    {
        return [ToggleButtons::make('size')->label('Height')->inline()->default('md')
            ->options(['sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large', 'xl' => 'Extra large'])];
    }

    public static function defaults(): array
    {
        return ['size' => 'md'];
    }
}
