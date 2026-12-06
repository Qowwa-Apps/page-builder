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
            ToggleButtons::make('size')->label(__('page-builder::blocks.shared.size'))->inline()->default('full')
                ->options(['small' => __('page-builder::blocks.shared.small'), 'medium' => __('page-builder::blocks.shared.medium'), 'large' => __('page-builder::blocks.shared.large'), 'full' => __('page-builder::blocks.shared.full_width')]),
            ToggleButtons::make('align')->label(__('page-builder::blocks.shared.position'))->inline()->default('center')
                ->options(['start' => __('page-builder::blocks.shared.left'), 'center' => __('page-builder::blocks.shared.center'), 'end' => __('page-builder::blocks.shared.right')])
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
