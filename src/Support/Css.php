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

    /**
     * `.pb-page{--pb-…}` declaration for the theme's tokens, or '' when none. Scoped to the page wrapper, not :root,
     * so tokens can reference host variables defined on a layout wrapper (e.g. `var(--brand)` under `.site`), and
     * unlayered, so they override the layered defaults in page-builder.css.
     */
    public static function tokens(Theme $theme): string
    {
        $decls = '';
        foreach ($theme->tokens() as $name => $value) {
            $name = preg_replace('/[^a-z0-9-]/i', '', (string) $name);
            $value = preg_replace('/[<>{};]/', '', (string) $value);
            $decls .= "--pb-{$name}:{$value};";
        }

        return $decls === '' ? '' : ".pb-page{{$decls}}";
    }

    /**
     * Palette colours as custom properties plus the rules that apply them. Unlayered on purpose and one
     * class deeper than a bare `h2 {}`, so an editor's explicit colour choice beats the site's defaults.
     */
    public static function palette(Theme $theme): string
    {
        $vars = '';
        $rules = '';
        foreach ($theme->palette() as $key => $entry) {
            $key = Palette::key($key);
            $color = preg_replace('/[<>{};"\']/', '', (string) $entry['color']);
            if ($key === '' || $color === '') {
                continue;
            }
            $on = preg_replace('/[<>{};"\']/', '', $entry['on']);
            $vars .= "--pb-color-{$key}:{$color};--pb-on-color-{$key}:{$on};";
            // Accent: what coloured blocks (button, quote, list, tabs, carousel) draw with.
            $rules .= ".pb-page .pb-accent-{$key}{--pb-accent:var(--pb-color-{$key});--pb-on-accent:var(--pb-on-color-{$key})}";
            $rules .= ".pb-page .pb-color-{$key}{color:var(--pb-color-{$key})}"
                .".pb-page .pb-text span.color[data-color=\"{$key}\"]{color:var(--pb-color-{$key})}";
        }

        return $vars === '' ? '' : ".pb-page{{$vars}}.pb-page .pb-text span.color{color:var(--color)}{$rules}";
    }
}
