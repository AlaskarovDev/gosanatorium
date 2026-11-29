<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\TourBooking\App\Models\Service;

/**
 * Points for the home page sanatorium map (Azerbaijan / Georgia tabs).
 *
 * Built from active sanatoriums in the database, so new or removed sanatoriums
 * appear on the map without code changes. Coordinates come from the
 * latitude/longitude fields or, if empty, from the Google Maps embed link
 * entered in the admin (google_map_url).
 */
class SanatoriumMap
{
    private const CACHE_KEY = 'home_sanatorium_map_v2';

    public const COUNTRY_KEYS = ['Азербайджан' => 'az', 'Грузия' => 'ge'];

    /** [lat, lng] or null. Reads the latitude/longitude fields, then the Google Maps link. */
    public static function coords(?string $lat, ?string $lng, ?string $mapUrl): ?array
    {
        if (is_numeric($lat) && is_numeric($lng)) {
            [$la, $lo] = [(float) $lat, (float) $lng];
        } else {
            [$la, $lo] = self::coordsFromUrl((string) $mapUrl) ?? [null, null];
        }
        if ($la === null || $lo === null || ($la == 0.0 && $lo == 0.0) || abs($la) > 90 || abs($lo) > 180) {
            return null;
        }

        return [round($la, 6), round($lo, 6)];
    }

    /** Coordinates from a Google Maps link: embed (!2d lng !3d lat), place (!3d lat !4d lng), @lat,lng, q=/ll=. */
    public static function coordsFromUrl(string $url): ?array
    {
        if ($url === '') {
            return null;
        }
        $url = urldecode($url);
        if (preg_match('/!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/', $url, $m)) {
            return [(float) $m[1], (float) $m[2]];
        }
        if (preg_match('/!2d(-?\d{1,3}\.\d+)!3d(-?\d{1,2}\.\d+)/', $url, $m)) {
            return [(float) $m[2], (float) $m[1]];
        }
        if (preg_match('/(?:@|[?&](?:q|ll|query)=)(-?\d{1,2}\.\d+),\s*(-?\d{1,3}\.\d+)/', $url, $m)) {
            return [(float) $m[1], (float) $m[2]];
        }

        return null;
    }

    /** ['az' => [...], 'ge' => [...]] for the current locale. */
    public static function points(): array
    {
        $locale = app()->getLocale();

        try {
            return Cache::remember(self::CACHE_KEY . '_' . $locale, now()->addMinutes(30), fn () => self::build());
        } catch (\Throwable $e) {
            Log::warning('SanatoriumMap: ' . $e->getMessage());

            return ['az' => [], 'ge' => []];
        }
    }

    public static function forget(): void
    {
        foreach (['ru', 'az', 'en'] as $locale) {
            Cache::forget(self::CACHE_KEY . '_' . $locale);
        }
    }

    private static function build(): array
    {
        $out = ['az' => [], 'ge' => []];

        $services = Service::query()
            ->where('status', 1)
            ->with(['translation', 'destination'])
            ->orderBy('id')
            ->get();

        foreach ($services as $s) {
            $dest = $s->destination;
            $country = CompanyFacts::countryName((string) ($dest?->country ?: $dest?->name));
            $key = self::COUNTRY_KEYS[$country] ?? null;
            if ($key === null) {
                continue;
            }
            $coords = self::coords($s->latitude, $s->longitude, $s->google_map_url);
            if ($coords === null) {
                continue;
            }
            // destinations.city holds demo values from the theme («Paris»), so use the name: «Нафталан - Азербайджан» → «Нафталан».
            $city = trim((string) (preg_split('/\s*[-|–—,]\s*/u', (string) $dest?->name)[0] ?? ''));
            $addr = trim(strip_tags((string) ($s->address ?: $s->location)));

            $out[$key][] = [
                'id'   => count($out[$key]) + 1,
                'name' => gs_display_title($s->translation?->title ?: $s->title),
                'addr' => $addr !== '' ? $addr : $city,
                'type' => $city,
                'lat'  => $coords[0],
                'lng'  => $coords[1],
                'url'  => route('front.tourbooking.services.show', ['slug' => $s->slug]),
            ];
        }

        return $out;
    }
}
