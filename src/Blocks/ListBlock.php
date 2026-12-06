<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Get;
use Qowwa\PageBuilder\Blocks\Concerns\HasThemeColor;

/** "List" is a reserved word in PHP, hence the class name. Stored name stays "list". */
final class ListBlock extends Block
{
    use HasThemeColor;

    public static function name(): string
    {
        return 'list';
    }

    public static function icon(): string
    {
        return 'heroicon-o-list-bullet';
    }

    public static function category(): string
    {
        return 'Text';
    }

    public static function schema(): array
    {
        return [
            ToggleButtons::make('style')->label(__('page-builder::blocks.list.style'))->inline()->default('bullets')
                ->options(['bullets' => __('page-builder::blocks.list.bullets'), 'numbers' => __('page-builder::blocks.list.numbers'), 'checks' => __('page-builder::blocks.list.check_marks')])->live(),
            self::colorField(__('page-builder::blocks.list.check_mark_colour'))->visible(fn (Get $get): bool => $get('style') === 'checks'),
            Repeater::make('items')->label(__('page-builder::blocks.list.items'))->simple(TextInput::make('text')->required())
                ->addActionLabel(__('page-builder::blocks.list.add_item'))->reorderable()->minItems(1),
        ];
    }

    public static function defaults(): array
    {
        return ['style' => 'bullets', 'items' => [__('page-builder::blocks.list.default_item_1'), __('page-builder::blocks.list.default_item_2'), __('page-builder::blocks.list.default_item_3')], 'color' => 'primary'];
    }
}
