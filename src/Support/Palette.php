<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Support;

use Qowwa\PageBuilder\Contracts\Theme;
use Qowwa\PageBuilder\Themes\ThemeResolver;

/**
 * The colours editors may choose from, taken from the theme of the page being edited.
 * Block schemas are static, so the editor calls use() with the page's theme before building a form.
 */
final class Palette
{
    private const BINDING = 'page-builder.palette-theme';

    /** Scoped to the container, so it never leaks between requests (Octane). */
    public static function use(?string $themeName): void
    {
        app()->instance(self::BINDING, $themeName);
    }

    public static function theme(): Theme
    {
        return app(ThemeResolver::class)->resolve(app()->bound(self::BINDING) ? app(self::BINDING) : null);
    }

    /** Safe CSS-class / data-attribute key. */
    public static function key(mixed $key): string
    {
        return strtolower((string) preg_replace('/[^a-z0-9-]/i', '', (string) $key));
    }

    /** @return array<string, string> key => label */
    public static function options(): array
    {
        $options = [];
        foreach (self::theme()->palette() as $key => $entry) {
            $options[self::key($key)] = $entry['label'];
        }

        return $options;
    }

    /**
     * Class that sets --pb-accent / --pb-on-accent for a block. Unknown or empty keys fall back to primary;
     * a key the theme no longer offers has no rule, so the CSS falls back to --pb-primary.
     */
    public static function accentClass(mixed $key): string
    {
        $key = self::key($key);

        return 'pb-accent-'.($key === '' ? 'primary' : $key);
    }

    /** True when $key is a colour the theme offers. */
    public static function has(mixed $key): bool
    {
        return is_string($key) && $key !== '' && array_key_exists(self::key($key), self::options());
    }
}
