<?php

declare(strict_types=1);

namespace Modules\TourBooking\App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Collection;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceDateDiscount;
use Modules\TourBooking\App\Models\ServiceFreeNightOffer;
use Modules\TourBooking\App\Models\ServiceRoom;

/**
 * Task 10: the «от $X» price of a sanatorium, calculated from room prices (no manual field).
 *
 * From price = the price typed in admin «Pricing Details» (price per person, or discount / full price),
 * shown exactly as typed. Only when Pricing Details is empty: the cheapest active room price of the
 * current or an upcoming season, after the room discount.
 *
 * Promotions (08.12.2026, site owner): active and upcoming date discounts («Скидки по датам» — the promotions
 * applied to room prices) are counted, so «от» is the cheapest price with the promotion: room prices of the
 * promotion dates minus its percent; the admin price minus the biggest percent still to come.
 *
 * Price basis (admin, per sanatorium, services.price_basis):
 *  - person: «за ночь с человека» (room fallback: 1-adult price, never divided);
 *  - room:   «за номер (2 гостя) за ночь» (room fallback: price for 2 adults).
 * Results are cached per day; the cache is dropped whenever a room, price, season or sanatorium is saved.
 */
final class FromPrice
{
    public const BASIS_PERSON = 'person';

    public const BASIS_ROOM = 'room';

    public const DEFAULT_BASIS = self::BASIS_PERSON;

    public const PLACEHOLDER = '{min_price}';

    private const VERSION_KEY = 'gs_from_price_version';

    /** @var array<int, float|null>|null per-request copy of the cached map */
    private static ?array $map = null;

    private static ?bool $basisReady = null;

    /** @return array<string, string> basis => Russian label */
    public static function bases(): array
    {
        return [
            self::BASIS_PERSON => 'за ночь с человека',
            self::BASIS_ROOM   => 'за номер (2 гостя) за ночь',
        ];
    }

    public static function basisReady(): bool
    {
        if (self::$basisReady === null) {
            try {
                self::$basisReady = Schema::hasColumn('services', 'price_basis');
            } catch (\Throwable) {
                self::$basisReady = false;
            }
        }

        return self::$basisReady;
    }

    public static function basis(?Service $service): string
    {
        $basis = $service && self::basisReady() ? (string) ($service->getAttributes()['price_basis'] ?? '') : '';

        return array_key_exists($basis, self::bases()) ? $basis : self::DEFAULT_BASIS;
    }

    /** Label shown under every «от $X», in the page language. */
    public static function label(?Service $service): string
    {
        $basis = self::basis($service);
        if (app()->getLocale() === 'ru') {
            return self::bases()[$basis];
        }

        return $basis === self::BASIS_ROOM ? 'per room (2 guests) per night' : 'per person per night';
    }

    /** Short label for tight places (cards): «с человека / ночь», «за номер / ночь». */
    public static function shortLabel(?Service $service): string
    {
        $room = self::basis($service) === self::BASIS_ROOM;
        if (app()->getLocale() === 'ru') {
            return $room ? 'за номер (2 гостя) / ночь' : 'с человека / ночь';
        }

        return $room ? 'per room (2 guests) / night' : 'per person / night';
    }

    /** From price in USD (site base currency), null when the sanatorium has no price at all. */
    public static function for(?Service $service): ?float
    {
        if (! $service || ! $service->id) {
            return null;
        }
        $map = self::map();
        if (array_key_exists($service->id, $map)) {
            return $map[$service->id];
        }

        // Not in the cached map (e.g. inactive sanatorium): compute just this one.
        return self::compute([$service->id])[$service->id] ?? null;
    }

    /** Replace {min_price} in an admin text with the formatted from price. */
    public static function fill(?string $text, ?Service $service): string
    {
        $text = (string) $text;
        if ($text === '' || ! str_contains($text, self::PLACEHOLDER)) {
            return $text;
        }
        $price = self::for($service);
        $formatted = $price !== null ? currency($price) : '';

        return str_replace(self::PLACEHOLDER, $formatted, $text);
    }

