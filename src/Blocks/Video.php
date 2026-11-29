<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;

final class Video extends Block
{
    public static function name(): string
    {
        return 'video';
    }

    public static function icon(): string
    {
        return 'heroicon-o-play-circle';
    }

    public static function category(): string
    {
        return 'Media';
    }

    public static function schema(): array
    {
        return [
            TextInput::make('url')->label('YouTube or Vimeo link')->placeholder('https://www.youtube.com/watch?v=…')->required()
                ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                    if (self::embedUrl((string) $value) === null) {
                        $fail('Paste a link to a YouTube or Vimeo video.');
                    }
                }),
            ToggleButtons::make('ratio')->label('Shape')->inline()->default('16/9')
                ->options(['16/9' => 'Wide', '4/3' => 'Classic', '1/1' => 'Square', '9/16' => 'Vertical']),
        ];
    }

    public static function defaults(): array
    {
        return ['url' => '', 'ratio' => '16/9'];
    }

    /** Only YouTube (privacy-enhanced) and Vimeo are embedded; anything else returns null. */
    public static function embedUrl(string $url): ?string
    {
        if (preg_match('~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{6,20})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }
        if (preg_match('~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d{5,12})~', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return null;
    }
}
