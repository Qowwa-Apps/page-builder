<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Qowwa\PageBuilder\Blocks\Concerns\HasThemeColor;

final class Carousel extends Block
{
    use HasThemeColor;

    public static int $version = 2;

    public static function name(): string
    {
        return 'carousel';
    }

    public static function icon(): string
    {
        return 'heroicon-o-photo';
    }

    public static function category(): string
    {
        return 'Media';
    }

    public static function schema(): array
    {
        return [
            // One multi-file field: pick several pictures at once, drag to reorder.
            FileUpload::make('images')->label(__('page-builder::blocks.carousel.pictures'))->image()->multiple()->reorderable()->required()
                ->disk(config('page-builder.media.disk'))
                ->directory(config('page-builder.media.directory'))
                ->visibility('public')
                ->helperText(__('page-builder::blocks.carousel.choose_as_many_pictures_as')),
            Toggle::make('arrows')->label(__('page-builder::blocks.carousel.show_arrows'))->default(true),
            Toggle::make('dots')->label(__('page-builder::blocks.carousel.show_dots'))->default(true),
            self::colorField(__('page-builder::blocks.carousel.arrow_and_dot_colour')),
            Toggle::make('autoplay')->label(__('page-builder::blocks.carousel.move_to_the_next_picture'))->default(false),
        ];
    }

    public static function defaults(): array
    {
        return ['images' => [], 'arrows' => true, 'dots' => true, 'autoplay' => false, 'color' => 'primary'];
    }

    /** v1 stored one slide per picture (with description/caption); v2 is a plain list of pictures. */
    public static function upgrade(array $props, int $from): array
    {
        if ($from < 2 && array_key_exists('slides', $props)) {
            $images = [];
            foreach ((array) ($props['slides'] ?? []) as $slide) {
                $image = is_array($slide['image'] ?? null) ? ($slide['image'][array_key_first($slide['image'])] ?? null) : ($slide['image'] ?? null);
                if (is_string($image) && $image !== '') {
                    $images[] = $image;
                }
            }
            $props['images'] = $images;
            unset($props['slides']);
        }

        return $props;
    }
}