    /** Drop the cache: next request recalculates every sanatorium. */
    public static function flush(): void
    {
        self::$map = null;
        try {
            Cache::forever(self::VERSION_KEY, (int) Cache::get(self::VERSION_KEY, 0) + 1);
        } catch (\Throwable) {
            // cache unavailable: values are recalculated per request anyway
        }
    }

    /** @return array<int, float|null> service id => from price */
    public static function map(): array
    {
        if (self::$map !== null) {
            return self::$map;
        }

        $compute = fn () => self::compute(Service::query()->where('status', true)->pluck('id')->all());
        try {
            $key = 'gs_from_price:v5:' . (int) Cache::get(self::VERSION_KEY, 0) . ':' . self::today()->toDateString();

            return self::$map = Cache::remember($key, now()->addHours(6), $compute);
        } catch (\Throwable) {
            return self::$map = $compute();
        }
    }

    /**
     * @param  array<int, int>  $serviceIds
     * @return array<int, float|null>
     */
    public static function compute(array $serviceIds): array
    {
        if ($serviceIds === []) {
            return [];
        }

        $services = Service::query()->whereIn('id', $serviceIds)->get()->keyBy('id');
        $rooms = ServiceRoom::query()
            ->whereIn('service_id', $serviceIds)
            ->where('status', true)
            ->with(RoomPricing::eagerLoads())
            ->get()
            ->groupBy('service_id');

        $pricing = new RoomPricing();
        $keysFor = [];
        $discounts = self::upcomingDiscounts($serviceIds);
        [$today, $horizon] = [self::today(), self::today()->addYear()];

        $out = [];
        foreach ($serviceIds as $id) {
            $service = $services->get($id);
            if (! $service) {
                continue;
            }
            // Sanatoriums with the new price lists: «от» = cheapest 1-guest room price (current and upcoming
            // seasons), so it always matches the price list; admin «Pricing Details» only as a fallback.
            if (self::usesPriceList($service)) {
                $keys = $keysFor[$id] ??= self::upcomingKeys($pricing, (int) $id);
                $min = null;
                foreach ($rooms->get($id, collect()) as $room) {
                    $price = self::roomFrom($pricing, $room, $keys, self::BASIS_PERSON);
                    if ($price !== null && ($min === null || $price < $min)) {
                        $min = $price;
                    }
                }
                $min = self::minOf($min, self::promoMin($pricing, $rooms->get($id, collect()), (int) $id, $today, $horizon, self::BASIS_PERSON, $discounts->get($id, collect())));
                $min ??= self::promoAdminPrice($service, $discounts->get($id, collect()));
                $out[$id] = $min !== null ? round($min, 2) : null;

                continue;
            }
            // The price typed in admin «Pricing Details» is shown as is (no division, no recalculation).
            $min = self::promoAdminPrice($service, $discounts->get($id, collect()));
            if ($min === null) {
                // Pricing Details empty: cheapest room price as typed (1 adult, or 2 adults for «за номер»).
                $basis = self::basis($service);
                $keys = $keysFor[$id] ??= self::upcomingKeys($pricing, (int) $id);
                foreach ($rooms->get($id, collect()) as $room) {
                    $price = self::roomFrom($pricing, $room, $keys, $basis);
                    if ($price !== null && ($min === null || $price < $min)) {
                        $min = $price;
                    }
                }
                $min = self::minOf($min, self::promoMin($pricing, $rooms->get($id, collect()), (int) $id, $today, $horizon, $basis, $discounts->get($id, collect())));
            }
            $out[$id] = $min !== null ? round($min, 2) : null;
        }

        return $out;
    }

