<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks\Concerns;

use Filament\Forms\Components\ToggleButtons;
use Qowwa\PageBuilder\Support\Palette;

/** A "Colour" setting listing the theme palette. Views apply it with Palette::accentClass($props['color']). */
trait HasThemeColor
{
    protected static function colorField(?string $label = null): ToggleButtons
    {
        return ToggleButtons::make('color')->label($label ?? __('page-builder::blocks.shared.colour'))->inline()->default('primary')->options(Palette::options());
    }
}
