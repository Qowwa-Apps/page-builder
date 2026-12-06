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
            FileUpload::make('image')->label(__('page-builder::blocks.card.image_optional'))->image()
                ->disk(config('page-builder.media.disk'))->directory(config('page-builder.media.directory'))->visibility('public'),
            TextInput::make('title')->label(__('page-builder::blocks.card.title'))->required(),
            Textarea::make('text')->label(__('page-builder::blocks.card.text'))->rows(3),
            TextInput::make('button_label')->label(__('page-builder::blocks.card.button_text_optional')),
            TextInput::make('button_url')->label(__('page-builder::blocks.card.button_link'))->placeholder(__('page-builder::blocks.card.contact'))->helperText(__('page-builder::blocks.card.for_another_website_paste_the'))
                ->requiredWith('button_label'),
        ];
    }

    public static function defaults(): array
    {
        return ['image' => null, 'title' => __('page-builder::blocks.card.default_title'), 'text' => __('page-builder::blocks.card.default_text'), 'button_label' => '', 'button_url' => ''];
    }
}
