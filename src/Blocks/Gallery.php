<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\ToggleButtons;

final class Gallery extends Block
{
    public static function name(): string
    {
        return 'gallery';
    }

    public static function icon(): string
    {
        return 'heroicon-o-squares-2x2';
    }

    public static function category(): string
    {
        return 'Media';
    }

    public static function schema(): array
    {
        return [
            FileUpload::make('images')->label(__('page-builder::blocks.gallery.images'))->image()->multiple()->reorderable()->required()
                ->disk(config('page-builder.media.disk'))->directory(config('page-builder.media.directory'))->visibility('public'),
            // String keys on purpose: numeric-looking keys turn into ints in PHP arrays.
            ToggleButtons::make('columns')->label(__('page-builder::blocks.gallery.images_per_row'))->inline()->default('c3')
                ->options(['c2' => '2', 'c3' => '3', 'c4' => '4']),
        ];
    }

    public static function defaults(): array
    {
        return ['images' => [], 'columns' => 'c3'];
    }
}
