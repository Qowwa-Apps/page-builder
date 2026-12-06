<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Qowwa\PageBuilder\Blocks\Concerns\HasMediaSize;
use Qowwa\PageBuilder\Support\Media;

final class Image extends Block
{
    use HasMediaSize;

    public static function name(): string
    {
        return 'image';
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
            FileUpload::make('src')->label(__('page-builder::blocks.image.image'))
                ->image()->imageEditor()
                ->disk(config('page-builder.media.disk'))
                ->directory(config('page-builder.media.directory'))
                ->visibility('public')
                ->live()
                ->helperText(function ($get): ?string {
                    $size = Media::dimensions($get('src'));

                    return $size === null ? null
                        : __('page-builder::blocks.image.picture_size', ['w' => $size['w'], 'h' => $size['h']]);
                })
                ->required(),
            ...self::sizeFields(),
            TextInput::make('alt')->label(__('page-builder::blocks.image.describe_the_image'))->helperText(__('page-builder::blocks.image.read_aloud_to_people_who')),
            TextInput::make('caption')->label(__('page-builder::blocks.image.caption_optional')),
        ];
    }

    public static function defaults(): array
    {
        return ['src' => null, 'alt' => '', 'caption' => '', 'size' => 'full', 'align' => 'center', 'w' => null, 'h' => null];
    }

    /** Remember the picture's real size so pages can cap its width without touching the disk. */
    public static function prepareSettings(array $data): array
    {
        $size = Media::dimensions($data['src'] ?? null);
        $data['w'] = $size['w'] ?? null;
        $data['h'] = $size['h'] ?? null;

        return $data;
    }
}
