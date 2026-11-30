<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Qowwa\PageBuilder\Support\Palette;

final class Heading extends Block
{
    public static function name(): string
    {
        return 'heading';
    }

    public static function icon(): string
    {
        return 'heroicon-o-h1';
    }

    public static function category(): string
    {
        return 'Text';
    }

    public static function schema(): array
    {
        return [
            TextInput::make('text')->label('Heading text')->required(),
            ToggleButtons::make('level')->label('Size')->inline()->default('h2')->required()
                ->options(['h1' => 'Page title', 'h2' => 'Section', 'h3' => 'Sub-section', 'h4' => 'Small']),
            ToggleButtons::make('align')->label('Alignment')->inline()->default('start')
                ->options(['start' => 'Left', 'center' => 'Center', 'end' => 'Right'])
                ->icons(['start' => 'heroicon-m-bars-3-bottom-left', 'center' => 'heroicon-m-bars-3', 'end' => 'heroicon-m-bars-3-bottom-right']),
            ToggleButtons::make('color')->label('Colour')->inline()->default('default')
                ->options(['default' => 'Site default'] + Palette::options()),
        ];
    }

    public static function defaults(): array
    {
        return ['text' => 'Your heading', 'level' => 'h2', 'align' => 'start', 'color' => 'default'];
    }
}
