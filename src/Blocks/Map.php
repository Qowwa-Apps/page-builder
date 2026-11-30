<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Blocks;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Qowwa\PageBuilder\Support\MapLocation;

/**
 * Google Maps embed that needs no API key. The editor pastes a Google Maps link (any share link) or
 * "lat, lng" coordinates; the parsed location is stored in the props, so rendering never touches the network.
 */
final class Map extends Block
{
    private const ZOOM = ['street' => 17, 'area' => 15, 'city' => 12];

    public static function name(): string
    {
        return 'map';
    }

    public static function label(): string
    {
        return 'Google Map';
    }

    public static function icon(): string
    {
        return 'heroicon-o-map-pin';
    }

    public static function category(): string
    {
        return 'Components';
    }

    public static function schema(): array
    {
        return [
            TextInput::make('input')->label('Google Maps link or coordinates')->required()
                ->placeholder('https://maps.app.goo.gl/… or 30.0444, 31.2357')
                ->live(onBlur: true)
                ->afterStateUpdated(function ($state, $set): void {
                    $found = MapLocation::resolve((string) $state);
                    $set('lat', $found['lat'] ?? null);
                    $set('lng', $found['lng'] ?? null);
                    $set('place', $found['place'] ?? null);
                    $set('query', $found['query'] ?? null);
                })
                ->helperText(function ($get): string {
                    $input = trim((string) $get('input'));
                    if ($input === '') {
                        return 'In Google Maps press Share, copy the link and paste it here. Or type the coordinates.';
                    }
                    $found = MapLocation::resolve($input);
                    if ($found === null) {
                        return 'We could not find a place in that. Paste a Google Maps link or coordinates like 30.0444, 31.2357.';
                    }
                    $where = $found['lat'] !== null ? round($found['lat'], 5).', '.round($found['lng'], 5) : 'searched on the map';

                    return 'Found: '.($found['place'] ? $found['place'].' · ' : '').$where;
                })
                ->rule(fn () => function (string $attribute, mixed $value, \Closure $fail): void {
                    if (MapLocation::resolve((string) $value) === null) {
                        $fail('Paste a Google Maps link or coordinates like 30.0444, 31.2357.');
                    }
                }),
            Hidden::make('lat'), Hidden::make('lng'), Hidden::make('place'), Hidden::make('query'),
            ToggleButtons::make('zoom')->label('How close')->inline()->default('area')
                ->options(['street' => 'Street', 'area' => 'Neighbourhood', 'city' => 'City']),
            ToggleButtons::make('height')->label('Height')->inline()->default('medium')
                ->options(['short' => 'Short', 'medium' => 'Medium', 'tall' => 'Tall']),
        ];
    }

    public static function defaults(): array
    {
        return ['input' => '', 'lat' => null, 'lng' => null, 'place' => null, 'query' => null, 'zoom' => 'area', 'height' => 'medium'];
    }

    /** Keep the stored location in step with the pasted text, even if the live update did not run. */
    public static function prepareSettings(array $data): array
    {
        $input = trim((string) ($data['input'] ?? ''));
        if ($input !== '') {
            $found = MapLocation::resolve($input);
            foreach (['lat', 'lng', 'place', 'query'] as $key) {
                $data[$key] = $found[$key] ?? null;
            }
        }

        return $data;
    }

    /** Google embed URL for the stored location, or null when there is none. */
    public static function embedUrl(array $props): ?string
    {
        $zoom = self::ZOOM[$props['zoom'] ?? 'area'] ?? self::ZOOM['area'];
        $lat = $props['lat'] ?? null;
        $lng = $props['lng'] ?? null;
        if (is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180) {
            $place = trim(str_replace(['(', ')'], '', (string) ($props['place'] ?? '')));
            $q = (float) $lat.','.(float) $lng.($place !== '' ? " ({$place})" : '');
        } elseif (($query = trim((string) ($props['query'] ?? ''))) !== '') {
            $q = $query;
        } else {
            return null;
        }
        $lang = preg_replace('/[^a-z-]/i', '', app()->getLocale()) ?: 'en';

        return 'https://maps.google.com/maps?'.http_build_query(['q' => $q, 'z' => $zoom, 'hl' => $lang, 'output' => 'embed']);
    }
}