    /**
     * Cheapest room price of one sanatorium from today on (current and upcoming seasons, after the room
     * discount), in the sanatorium's price basis: what «от» shows when Pricing Details is empty.
     */
    public static function roomMin(Service $service): ?float
    {
        $pricing = new RoomPricing();
        $keys = self::upcomingKeys($pricing, (int) $service->id);
        $basis = self::basis($service);
        $min = null;
        $rooms = ServiceRoom::query()
            ->where('service_id', $service->id)
            ->where('status', true)
            ->with(RoomPricing::eagerLoads())
            ->get();
        foreach ($rooms as $room) {
            $price = self::roomFrom($pricing, $room, $keys, $basis);
            if ($price !== null && ($min === null || $price < $min)) {
                $min = $price;
            }
        }
        $min = self::minOf($min, self::promoMin($pricing, $rooms, (int) $service->id, self::today(), self::today()->addYear(), $basis,
            self::upcomingDiscounts([(int) $service->id])->get((int) $service->id, collect())));

        return $min !== null ? round($min, 2) : null;
    }

    /**
     * Active and upcoming date discounts (promotions) of the given sanatoriums, grouped by service id.
     *
     * @param  array<int, int>  $serviceIds
     * @return Collection<int, Collection<int, ServiceDateDiscount>>
     */
    public static function upcomingDiscounts(array $serviceIds): Collection
    {
        if ($serviceIds === [] || ! RoomPricing::discountsReady()) {
            return collect();
        }
        try {
            return ServiceDateDiscount::query()
                ->whereIn('service_id', $serviceIds)
                ->where('status', true)
                ->where('percentage', '>', 0)
                ->whereDate('end_date', '>=', self::today()->toDateString())
                ->orderBy('start_date')
                ->get()
                ->groupBy('service_id');
        } catch (\Throwable) {
            return collect();
        }
    }

    /** Admin «Pricing Details» price minus the biggest active or upcoming promotion percent. */
    public static function promoAdminPrice(Service $service, Collection $discounts): ?float
    {
        $price = self::adminPrice($service);
        if ($price === null) {
            return null;
        }
        $pct = (float) $discounts->max(fn ($d) => (float) $d->percentage);
        $pct = max(0.0, min(100.0, $pct));

        return $pct > 0 ? $price * (1 - $pct / 100) : $price;
    }

    /**
     * Cheapest room price during the promotions (date discounts) that overlap [$from, $to]:
     * room prices of the promotion nights minus the promotion percent. Null when there is none.
     *
     * @param  iterable<int, ServiceRoom>  $rooms
     * @param  Collection<int, ServiceDateDiscount>  $discounts
     */
    private static function promoMin(RoomPricing $pricing, iterable $rooms, int $serviceId, Carbon $from, Carbon $to, string $basis, Collection $discounts): ?float
    {
        $min = null;
        foreach ($discounts as $discount) {
            $pct = max(0.0, min(100.0, (float) $discount->percentage));
            if ($pct <= 0 || ! $discount->start_date || ! $discount->end_date) {
                continue;
            }
            $start = Carbon::parse($discount->start_date->toDateString(), 'Asia/Baku')->startOfDay();
            $end = Carbon::parse($discount->end_date->toDateString(), 'Asia/Baku')->startOfDay();
            $start = $start->lt($from) ? $from->copy() : $start;
            $end = $end->gt($to) ? $to->copy() : $end;
            if ($start->gt($end)) {
                continue;
            }
            $keys = self::periodKeys($pricing, $serviceId, $start, $end);
            foreach ($rooms as $room) {
                $price = self::roomFrom($pricing, $room, $keys, $basis);
                if ($price !== null) {
                    $min = self::minOf($min, $price * (1 - $pct / 100));
                }
            }
        }

        return $min;
    }

    /**
     * Active «ночи в подарок» offers (6+1, 10+2 …) that have not ended yet, per sanatorium.
     *
     * @param  array<int, int>  $serviceIds
     * @return Collection<int, Collection<int, ServiceFreeNightOffer>>
     */
    public static function upcomingOffers(array $serviceIds): Collection
    {
        if ($serviceIds === [] || ! RoomPricing::offersReady()) {
            return collect();
        }
        try {
            return ServiceFreeNightOffer::query()
                ->whereIn('service_id', $serviceIds)
                ->where('status', true)
                ->where('free_nights', '>', 0)
                ->whereDate('end_date', '>=', self::today()->toDateString())
                ->get()
                ->filter(fn (ServiceFreeNightOffer $offer) => $offer->bookable())
                ->groupBy('service_id');
        } catch (\Throwable) {
            return collect();
        }
    }

