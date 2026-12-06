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
            ToggleButtons::make('style')->label(__('page-builder::blocks.divider.line'))->inline()->default('solid')
                ->options(['solid' => __('page-builder::blocks.divider.solid'), 'dashed' => __('page-builder::blocks.divider.dashed'), 'dotted' => __('page-builder::blocks.divider.dotted')]),
            ToggleButtons::make('width')->label(__('page-builder::blocks.divider.length'))->inline()->default('full')
                ->options(['short' => __('page-builder::blocks.divider.short'), 'full' => __('page-builder::blocks.divider.full_width')]),
        ];
    }

    public static function defaults(): array
    {
        return ['style' => 'solid', 'width' => 'full'];
    }
}
