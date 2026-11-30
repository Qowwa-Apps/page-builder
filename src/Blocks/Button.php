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
            TextInput::make('label')->label('Button text')->required(),
            TextInput::make('url')->label('Link to')->placeholder('/contact or https://example.com')->required(),
            self::colorField(),
            ToggleButtons::make('style')->label('Style')->inline()->default('solid')->options(self::STYLES),
            ToggleButtons::make('align')->label('Alignment')->inline()->default('start')
                ->options(['start' => 'Left', 'center' => 'Center', 'end' => 'Right'])
                ->icons(['start' => 'heroicon-m-bars-3-bottom-left', 'center' => 'heroicon-m-bars-3', 'end' => 'heroicon-m-bars-3-bottom-right']),
            Toggle::make('new_tab')->label('Open in a new tab'),
        ];
    }

    public static function defaults(): array
    {
        return ['label' => 'Click me', 'url' => '#', 'color' => 'primary', 'style' => 'solid', 'align' => 'start', 'new_tab' => false];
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