    /**
     * Cheapest price per night of a $nights-night stay with a «ночи в подарок» offer, arriving between $from
     * and $to: the real booking price (RoomPricing::quote(), free nights spread over the stay). Only offers that
     * fit into $nights nights (7 nights: 6+1), the stay the month buttons open. Null when no offer applies.
     *
     * @param  iterable<int, ServiceRoom>  $rooms
     * @param  Collection<int, ServiceFreeNightOffer>  $offers
     */
    private static function offerMin(RoomPricing $pricing, iterable $rooms, Carbon $from, Carbon $to, string $basis, int $nights, Collection $offers): ?float
    {
        $min = null;
        foreach ($offers as $offer) {
            if ($offer->pay_nights + $offer->free_nights > $nights || ! $offer->start_date || ! $offer->end_date) {
                continue;
            }
            $in = Carbon::parse($offer->start_date->toDateString(), 'Asia/Baku')->startOfDay();
            $in = $in->lt($from) ? $from->copy() : $in;
            $out = $in->copy()->addDays($nights);
            if ($in->gt($to) || $out->copy()->subDay()->toDateString() > $offer->end_date->toDateString()) {
                continue;
            }
            foreach ($rooms as $room) {
                $q = $basis === self::BASIS_ROOM
                    ? ($pricing->quote($room, $in, $out, 2) ?? $pricing->quote($room, $in, $out, 1))
                    : $pricing->quote($room, $in, $out, 1);
                if ($q !== null && ! empty($q['free_nights_offer']) && $q['per_night'] > 0) {
                    $min = self::minOf($min, (float) $q['per_night']);
                }
            }
        }

        return $min;
    }

    private static function minOf(?float $a, ?float $b): ?float
    {
        if ($a === null) {
            return $b;
        }

        return $b === null ? $a : min($a, $b);
    }

    /** Slug parts of the sanatoriums whose prices were loaded from the 2026–2027 price lists. */
    private const PRICE_LIST_SLUGS = [
        'gashalti', 'chinar', 'garabagh', 'nafta-sanatoriy', 'karvan', 'lankaran-springs', 'park-naftalan',
        'borjomi-palace', 'sun-city', 'sairme-hotels', 'gold-naftalan',
    ];

    /** True for the sanatoriums with the new price lists: their «от» comes from the room prices. */
    public static function usesPriceList(Service $service): bool
    {
        $slug = mb_strtolower((string) $service->slug);
        if ($slug === '' || str_contains($slug, 'skidka')) {
            return false;
        }
        foreach (self::PRICE_LIST_SLUGS as $part) {
            if (str_contains($slug, $part)) {
                return true;
            }
        }

        return false;
    }

    /** Price from admin «Pricing Details»: per-person price, or discount price / full price. */
    public static function adminPrice(Service $service): ?float
    {
        $value = (float) ($service->is_per_person
            ? ($service->price_per_person ?: ($service->discount_price ?: $service->full_price))
            : ($service->discount_price ?: $service->full_price));

        return $value > 0 ? $value : null;
    }

    /** Cheapest price of one room over the given grid rows, after the room discount. */
    private static function roomFrom(RoomPricing $pricing, ServiceRoom $room, array $keys, string $basis): ?float
    {
        $grid = $pricing->grid($room);
        $ratio = RoomPricing::ratioFor($room);
        $min = null;
        foreach ($keys as $key) {
            $row = $grid[$key] ?? [];
            $candidates = [];
            if ($basis === self::BASIS_ROOM) {
                $price = $row[2] ?? $row[1] ?? null;
                if ($price !== null) {
                    $candidates[] = (float) $price;
                }
            } else {
                // Per person = 1-adult price as typed in admin (never divided).
                if (isset($row[1]) && (float) $row[1] > 0) {
                    $candidates[] = (float) $row[1];
                }
            }
            foreach ($candidates as $c) {
                $c *= $ratio;
                if ($c > 0 && ($min === null || $c < $min)) {
                    $min = $c;
                }
            }
        }

        return $min;
    }

