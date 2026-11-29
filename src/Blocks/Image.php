<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;

final class Image extends Block
{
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
            FileUpload::make('src')->label('Image')
                ->image()->imageEditor()
                ->disk(config('page-builder.media.disk'))
                ->directory(config('page-builder.media.directory'))
                ->visibility('public')
                ->required(),
            TextInput::make('alt')->label('Describe the image')->helperText('Read aloud to people who cannot see it.'),
            TextInput::make('caption')->label('Caption (optional)'),
        ];
    }

    public static function defaults(): array
    {
        return ['src' => null, 'alt' => '', 'caption' => ''];
    }
}
