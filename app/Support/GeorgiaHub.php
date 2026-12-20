<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Collection;
use Modules\TourBooking\App\Models\Destination;
use Modules\TourBooking\App\Models\Review;
use Modules\TourBooking\App\Services\DestinationListing;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Georgia page /hotels/gruziya («Санатории Грузии»): region tiles, comparison table of every Georgian sanatorium,
 * promotions, «Поездка в Грузию», transfers, text + FAQ, lead form, reviews.
 *
 * Texts are edited in the admin panel («🇬🇪 Страница Грузии») and saved to storage/app/georgia-hub.json
 * (storage/ is never touched by the FTP deploy). Everything else is built from the catalog automatically.
 */
final class GeorgiaHub
{
    /** Order of the resort tiles. */
    public const RESORT_ORDER = ['borjomi', 'tskaltubo', 'sairme'];

    /** Nearest airport of each resort (road distance / time as in App\Support\GeorgiaTransfers). */
    public const NEAREST_AIRPORT = [
        'tskaltubo' => ['airport' => 'Кутаиси (KUT)', 'km' => 20, 'time' => '≈ 25 мин'],
        'sairme' => ['airport' => 'Кутаиси (KUT)', 'km' => 65, 'time' => '≈ 1 ч'],
        'borjomi' => ['airport' => 'Тбилиси (TBS)', 'km' => 177, 'time' => '≈ 2,5 ч'],
    ];

    /** @return array<string, mixed> */
    public static function defaults(): array
    {
        return [
            'h1' => 'Санатории Грузии: Боржоми, Цхалтубо, Саирме',
            'subtitle' => 'Бесплатный подбор и бронирование без предоплаты — оплата при заселении',
            'intro' => '',
            'travel' => '',
            'text_title' => 'О лечении в Грузии',
            'text' => '',
            'profiles' => ['borjomi' => '', 'tskaltubo' => '', 'sairme' => ''],
            'faq' => [],
            'lead_title' => 'Подберём санаторий в Грузии бесплатно',
            'lead_sub' => 'Оставьте контакты — менеджер подберёт варианты под ваш диагноз, даты и бюджет. Без предоплаты.',
        ];
    }

    public static function storePath(): string
    {
        return storage_path('app/georgia-hub.json');
    }

    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /** @return array<string, mixed> */
    public static function get(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $data = null;
        if (is_file(self::storePath())) {
            $json = json_decode((string) file_get_contents(self::storePath()), true);
            $data = is_array($json) ? $json : null;
        }

        return self::$cache = self::normalize($data ?? self::defaults());
    }