    /**
     * Grid rows that apply from today on: active seasons that have not ended yet
     * (and start within a year), plus the base row when some night of the next 12 months has no season.
     *
     * @return array<int, int|string>
     */
    private static function upcomingKeys(RoomPricing $pricing, ?int $serviceId = null): array
    {
        $today = self::today();
        $horizon = $today->copy()->addYear();
        $keys = [];
        foreach ($pricing->activeSeasons($serviceId) as $season) {
            if (! $season->start_date || ! $season->end_date) {
                continue;
            }
            if ($season->end_date->toDateString() >= $today->toDateString()
                && $season->start_date->toDateString() <= $horizon->toDateString()) {
                $keys[] = $season->id;
            }
        }

        for ($d = $today->copy(); $d->lt($horizon); $d->addDay()) {
            if ($pricing->seasonForDate($d, $serviceId) === null) {
                $keys[] = RoomPricing::BASE;
                break;
            }
        }

        return $keys;
    }

    /**
     * Grid rows used by the nights between $from and $to (both inclusive) of one sanatorium:
     * its seasons that overlap the period, plus the base row when some night has no season.
     *
     * @return array<int, int|string>
     */
    private static function periodKeys(RoomPricing $pricing, ?int $serviceId, Carbon $from, Carbon $to): array
    {
        $keys = [];
        foreach ($pricing->activeSeasons($serviceId) as $season) {
            if ($season->start_date && $season->end_date
                && $season->start_date->toDateString() <= $to->toDateString()
                && $season->end_date->toDateString() >= $from->toDateString()) {
                $keys[] = $season->id;
            }
        }
        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            if ($pricing->seasonForDate($d, $serviceId) === null) {
                $keys[] = RoomPricing::BASE;
                break;
            }
        }

