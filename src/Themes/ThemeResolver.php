<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Themes;

use InvalidArgumentException;
use Qowwa\PageBuilder\Contracts\Theme;

final class ThemeResolver
{
    public function resolve(?string $name = null): Theme
    {
        $name ??= config('page-builder.theme');
        $definition = config("page-builder.themes.{$name}");

        return match (true) {
            is_array($definition) => new ConfigTheme($definition),
            is_string($definition) && is_a($definition, Theme::class, true) => app($definition),
            default => throw new InvalidArgumentException("Page builder theme [{$name}] is not defined in config/page-builder.php."),
        };
    }
}
