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
            TextInput::make('text')->label(__('page-builder::blocks.heading.heading_text'))->required(),
            ToggleButtons::make('level')->label(__('page-builder::blocks.heading.size'))->inline()->default('h2')->required()
                ->options(['h1' => __('page-builder::blocks.heading.page_title'), 'h2' => __('page-builder::blocks.heading.section'), 'h3' => __('page-builder::blocks.heading.sub_section'), 'h4' => __('page-builder::blocks.heading.small')]),
            ToggleButtons::make('align')->label(__('page-builder::blocks.heading.alignment'))->inline()->default('start')
                ->options(['start' => __('page-builder::blocks.heading.left'), 'center' => __('page-builder::blocks.heading.center'), 'end' => __('page-builder::blocks.heading.right')])
                ->icons(['start' => 'heroicon-m-bars-3-bottom-left', 'center' => 'heroicon-m-bars-3', 'end' => 'heroicon-m-bars-3-bottom-right']),
            ToggleButtons::make('color')->label(__('page-builder::blocks.heading.colour'))->inline()->default('default')
                ->options(['default' => __('page-builder::blocks.heading.site_default')] + Palette::options()),
        ];
    }

    public static function defaults(): array
    {
        return ['text' => __('page-builder::blocks.heading.default_text'), 'level' => 'h2', 'align' => 'start', 'color' => 'default'];
    }
}
