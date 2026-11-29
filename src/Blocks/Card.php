<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

final class Card extends Block
{
    public static function name(): string
    {
        return 'card';
    }

    public static function icon(): string
    {
        return 'heroicon-o-rectangle-stack';
    }

    public static function category(): string
    {
        return 'Components';
    }

    public static function schema(): array
    {
        return [
            FileUpload::make('image')->label('Image (optional)')->image()
                ->disk(config('page-builder.media.disk'))->directory(config('page-builder.media.directory'))->visibility('public'),
            TextInput::make('title')->label('Title')->required(),
            Textarea::make('text')->label('Text')->rows(3),
            TextInput::make('button_label')->label('Button text (optional)'),
            TextInput::make('button_url')->label('Button link')->placeholder('/contact')
                ->requiredWith('button_label'),
        ];
    }

    public static function defaults(): array
    {
        return ['image' => null, 'title' => 'Card title', 'text' => 'A short description.', 'button_label' => '', 'button_url' => ''];
    }
}
