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
            Textarea::make('text')->label(__('page-builder::blocks.quote.quote'))->rows(3)->required(),
            TextInput::make('author')->label(__('page-builder::blocks.quote.who_said_it')),
            TextInput::make('role')->label(__('page-builder::blocks.quote.their_role_or_company')),
            self::colorField(__('page-builder::blocks.quote.line_colour')),
        ];
    }

    public static function defaults(): array
    {
        return ['text' => __('page-builder::blocks.quote.default_text'), 'author' => __('page-builder::blocks.quote.default_author'), 'role' => '', 'color' => 'primary'];
    }
}