    /** @param array<string, mixed> $data */
    public static function save(array $data): void
    {
        $path = self::storePath();
        if (is_file($path)) {
            @copy($path, $path . '.bak');
        }
        $tmp = $path . '.tmp';
        file_put_contents($tmp, json_encode(self::normalize($data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
        rename($tmp, $path);
        self::$cache = null;
    }

    /**
     * @param array<string, mixed> $d
     * @return array<string, mixed>
     */
    public static function normalize(array $d): array
    {
        $def = self::defaults();
        $str = fn ($v) => trim((string) (is_scalar($v) ? $v : ''));

        $faq = [];
        foreach ((array) ($d['faq'] ?? []) as $f) {
            if (is_array($f) && $str($f['q'] ?? '') !== '' && $str($f['a'] ?? '') !== '') {
                $faq[] = ['q' => $str($f['q']), 'a' => $str($f['a'])];
            }
        }
        $profiles = [];
        foreach (self::RESORT_ORDER as $key) {
            $profiles[$key] = $str(((array) ($d['profiles'] ?? []))[$key] ?? '');
        }

        return [
            'h1' => $str($d['h1'] ?? '') ?: $def['h1'],
            'subtitle' => $str($d['subtitle'] ?? '') ?: $def['subtitle'],
            'intro' => $str($d['intro'] ?? ''),
            'travel' => $str($d['travel'] ?? ''),
            'text_title' => $str($d['text_title'] ?? '') ?: $def['text_title'],
            'text' => $str($d['text'] ?? ''),
            'profiles' => $profiles,
            'faq' => array_slice($faq, 0, 20),
            'lead_title' => $str($d['lead_title'] ?? '') ?: $def['lead_title'],
            'lead_sub' => $str($d['lead_sub'] ?? ''),
        ];
    }

    /** Active Georgian resorts (destinations), Боржоми → Цхалтубо → Саирме, then others A→Z. */
    public static function destinations(): Collection
    {
        return Destination::where('status', true)->get()
            ->filter(fn ($d) => GeorgiaInfo::isGeorgianText(trim(($d->country ?? '') . ' ' . ($d->name ?? ''))))
            ->sortBy(function ($d) {
                $i = array_search(GeorgiaTransfers::resortOf(trim($d->name . ' ' . $d->slug)), self::RESORT_ORDER, true);

                return [$i === false ? 99 : $i, mb_strtolower((string) $d->name)];
            })
            ->values();
    }

    /**
     * Region tiles + every Georgian sanatorium (with «от» price, rating, resort, airport).
     *
     * @return array{regions: list<array<string, mixed>>, services: Collection}
     */
    public static function catalog(): array
    {
        $regions = [];
        $services = collect();
        $profiles = self::get()['profiles'];

        foreach (self::destinations() as $destination) {
            $listing = new DestinationListing($destination);
            $all = $listing->all();
            $key = GeorgiaTransfers::resortOf(trim($destination->name . ' ' . $destination->slug));
            $airport = self::NEAREST_AIRPORT[$key] ?? null;

            foreach ($all as $s) {
                $s->setAttribute('gs_resort', $listing->city());
                $s->setAttribute('gs_resort_url', localize_front_url('/hotels/' . $destination->slug));
                $s->setAttribute('gs_airport', $airport);
                $services->push($s);
            }
            // A new resort without sanatoriums yet keeps its tile (free selection on the resort page).
            $prices = $all->pluck('gs_from_price')->filter(fn ($p) => $p !== null && $p > 0);
            $cheapest = $prices->isNotEmpty() ? $all->firstWhere('gs_from_price', $prices->min()) : null;
            $regions[] = [
                'key' => $key,
                'name' => $listing->city(),
                'url' => localize_front_url('/hotels/' . $destination->slug),
                'image' => $destination->hero_image ?: $destination->image,
                'count' => $all->count(),
                'price' => $prices->isNotEmpty() ? (float) $prices->min() : null,
                'basis' => $cheapest ? FromPrice::shortLabel($cheapest) : null,
                'profile' => ($key && ($profiles[$key] ?? '') !== '') ? $profiles[$key] : self::topDiseases($all),
                'airport' => $airport,
            ];
        }

        return ['regions' => $regions, 'services' => $services];
    }

    /** «Профиль: …» from the most frequent treatment directions of the resort's sanatoriums. */
    public static function topDiseases(Collection $services, int $limit = 3): string
    {
        $names = $services->flatMap(fn ($s) => $s->diseases->map(fn ($d) => trim((string) $d->name)))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->keys()
            ->take($limit);

        return $names->isEmpty() ? '' : 'Лечение: ' . $names->implode(', ');
    }

    /** Treatment profile of one sanatorium (first directions). */
    public static function serviceProfile($service, int $limit = 3): string
    {
        $names = collect($service->diseases ?? [])->map(fn ($d) => trim((string) $d->name))->filter()->unique()->values();
        $text = $names->take($limit)->implode(', ');

        return $names->count() > $limit ? $text . ' и др.' : $text;
    }

    /**
     * Published reviews of the Georgian sanatoriums: the newest of each sanatorium in turn
     * (featured first), so one sanatorium with many reviews does not fill the whole block.
     */
    public static function reviews(Collection $services, int $limit = 6): Collection
    {
        $ids = $services->pluck('id')->all();
        if ($ids === []) {
            return collect();
        }

        $groups = Review::where('status', true)
            ->whereIn('service_id', $ids)
            ->whereNotNull('review')
            ->where('review', '!=', '')
            ->with(['service.translation', 'user'])
            ->orderByDesc('is_featured')
            ->latest()
            ->take(200)
            ->get()
            ->groupBy('service_id')
            ->map(fn ($g) => $g->values())
            ->values();

        $out = collect();
        for ($round = 0; $out->count() < $limit; $round++) {
            $added = false;
            foreach ($groups as $g) {
                if (isset($g[$round]) && $out->count() < $limit) {
                    $out->push($g[$round]);
                    $added = true;
                }
            }
            if (! $added) {
                break;
            }
        }

        return $out;
    }
}
