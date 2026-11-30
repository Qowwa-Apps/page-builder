<?php

use Illuminate\Support\Facades\Http;
use Qowwa\PageBuilder\Blocks\Map;
use Qowwa\PageBuilder\Support\MapLocation;

it('reads coordinates in the usual ways and rejects impossible ones', function (string $input, ?array $expected) {
    $found = MapLocation::resolve($input);
    expect($found === null ? null : [$found['lat'], $found['lng']])->toBe($expected);
})->with([
    ['30.0444, 31.2357', [30.0444, 31.2357]],
    ['30.0444,31.2357', [30.0444, 31.2357]],
    ['-33.8688 151.2093', [-33.8688, 151.2093]],
    ['91, 10', null],
    ['10, 181', null],
    ['hello', null],
    ['', null],
]);

it('reads a place link, preferring the exact pin over the map centre', function () {
    $found = MapLocation::resolve('https://www.google.com/maps/place/Giza+Pyramids/@29.9772,31.1325,15z/data=!3m1!4b1!4m6!3m5!1s0x0:0x0!8m2!3d29.9792345!4d31.1342019');

    expect($found)->toBe(['lat' => 29.9792345, 'lng' => 31.1342019, 'place' => 'Giza Pyramids', 'query' => null]);
});

it('reads centre-only links, q= coordinates, q= text and pasted iframe code', function () {
    expect(MapLocation::resolve('https://www.google.com/maps/@30.05,31.23,14z'))->toMatchArray(['lat' => 30.05, 'lng' => 31.23])
        ->and(MapLocation::resolve('https://maps.google.com/?q=30.1,31.2'))->toMatchArray(['lat' => 30.1, 'lng' => 31.2])
        ->and(MapLocation::resolve('https://www.google.com/maps?q=Tahrir+Square+Cairo'))->toMatchArray(['lat' => null, 'query' => 'Tahrir Square Cairo'])
        ->and(MapLocation::resolve('<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!2d31.1342!3d29.9792!2m3" width="600"></iframe>'))
        ->toMatchArray(['lat' => 29.9792, 'lng' => 31.1342]);
});

it('follows short links through Google only', function () {
    Http::fake([
        'maps.app.goo.gl/ok' => Http::response('', 302, ['Location' => 'https://www.google.com/maps/place/Cafe/@30.0,31.0,17z/data=!3d30.01!4d31.02']),
        'maps.app.goo.gl/evil' => Http::response('', 302, ['Location' => 'https://evil.example/maps/@30.0,31.0,17z']),
        'maps.app.goo.gl/dead' => Http::response('', 500),
    ]);

    expect(MapLocation::resolve('https://maps.app.goo.gl/ok'))->toMatchArray(['lat' => 30.01, 'lng' => 31.02, 'place' => 'Cafe'])
        ->and(MapLocation::resolve('https://maps.app.goo.gl/evil'))->toBeNull()
        ->and(MapLocation::resolve('https://maps.app.goo.gl/dead'))->toBeNull();
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'evil.example'));
});

it('never reads links on other hosts, other schemes or look-alike domains', function (string $url) {
    Http::fake();

    expect(MapLocation::resolve($url))->toBeNull();
    Http::assertNothingSent();
})->with([
    'https://evil.example/maps/@30,31,10z',
    'http://www.google.com/maps/@30,31,10z',
    'https://google.com.evil.example/maps/@30,31,10z',
    'https://notgoogle.com/maps/@30,31,10z',
    'javascript:alert(1)',
]);

it('builds a safe embed URL and none when nothing was found', function () {
    $url = Map::embedUrl(['lat' => 29.9792, 'lng' => 31.1342, 'place' => 'Giza (Pyramids)', 'zoom' => 'street']);

    expect($url)->toStartWith('https://maps.google.com/maps?')->toContain('z=17')->toContain('output=embed')
        ->toContain('q=29.9792%2C31.1342+%28Giza+Pyramids%29')
        ->and(Map::embedUrl(['query' => 'Tahrir Square']))->toContain('q=Tahrir+Square')
        ->and(Map::embedUrl([]))->toBeNull()
        ->and(Map::embedUrl(['lat' => 999, 'lng' => 0]))->toBeNull();
});

it('stores the parsed location when settings are applied and renders without any request', function () {
    Http::fake();
    $props = Map::prepareSettings(['input' => '30.0444, 31.2357', 'zoom' => 'city', 'height' => 'tall']);

    expect($props)->toMatchArray(['lat' => 30.0444, 'lng' => 31.2357]);
    expect(renderBlock('map', $props))->toContain('<iframe')->toContain('pb-map--tall')->toContain('z=12');
    expect(renderBlock('map'))->not->toContain('<iframe');
    Http::assertNothingSent();
});
