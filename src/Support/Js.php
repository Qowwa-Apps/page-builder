<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Support;

final class Js
{
    private static ?string $base = null;

    /** Package behaviour script (tabs, carousel), inlined so hosts need no asset pipeline step. */
    public static function base(): string
    {
        return self::$base ??= str_replace('</script', '<\/script', (string) file_get_contents(__DIR__.'/../../resources/js/page-builder.js'));
    }
}
