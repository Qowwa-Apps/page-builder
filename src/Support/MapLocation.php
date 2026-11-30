<?php

declare(strict_types=1);

namespace Qowwa\PageBuilder\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Turns what an editor pastes into a map location, without any Google API key:
 * "lat, lng" coordinates, a Google Maps link (place, search, share, embed) or a short maps.app.goo.gl link.
 * Short links are followed server-side, one hop at a time, and only through Google hosts.
 */
final class MapLocation
{
    private const MAX_HOPS = 5;

    /**
     * @return array{lat: float|null, lng: float|null, place: string|null, query: string|null}|null null when nothing usable was found
     */
    public static function resolve(string $input): ?array
    {
        $input = trim($input);
        if ($input === '') {
            return null;
        }

        // The form asks on every render and short links cost a request: remember answers for an hour.
        return Cache::remember('page-builder:map:'.sha1($input), 3600, fn () => self::detect($input));
    }

    /** Embedded iframe code is fine too: use its src. */
    private static function detect(string $input): ?array
    {
        if (preg_match('~<iframe[^>]+src=["\']([^"\']+)["\']~i', $input, $m)) {
            $input = html_entity_decode($m[1]);
        }

        if (($point = self::coordinates($input)) !== null) {
            return ['lat' => $point[0], 'lng' => $point[1], 'place' => null, 'query' => null];
        }

        $url = filter_var($input, FILTER_VALIDATE_URL) ? $input : (preg_match('~^[a-z0-9.-]+\.[a-z]{2,}/~i', $input) ? 'https://'.$input : null);
        if ($url === null || ! self::allowedHost($url)) {
            return null;
        }
        if (in_array(parse_url($url, PHP_URL_HOST), ['maps.app.goo.gl', 'goo.gl'], true)) {
            $url = self::follow($url);
            if ($url === null) {
                return null;
            }
        }

        return self::fromUrl($url);
    }

    /** @return array{0: float, 1: float}|null */
    private static function coordinates(string $text): ?array
    {
        if (! preg_match('~^\s*(-?\d{1,2}(?:\.\d+)?)\s*[,;]?\s+(-?\d{1,3}(?:\.\d+)?)\s*$|^\s*(-?\d{1,2}(?:\.\d+)?)\s*[,;]\s*(-?\d{1,3}(?:\.\d+)?)\s*$~', $text, $m)) {
            return null;
        }
        $lat = (float) ($m[1] !== '' ? $m[1] : $m[3]);
        $lng = (float) ($m[2] !== '' ? $m[2] : $m[4]);

        return abs($lat) <= 90 && abs($lng) <= 180 ? [$lat, $lng] : null;
    }

    private static function allowedHost(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['port'])) {
            return false;
        }
        $host = strtolower((string) ($parts['host'] ?? ''));

        return $host === 'maps.app.goo.gl' || $host === 'goo.gl'
            || (bool) preg_match('~^(?:[a-z0-9-]+\.)*google\.(?:com|[a-z]{2})(?:\.[a-z]{2})?$~', $host);
    }

    /** Follows redirects manually so every hop can be checked against the Google host list. */
    private static function follow(string $url): ?string
    {
        for ($hop = 0; $hop < self::MAX_HOPS; $hop++) {
            if (! in_array(parse_url($url, PHP_URL_HOST), ['maps.app.goo.gl', 'goo.gl'], true)) {
                return $url;
            }
            try {
                $response = Http::withoutRedirecting()->timeout(5)->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; PageBuilder)'])->get($url);
            } catch (\Throwable) {
                return null;
            }
            $next = $response->header('Location');
            if (! $response->redirect() || $next === '') {
                return null;
            }
            if (str_starts_with($next, '/')) {
                $next = 'https://'.parse_url($url, PHP_URL_HOST).$next;
            }
            if (! self::allowedHost($next)) {
                return null;
            }
            $url = $next;
        }

        return null;
    }

    private static function fromUrl(string $url): ?array
    {
        $full = urldecode($url);
        $path = (string) parse_url($full, PHP_URL_PATH);
        parse_str((string) parse_url($full, PHP_URL_QUERY), $query);

        $lat = $lng = $q = null;
        $num = '(-?\d+(?:\.\d+)?)';
        if (preg_match("~!3d{$num}!4d{$num}~", $full, $m)) {                 // the exact pin
            [$lat, $lng] = [(float) $m[1], (float) $m[2]];
        } elseif (preg_match("~!2d{$num}!3d{$num}~", $full, $m)) {           // "embed a map" links (lng first)
            [$lat, $lng] = [(float) $m[2], (float) $m[1]];
        } elseif (preg_match("~@{$num},{$num}~", $path, $m)) {               // map centre
            [$lat, $lng] = [(float) $m[1], (float) $m[2]];
        } else {
            foreach (['q', 'query', 'll', 'center', 'destination'] as $key) {
                $value = trim((string) ($query[$key] ?? ''));
                if ($value === '') {
                    continue;
                }
                if (($point = self::coordinates($value)) !== null) {
                    [$lat, $lng] = $point;
                } else {
                    $q = $value;
                }
                break;
            }
            if ($lat === null && $q === null && preg_match('~/maps/search/([^/@]+)~', $path, $m)) {
                $q = trim(str_replace('+', ' ', $m[1]));
            }
        }

        $place = preg_match('~/maps/place/([^/@]+)~', $path, $m) ? trim(str_replace('+', ' ', $m[1])) : null;
        if ($lat === null && $q === null && $place !== null && $place !== '') {
            $q = $place;
        }
        if ($lat !== null && (abs($lat) > 90 || abs($lng) > 180)) {
            return null;
        }
        if ($lat === null && $q === null) {
            return null;
        }

        return ['lat' => $lat, 'lng' => $lng, 'place' => $place ?: ($lat === null ? $q : null), 'query' => $lat === null ? $q : null];
    }
}