        return $keys;
    }

    /**
     * Cheapest price per person per night of the given sanatoriums for nights between $from and $to
     * (both inclusive). Used by the homepage «Когда лучше ехать» block. Null when there is no price.
     *
     * @param  array<int, int>  $serviceIds
     */
    public static function periodMinPerPerson(array $serviceIds, Carbon $from, Carbon $to): ?float
    {
        if ($serviceIds === []) {
            return null;
        }
        $pricing = new RoomPricing();
        $keysFor = [];

        $rooms = ServiceRoom::query()
            ->whereIn('service_id', $serviceIds)
            ->where('status', true)
            ->with(RoomPricing::eagerLoads())
            ->get();
        $discounts = self::upcomingDiscounts($serviceIds);
        $min = null;
        foreach ($rooms as $room) {
            $sid = (int) $room->service_id;
            $keys = $keysFor[$sid] ??= self::periodKeys($pricing, $sid, $from, $to);
            $price = self::roomFrom($pricing, $room, $keys, self::BASIS_PERSON);
            if ($price !== null && ($min === null || $price < $min)) {
                $min = $price;
            }
        }
        foreach ($rooms->groupBy('service_id') as $sid => $group) {
            $min = self::minOf($min, self::promoMin($pricing, $group, (int) $sid, $from, $to, self::BASIS_PERSON, $discounts->get($sid, collect())));
        }

        return $min !== null ? round($min, 2) : null;
    }

    /**
     * Homepage season block: cheapest price per person for each two-month window of the
     * sanatoriums of one destination, next occurrence of each window. Cached like map().
     *
     * @param  array<int, array{0:int,1:int}>  $windows  [startMonth, endMonth] pairs
     * @return array<int, float|null>
     */
    public static function seasonBlock(string $destinationSlugPrefix, array $windows): array
    {
        $compute = function () use ($destinationSlugPrefix, $windows) {
            $ids = Service::query()
                ->where('status', true)
                ->whereHas('destination', fn ($q) => $q->where('slug', 'like', $destinationSlugPrefix . '%'))
                ->pluck('id')
                ->all();
            $today = self::today();
            $out = [];
            foreach ($windows as $i => [$m1, $m2]) {
                $from = Carbon::create($today->year, $m1, 1, 0, 0, 0, 'Asia/Baku');
                $to = Carbon::create($today->year, $m2, 1, 0, 0, 0, 'Asia/Baku')->endOfMonth()->startOfDay();
                if ($to->lt($today)) {
                    $from->addYear();
                    $to = Carbon::create($today->year + 1, $m2, 1, 0, 0, 0, 'Asia/Baku')->endOfMonth()->startOfDay();
                }
                if ($from->lt($today)) {
                    $from = $today->copy();
                }
                $out[$i] = self::periodMinPerPerson($ids, $from, $to);
            }

            return $out;
        };

        try {
            $key = 'gs_season_block:v4:' . md5($destinationSlugPrefix . json_encode($windows)) . ':'
                . (int) Cache::get(self::VERSION_KEY, 0) . ':' . self::today()->toDateString();

            return Cache::remember($key, now()->addHours(6), $compute);
        } catch (\Throwable) {
            return $compute();
        }
    }

    /**
     * Task 34: minimum price per person per night for each of the next $months calendar months
     * (current month first), per sanatorium. Room prices only (seasons table), as in periodMinPerPerson().
     *
     * @param  array<int, int>  $serviceIds
     * @return array{months: array<int, array{y:int, m:int}>, prices: array<int, array<int, float|null>>}
     */
    public static function monthlyMins(array $serviceIds, int $months = 12, string $basis = self::BASIS_PERSON, int $nights = 7): array
    {
        $compute = function () use ($serviceIds, $months, $basis, $nights) {
            $today = self::today();
            $pricing = new RoomPricing();
            $rooms = $serviceIds === [] ? collect() : ServiceRoom::query()
                ->whereIn('service_id', $serviceIds)
                ->where('status', true)
                ->with(RoomPricing::eagerLoads())
                ->get()
                ->groupBy('service_id');
            $discounts = self::upcomingDiscounts($serviceIds);
            $offers = self::upcomingOffers($serviceIds);
            $list = [];
            $prices = [];
            for ($i = 0; $i < $months; $i++) {
                $first = $today->copy()->startOfMonth()->addMonthsNoOverflow($i);
                $from = $i === 0 ? $today->copy() : $first->copy();
                $to = $first->copy()->endOfMonth()->startOfDay();
                $list[$i] = ['y' => (int) $first->year, 'm' => (int) $first->month];
                foreach ($serviceIds as $id) {
                    $keys = self::periodKeys($pricing, (int) $id, $from, $to);
                    $min = null;
                    foreach ($rooms->get($id, collect()) as $room) {
                        $p = self::roomFrom($pricing, $room, $keys, $basis);
                        if ($p !== null && ($min === null || $p < $min)) {
                            $min = $p;
                        }
                    }
                    $min = self::minOf($min, self::promoMin($pricing, $rooms->get($id, collect()), (int) $id, $from, $to, $basis, $discounts->get($id, collect())));
                    $min = self::minOf($min, self::offerMin($pricing, $rooms->get($id, collect()), $from, $to, $basis, $nights, $offers->get($id, collect())));
                    $prices[$id][$i] = $min !== null ? round($min, 2) : null;
                }
            }

            return ['months' => $list, 'prices' => $prices];
        };

        try {
            $key = 'gs_monthly_mins:v4:' . md5(json_encode([$serviceIds, $months, $basis, $nights])) . ':'
                . (int) Cache::get(self::VERSION_KEY, 0) . ':' . self::today()->toDateString();

            return Cache::remember($key, now()->addHours(6), $compute);
        } catch (\Throwable) {
            return $compute();
        }
    }

    private static function today(): Carbon
    {
        return Carbon::now('Asia/Baku')->startOfDay();
    }
}
