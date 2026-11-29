<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Support;

use Qowwa\PageBuilder\Contracts\Theme;

final class Css
{
    private static ?string $base = null;

    /** Package base stylesheet, inlined so hosts need no asset pipeline step. */
    public static function base(): string
    {
        return self::$base ??= (string) preg_replace('/\s+/', ' ', preg_replace('~/\*.*?\*/~s', '', (string) file_get_contents(__DIR__.'/../../resources/css/page-builder.css')));
    }

    /** `:root{--pb-…}` declaration for the theme's tokens, or '' when none. */
    public static function tokens(Theme $theme): string
    {
        $decls = '';
        foreach ($theme->tokens() as $name => $value) {
            $name = preg_replace('/[^a-z0-9-]/i', '', (string) $name);
            $value = preg_replace('/[<>{};]/', '', (string) $value);
            $decls .= "--pb-{$name}:{$value};";
        }

        return $decls === '' ? '' : ":root{{$decls}}";
    }
}
