<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks\Concerns;

use Filament\Forms\Components\ToggleButtons;

/** Plain-language size and alignment choices shared by Image and Video. */
trait HasMediaSize
{
    /** @return list<ToggleButtons> */
    protected static function sizeFields(): array
    {
        return [
            ToggleButtons::make('size')->label('Size')->inline()->default('full')
                ->options(['small' => 'Small', 'medium' => 'Medium', 'large' => 'Large', 'full' => 'Full width']),
            ToggleButtons::make('align')->label('Position')->inline()->default('center')
                ->options(['start' => 'Left', 'center' => 'Center', 'end' => 'Right'])
                ->icons(['start' => 'heroicon-m-bars-3-bottom-left', 'center' => 'heroicon-m-bars-3', 'end' => 'heroicon-m-bars-3-bottom-right']),
        ];
    }

    /** CSS classes for the chosen size and position (unknown values fall back to the defaults). */
    public static function sizeClasses(array $props): string
    {
        $size = in_array($props['size'] ?? '', ['small', 'medium', 'large', 'full'], true) ? $props['size'] : 'full';
        $align = in_array($props['align'] ?? '', ['start', 'center', 'end'], true) ? $props['align'] : 'center';

        return "pb-size-{$size} pb-self-{$align}";
    }
}
