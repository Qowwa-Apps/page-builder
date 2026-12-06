<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final class Media
{
    /** Public URL for a stored upload path, an absolute URL, or a FileUpload state array. */
    public static function url(mixed $src): ?string
    {
        if (is_array($src)) {
            $src = $src[array_key_first($src)] ?? null;
        }
        if (! is_string($src) || $src === '') {
            return null;
        }
        if (preg_match('~^(https?://|/)~i', $src)) {
            return $src;
        }

        return Storage::disk(config('page-builder.media.disk'))->url($src);
    }

    /**
     * Real pixel size of an upload (a path on the media disk or a Livewire temporary upload; URLs are not fetched).
     *
     * @return array{w: int, h: int}|null
     */
    public static function dimensions(mixed $src): ?array
    {
        if (is_array($src)) {
            $src = $src[array_key_first($src)] ?? null;
        }
        try {
            if ($src instanceof UploadedFile) {
                $info = @getimagesize($src->getRealPath());
            } elseif (is_string($src) && $src !== '' && ! preg_match('~^(https?://|/)~i', $src)) {
                $disk = Storage::disk(config('page-builder.media.disk'));
                if (! $disk->exists($src)) {
                    return null;
                }
                $local = config('filesystems.disks.'.config('page-builder.media.disk').'.driver') === 'local';
                $info = $local
                    ? @getimagesize($disk->path($src))
                    : @getimagesizefromstring((string) $disk->get($src));
            }
        } catch (\Throwable) {
            return null;
        }

        return isset($info) && $info !== false && $info[0] > 0 ? ['w' => (int) $info[0], 'h' => (int) $info[1]] : null;
    }

    /** Only allow links editors can reasonably mean; anything else (javascript:, data:) becomes '#'. */
    public static function safeLink(?string $url): string
    {
        $url = trim((string) $url);
        if (preg_match('~^www\.~i', $url)) {
            $url = 'https://'.$url; // editors often type the address without the scheme
        }

        return preg_match('~^(https?://|/|#|mailto:|tel:)~i', $url) ? $url : '#';
    }
}
