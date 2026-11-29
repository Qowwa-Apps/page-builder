<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;

final class Button extends Block
{
    public static function name(): string
    {
        return 'button';
    }

    public static function icon(): string
    {
        return 'heroicon-o-cursor-arrow-rays';
    }

    public static function category(): string
    {
        return 'Components';
    }

    public static function schema(): array
    {
        return [
            TextInput::make('label')->label('Button text')->required(),
            TextInput::make('url')->label('Link to')->placeholder('/contact or https://example.com')->required(),
            ToggleButtons::make('variant')->label('Style')->inline()->default('primary')
                ->options(['primary' => 'Main', 'secondary' => 'Subtle', 'outline' => 'Outline']),
            ToggleButtons::make('align')->label('Alignment')->inline()->default('start')
                ->options(['start' => 'Left', 'center' => 'Center', 'end' => 'Right'])
                ->icons(['start' => 'heroicon-m-bars-3-bottom-left', 'center' => 'heroicon-m-bars-3', 'end' => 'heroicon-m-bars-3-bottom-right']),
            Toggle::make('new_tab')->label('Open in a new tab'),
        ];
    }

    public static function defaults(): array
    {
        return ['label' => 'Click me', 'url' => '#', 'variant' => 'primary', 'align' => 'start', 'new_tab' => false];
    }
}
