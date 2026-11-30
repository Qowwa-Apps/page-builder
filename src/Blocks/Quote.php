<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Qowwa\PageBuilder\Blocks\Concerns\HasThemeColor;

final class Quote extends Block
{
    use HasThemeColor;

    public static function name(): string
    {
        return 'quote';
    }

    public static function icon(): string
    {
        return 'heroicon-o-chat-bubble-bottom-center-text';
    }

    public static function category(): string
    {
        return 'Text';
    }

    public static function schema(): array
    {
        return [
            Textarea::make('text')->label('Quote')->rows(3)->required(),
            TextInput::make('author')->label('Who said it'),
            TextInput::make('role')->label('Their role or company'),
            self::colorField('Line colour'),
        ];
    }

    public static function defaults(): array
    {
        return ['text' => 'This changed how we work.', 'author' => 'A happy customer', 'role' => '', 'color' => 'primary'];
    }
}
