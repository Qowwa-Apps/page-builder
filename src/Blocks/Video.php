<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\TextInput;
use Qowwa\PageBuilder\Blocks\Concerns\HasMediaSize;

final class Video extends Block
{
    use HasMediaSize;

    public static int $version = 2;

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
            TextInput::make('url')->label(__('page-builder::blocks.video.video_link'))->placeholder(__('page-builder::blocks.video.https_www_youtube_com_watch'))->required()
                ->helperText(__('page-builder::blocks.video.works_with_youtube_vimeo_dailymotion'))
                ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                    if (self::embedUrl((string) $value) === null) {
                        $fail(__('page-builder::blocks.video.paste_a_link'));
                    }
                }),
            ...self::sizeFields(),
        ];
    }

    public static function defaults(): array
    {
        return ['url' => '', 'size' => 'full', 'align' => 'center'];
    }

    /** The old "shape" option is gone: every video is wide now. */
    public static function upgrade(array $props, int $from): array
    {
        unset($props['ratio']);

        return $props;
    }

    /** Only these providers are embedded (privacy-friendly embed URLs); anything else returns null. */
    public static function embedUrl(string $url): ?string
    {
        $url = trim($url);
        $patterns = [
            '~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{6,20})~' => 'https://www.youtube-nocookie.com/embed/%s',
            '~^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d{5,12})~' => 'https://player.vimeo.com/video/%s',
            '~^https?://(?:www\.)?dailymotion\.com/(?:video/|embed/video/)([a-z0-9]{5,12})~i' => 'https://www.dailymotion.com/embed/video/%s',
            '~^https?://dai\.ly/([a-z0-9]{5,12})~i' => 'https://www.dailymotion.com/embed/video/%s',
            '~^https?://(?:www\.)?loom\.com/(?:share|embed)/([a-f0-9]{32})~i' => 'https://www.loom.com/embed/%s',
            '~^https?://(?:[a-z0-9-]+\.)?(?:wistia\.com|wistia\.net)/(?:medias|embed/iframe)/([a-z0-9]{10})~i' => 'https://fast.wistia.net/embed/iframe/%s',
            '~^https?://wi\.st/medias/([a-z0-9]{10})~i' => 'https://fast.wistia.net/embed/iframe/%s',
        ];
        foreach ($patterns as $pattern => $embed) {
            if (preg_match($pattern, $url, $m)) {
                return sprintf($embed, $m[1]);
            }
        }

        return null;
    }
}
