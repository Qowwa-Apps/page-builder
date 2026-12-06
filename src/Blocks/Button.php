<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Qowwa\PageBuilder\Blocks\Concerns\HasThemeColor;

final class Button extends Block
{
    use HasThemeColor;

    /** v1 had one `variant` (primary / secondary / outline); v2 splits it into `color` and `style`. */
    public static int $version = 2;

    /** @var array<string, string> */
    public const STYLES = ['solid' => 'Solid', 'subtle' => 'Subtle', 'outline' => 'Outline'];

    /** @return array<string, string> style key => translated label */
    public static function styleOptions(): array
    {
        return [
            'solid' => __('page-builder::blocks.button.style_solid'),
            'subtle' => __('page-builder::blocks.button.style_subtle'),
            'outline' => __('page-builder::blocks.button.style_outline'),
        ];
    }

    public static function name(): string
    {
        return 'button';
    }

    public static function icon(): string
    {
        return 'heroicon-o-cursor-arrow-rays';
    }

    public static function category(): string
    {
        return 'Components';
    }

    public static function schema(): array
    {
        return [
            TextInput::make('label')->label(__('page-builder::blocks.button.button_text'))->required(),
            TextInput::make('url')->label(__('page-builder::blocks.button.link_to'))->placeholder(__('page-builder::blocks.button.contact_or_https_example_com'))->helperText(__('page-builder::blocks.button.for_another_website_paste_the'))->required(),
            self::colorField(),
            ToggleButtons::make('style')->label(__('page-builder::blocks.button.style'))->inline()->default('solid')->options(self::styleOptions()),
            ToggleButtons::make('align')->label(__('page-builder::blocks.button.alignment'))->inline()->default('start')
                ->options(['start' => __('page-builder::blocks.button.left'), 'center' => __('page-builder::blocks.button.center'), 'end' => __('page-builder::blocks.button.right')])
                ->icons(['start' => 'heroicon-m-bars-3-bottom-left', 'center' => 'heroicon-m-bars-3', 'end' => 'heroicon-m-bars-3-bottom-right']),
            Toggle::make('new_tab')->label(__('page-builder::blocks.button.open_in_a_new_tab')),
        ];
    }

    public static function defaults(): array
    {
        return ['label' => __('page-builder::blocks.button.default_label'), 'url' => '#', 'color' => 'primary', 'style' => 'solid', 'align' => 'start', 'new_tab' => false];
    }

    public static function upgrade(array $props, int $from): array
    {
        if ($from < 2 && array_key_exists('variant', $props)) {
            [$props['style'], $props['color']] = match ($props['variant']) {
                'secondary' => ['solid', 'secondary'],
                'outline' => ['outline', 'primary'],
                default => ['solid', 'primary'],
            };
            unset($props['variant']);
        }

        return $props;
    }
}
