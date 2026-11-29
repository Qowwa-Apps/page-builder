<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Support;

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

    /** Only allow links editors can reasonably mean; anything else (javascript:, data:) becomes '#'. */
    public static function safeLink(?string $url): string
    {
        $url = trim((string) $url);

        return preg_match('~^(https?://|/|#|mailto:|tel:)~i', $url) ? $url : '#';
    }
}
