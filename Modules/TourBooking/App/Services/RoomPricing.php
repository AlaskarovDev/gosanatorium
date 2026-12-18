<?php

declare(strict_types=1);

namespace Modules\TourBooking\App\Services;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Modules\TourBooking\App\Models\RoomOccupancyPrice;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\SeasonPrice;
use Modules\TourBooking\App\Models\ServiceDateDiscount;
use Modules\TourBooking\App\Models\ServiceFreeNightOffer;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Models\ServiceStayDiscount;

/**
 * Room price for a stay: per room, per season, per number of adults.
 *
 * Prices live in room_occupancy_prices (season_id null = base price for nights outside every season).
 * Each night takes the price of the season it belongs to, then the room discount
 * (discount_price vs price_per_night) is applied, then the sanatorium's date discount for that night
 * (service_date_discounts, admin "Скидки по датам"). A missing price means "price on request".
 *
 * Rooms without any occupancy rows (or before the migration ran) fall back to the old
 * single price: price_per_night for 2 adults (1 for single rooms) with the old season rules.
 */
final class RoomPricing
{
    public const BASE = 'base';

    /** Grid column for the price of one child per night (stored as adults = 0). */
    public const CHILD = RoomOccupancyPrice::CHILD;

    private static ?bool $tableReady = null;

    private static ?bool $discountsReady = null;

    private static ?bool $stayReady = null;

    private static ?bool $offersReady = null;

    private static ?bool $childAgesReady = null;

    /** @var array<int, array> child prices by age per room id: [key] => list of [ageFrom, ageTo, min, max|null, price|null] */
    private array $childBands = [];

    /** @var array<int, Collection<int, ServiceFreeNightOffer>> «ночи в подарок» offers per service id */
    private array $freeNightOffers = [];

    /** @var array<int, array> length-of-stay tiers per room id: [key][adults] => list of [min, max|null, price] */
    private array $tiers = [];

    /** @var array<int, Collection<int, ServiceStayDiscount>> stay discount rules per service id */
    private array $stayDiscounts = [];

    /**
     * Rooms whose last quote() had no length-of-stay tier for the number of nights (room id => nights).
     * The site then says «Для N ночей цену уточнит менеджер» instead of guessing a price.
     *
     * @var array<int, int>
     */
    public array $tierGaps = [];

    /** «Today» for early-booking rules (tests set it). */
    public ?CarbonInterface $today = null;

    /** @var array<int, Collection<int, ServiceDateDiscount>> active date discounts per service id */
    private array $dateDiscounts = [];

    /** @var Collection<int, Season> all seasons, keyed by id */
    private Collection $seasons;

    /** @var Collection<int, Season> active seasons ordered by start date (lookup order of Season::findForDate) */
    private Collection $activeSeasons;

    /** @var array<int, array> grid cache per room id */
    private array $grids = [];

    public function __construct(?Collection $seasons = null)
    {
        $this->seasons = ($seasons ?? Season::query()->orderBy('start_date')->get())->keyBy('id');
        $this->activeSeasons = $this->seasons->filter(fn (Season $s) => (bool) $s->status)->sortBy('start_date')->values();
    }

    /** @var array<int, Collection<int, Season>> active seasons per sanatorium (own seasons or the common ones) */
    private array $serviceSeasons = [];

    public static function tableReady(): bool
    {
        if (self::$tableReady === null) {
            try {
                self::$tableReady = Schema::hasTable('room_occupancy_prices');
            } catch (\Throwable) {
                self::$tableReady = false;
            }
        }

        return self::$tableReady;
    }

    public static function discountsReady(): bool
    {
        if (self::$discountsReady === null) {
            try {
                self::$discountsReady = Schema::hasTable('service_date_discounts');
            } catch (\Throwable) {
                self::$discountsReady = false;
            }
        }

        return self::$discountsReady;
    }

    public static function stayReady(): bool
    {
        if (self::$stayReady === null) {
            try {
                self::$stayReady = Schema::hasTable('room_stay_tiers') && Schema::hasTable('service_stay_discounts');
            } catch (\Throwable) {
                self::$stayReady = false;
            }
        }

        return self::$stayReady;
    }

    public static function childAgesReady(): bool
    {
        if (self::$childAgesReady === null) {
            try {
                self::$childAgesReady = Schema::hasTable('room_child_prices');
            } catch (\Throwable) {
                self::$childAgesReady = false;
            }
        }

        return self::$childAgesReady;
    }

    /** Child prices by age of a room: [ 'base' | seasonId => [[ageFrom, ageTo, minNights, maxNights|null, price|null], …] ]. */
    public function childBands(ServiceRoom $room): array
    {
        if (isset($this->childBands[$room->id])) {
            return $this->childBands[$room->id];
        }
        $out = [];
        if (self::childAgesReady()) {
            $rows = $room->relationLoaded('childPrices') ? $room->childPrices : $room->childPrices()->get();
            foreach ($rows as $r) {
                $out[$r->season_id ?? self::BASE][] = [(int) $r->age_from, (int) $r->age_to, (int) $r->min_nights,
                    $r->max_nights === null ? null : (int) $r->max_nights, $r->price === null ? null : round((float) $r->price, 2)];
            }
        }

        return $this->childBands[$room->id] = $out;
    }

    /**
     * Children by age for one night, when the room has child prices by age and every child's age is known:
     * [beds taken by guests in the room price, children price, all children priced] or null (use the flat child price).
     * Children with a free price (0) take no bed. The other children first fill the free beds of the room
     * (room capacity = base_price_for: the room price already covers them; the guest gets the cheapest split),
     * the rest pay their age price (extra bed). A missing/null age price = the manager tells the child price.
     *
     * @param  list<int>  $ages
     */
    public function childSplit(ServiceRoom $room, string|int $key, int $adults, array $ages, int $nights): ?array
    {
        if ($ages === []) {
            return null;
        }
        $bands = $this->childBands($room);
        $list = $bands[$key] ?? $bands[self::BASE] ?? null;
        if (! $list) {
            return null;
        }
        $bedded = [];
        foreach ($ages as $age) {
            $price = null;
            foreach ($list as [$from, $to, $min, $max, $p]) {
                if ($age >= $from && $age <= $to && $nights >= $min && ($max === null || $nights <= $max)) {
                    $price = $p;
                    break;
                }
            }
            if ($price !== null && $price <= 0) {
                continue; // free, no bed
            }
            $bedded[] = $price;
        }
        // Unknown prices first, then the most expensive: they take the room's own beds.
        usort($bedded, fn ($a, $b) => ($b ?? INF) <=> ($a ?? INF));
        $capacity = max(1, (int) ($room->base_price_for ?: ($room->max_guests ?: 2)));
        $inRoom = array_slice($bedded, 0, max(0, $capacity - $adults));
        $sum = 0.0;
        $priced = true;
        foreach (array_slice($bedded, count($inRoom)) as $p) {
            if ($p === null) {
                $priced = false;
            } else {
                $sum += $p;
            }
        }

        return [$adults + count($inRoom), round($sum, 2), $priced];
    }

    public static function offersReady(): bool
    {
        if (self::$offersReady === null) {
            try {
                self::$offersReady = Schema::hasTable('service_free_night_offers');
            } catch (\Throwable) {
                self::$offersReady = false;
            }
        }

        return self::$offersReady;
    }

    /** @param Collection<int, ServiceFreeNightOffer> $offers preloaded offers (tests) */
    public function setFreeNightOffers(int $serviceId, Collection $offers): void
    {
        $this->freeNightOffers[$serviceId] = $offers;
    }

    /** The matching «ночи в подарок» offer with the most free nights, or null. */
    public function freeNightOfferFor(int $serviceId, CarbonInterface $checkIn, int $nights): ?ServiceFreeNightOffer
    {
        if (! isset($this->freeNightOffers[$serviceId])) {
            $this->freeNightOffers[$serviceId] = self::offersReady()
                ? ServiceFreeNightOffer::query()->where('service_id', $serviceId)->where('status', true)->get()
                : collect();
        }
        $best = null;
        foreach ($this->freeNightOffers[$serviceId] as $offer) {
            if ($offer->matches($checkIn, $nights)
                && ($best === null || $offer->free_nights > $best->free_nights
                    || ($offer->free_nights === $best->free_nights && $offer->pay_nights < $best->pay_nights))) {
                $best = $offer;
            }
        }

        return $best;
    }

    /** Tests: switch the optional tables on/off without a database. */
    public static function setReady(?bool $grid = null, ?bool $dateDiscounts = null, ?bool $stay = null, ?bool $childAges = null): void
    {
        self::$childAgesReady = $childAges ?? ($stay === null ? null : false);
        self::$tableReady = $grid;
        self::$discountsReady = $dateDiscounts;
        self::$stayReady = $stay;
        self::$offersReady = $stay === null ? null : false;
    }

    /** Length-of-stay tiers of a room: [ 'base' | seasonId => [ adults => [[min, max|null, price], …] ] ]. */
    public function tiers(ServiceRoom $room): array
    {
        if (isset($this->tiers[$room->id])) {
            return $this->tiers[$room->id];
        }
        $out = [];
        if (self::stayReady()) {
            $rows = $room->relationLoaded('stayTiers') ? $room->stayTiers : $room->stayTiers()->get();
            foreach ($rows as $t) {
                if ((float) $t->price <= 0) {
                    continue;
                }
                $out[$t->season_id ?? self::BASE][(int) $t->adults][] = [(int) $t->min_nights, $t->max_nights === null ? null : (int) $t->max_nights, round((float) $t->price, 2)];
            }
        }

        return $this->tiers[$room->id] = $out;
    }

    /**
     * Price per night from the length-of-stay tiers, or:
     *  - null  when the room has no tiers for this season/adults (use the normal price grid);
     *  - false when it has tiers but none covers this number of nights (gap: manager quotes the price).
     */
    public static function tierPrice(array $tiers, string|int $key, int $adults, int $nights): float|false|null
    {
        $list = $tiers[$key][$adults] ?? null;
        if (! $list) {
            return null;
        }
        foreach ($list as [$min, $max, $price]) {
            if ($nights >= $min && ($max === null || $nights <= $max)) {
                return $price;
            }
        }

        return false;
    }

    /** @param Collection<int, ServiceStayDiscount>|null $rules preloaded rules (tests) */
    public function setStayDiscounts(int $serviceId, Collection $rules): void
    {
        $this->stayDiscounts[$serviceId] = $rules;
    }

    /**
     * Sum of the stay discount rules (percent) that match the stay. Rules add up, capped at 100%.
     *
     * @return array{percent: float, rules: array<int, array{label: string, percent: float}>}
     */
    public function stayDiscountFor(int $serviceId, int $nights, CarbonInterface $checkIn): array
    {
        if (! isset($this->stayDiscounts[$serviceId])) {
            $this->stayDiscounts[$serviceId] = self::stayReady()
                ? ServiceStayDiscount::query()->where('service_id', $serviceId)->where('status', true)->get()
                : collect();
        }
        $today = Carbon::parse(($this->today ?? Carbon::now('Asia/Baku'))->toDateString());
        $daysBefore = (int) $today->diffInDays(Carbon::parse($checkIn->toDateString()), false);
        $pct = 0.0;
        $applied = [];
        foreach ($this->stayDiscounts[$serviceId] as $rule) {
            if (! $rule->status || ! $rule->matches($nights, $daysBefore)) {
                continue;
            }
            $p = (float) $rule->percentage;
            $pct += $p;
            $applied[] = ['label' => $rule->label(), 'percent' => $p];
        }

        return ['percent' => min(100.0, $pct), 'rules' => $applied];
    }

    /** Date discount (percent) of the sanatorium for one night, 0 when none. */
    public function dateDiscountFor(int $serviceId, CarbonInterface $date): float
    {
        if (! self::discountsReady()) {
            return 0.0;
        }
        if (! isset($this->dateDiscounts[$serviceId])) {
            $this->dateDiscounts[$serviceId] = ServiceDateDiscount::query()
                ->where('service_id', $serviceId)
                ->where('status', true)
                ->orderBy('start_date')
                ->get();
        }
        $d = $date->toDateString();
        foreach ($this->dateDiscounts[$serviceId] as $discount) {
            if ($discount->start_date->toDateString() <= $d && $discount->end_date->toDateString() >= $d) {
                return max(0.0, min(100.0, (float) $discount->percentage));
            }
        }

        return 0.0;
    }

    /** Relations to eager load on ServiceRoom before calling grid()/quote() for many rooms. */
    public static function eagerLoads(): array
    {
        $loads = self::tableReady() ? ['occupancyPrices', 'seasonPrices'] : ['seasonPrices'];
        if (self::stayReady()) {
            $loads[] = 'stayTiers';
        }
        if (self::childAgesReady()) {
            $loads[] = 'childPrices';
        }

        return $loads;
    }

    public function seasons(): Collection
    {
        return $this->seasons;
    }

    /**
     * Active seasons that apply to a sanatorium: its own seasons (seasons.service_id) when it has any,
     * otherwise the common seasons (service_id null). Without a sanatorium: the common seasons.
     */
    public function activeSeasons(?int $serviceId = null): Collection
    {
        $key = (int) $serviceId;
        if (isset($this->serviceSeasons[$key])) {
            return $this->serviceSeasons[$key];
        }
        $own = $serviceId ? $this->activeSeasons->filter(fn (Season $s) => (int) $s->service_id === $serviceId)->values() : collect();

        return $this->serviceSeasons[$key] = $own->isNotEmpty()
            ? $own
            : $this->activeSeasons->filter(fn (Season $s) => empty($s->service_id))->values();
    }

    public function seasonForDate(CarbonInterface $date, ?int $serviceId = null): ?Season
    {
        $d = $date->toDateString();
        foreach ($this->activeSeasons($serviceId) as $season) {
            if ($season->start_date && $season->end_date
                && $season->start_date->toDateString() <= $d
                && $season->end_date->toDateString() >= $d) {
                return $season;
            }
        }

        return null;
    }

    /** True when the room has its own price grid (not the old single price). */
    public function hasOwnGrid(ServiceRoom $room): bool
    {
        return self::tableReady() && $room->occupancyPrices->isNotEmpty();
    }

    /**
     * Price grid of a room: [ 'base' | seasonId => [ adults => list price per night ] ].
     * Column 0 (self::CHILD) is the price of one child per night.
     */
    public function grid(ServiceRoom $room): array
    {
        if (isset($this->grids[$room->id])) {
            return $this->grids[$room->id];
        }

        $grid = [];
        if ($this->hasOwnGrid($room)) {
            foreach ($room->occupancyPrices as $row) {
                if ((float) $row->price <= 0) {
                    continue;
                }
                $grid[$row->season_id ?? self::BASE][(int) $row->adults] = round((float) $row->price, 2);
            }
        } else {
            $grid = self::legacyGrid($room, $this->seasons);
        }

        return $this->grids[$room->id] = $grid;
    }

    /**
     * Old pricing expressed as a grid: price_per_night for 2 adults (1 adult for single rooms),
     * season rows built with the old season rules. Also used by the migration that fills the table.
     */
    public static function legacyGrid(ServiceRoom $room, Collection $seasons): array
    {
        $list = (float) $room->price_per_night;
        $ratio = self::ratioFor($room);
        if ($list <= 0) {
            $list = (float) $room->discount_price;
            $ratio = 1.0;
        }

        $bases = [];
        if ($list > 0) {
            $bases[((int) $room->max_guests === 1) ? 1 : 2] = $list;
        }
        // Earlier single-occupancy price (if a price_single column exists) becomes the 1-adult price.
        $single = (float) ($room->getAttributes()['price_single'] ?? 0);
        if ($single > 0) {
            $bases[1] = $single;
        }

        $rules = $room->relationLoaded('seasonPrices') ? $room->seasonPrices : $room->seasonPrices()->get();
        $rules = $rules->keyBy('season_id');

        $grid = [];
        foreach ($bases as $adults => $base) {
            $grid[self::BASE][$adults] = round($base, 2);
            foreach ($seasons as $season) {
                /** @var SeasonPrice|null $rule */
                $rule = $rules->get($season->id);
                if ($rule && $rule->mode === SeasonPrice::MODE_FIXED && $rule->custom_price !== null) {
                    // Old fixed season price was the final price: keep it final after the discount.
                    $price = $ratio > 0 ? (float) $rule->custom_price / $ratio : (float) $rule->custom_price;
                } elseif ($rule && $rule->mode === SeasonPrice::MODE_PERCENTAGE) {
                    $price = $base * (1 + ((float) ($rule->custom_percentage ?? 0)) / 100);
                } else {
                    $price = $base * (1 + ((float) $season->percentage) / 100);
                }
                $grid[$season->id][$adults] = round($price, 2);
            }
        }

        return $grid;
    }

    /** Share of the list price the guest pays (1.0 = no discount). */
    public static function ratioFor(ServiceRoom $room): float
    {
        $list = (float) $room->price_per_night;
        $disc = (float) $room->discount_price;
        if ($list > 0 && $disc > 0 && $disc < $list) {
            return $disc / $list;
        }

        return 1.0;
    }

    public static function discountPercent(ServiceRoom $room): int
    {
        $ratio = self::ratioFor($room);

        return $ratio < 1 ? (int) round((1 - $ratio) * 100) : 0;
    }

    /**
     * Price of a stay, night by night. Returns null when a night has no price for these adults
     * ("price on request"). Children are added with the room's child price of that season
     * (base child price when the season has none); without any child price children are not charged
     * and child_priced is false (the site then says the manager will tell the child price).
     *
     * @return array{nights:int,total:float,list_total:float,per_night:float,has_discount:bool,discount_percent:int,adults:int,nights_detail:array}|null
     */
    public function quote(ServiceRoom $room, CarbonInterface $checkIn, CarbonInterface $checkOut, int $adults, int $children = 0, array $ages = []): ?array
    {
        $ages = self::normalizeAges($ages, $children);
        $quote = $this->regularQuote($room, $checkIn, $checkOut, $adults, $children, $ages);
        if ($quote === null) {
            return null;
        }
        $offer = $this->freeNightOfferFor((int) $room->service_id, Carbon::parse($checkIn->toDateString()), $quote['nights']);
        if ($offer === null) {
            return $quote;
        }
        $promo = $this->offerQuote($room, Carbon::parse($checkIn->toDateString()), $quote['nights'], $adults, $children, $offer, $ages);

        // The guest always gets the lower price: the offer only when it is cheaper than the normal stay.
        return $promo !== null && $promo['total'] < $quote['total'] - 0.005 ? $promo : $quote;
    }

    /** Ages of the children (whole years 0–17) when all of them are known, otherwise []. */
    public static function normalizeAges(array $ages, int $children): array
    {
        $out = [];
        foreach ($ages as $a) {
            if (is_numeric($a)) {
                $out[] = min(17, max(0, (int) $a));
            }
        }

        return $children > 0 && count($out) === $children ? $out : [];
    }

    /**
     * Stay with a «ночи в подарок» offer: every night at the offer's price season (own season when none),
     * then free_nights of them are free. Not combined with stay discounts; date discounts only when the offer
     * has with_date_discount (e.g. Naftalan Central: 6+1 plus 5% in December). Null when a price is missing.
     */
    private function offerQuote(ServiceRoom $room, CarbonInterface $checkIn, int $nights, int $adults, int $children, ServiceFreeNightOffer $offer, array $ages = []): ?array
    {
        $grid = $this->grid($room);
        $tiers = $this->tiers($room);
        // Length-of-stay tiers (e.g. Maricel 3–5 / 7–10 / 11+ nights): the tier of the paid nights (7+1 → 7 nights).
        $paidNights = max(1, $nights - $offer->free_nights);
        $ratio = self::ratioFor($room);
        $priceKey = $offer->price_season_id && isset($grid[$offer->price_season_id]) ? $offer->price_season_id : null;
        $priceSeason = $priceKey ? $this->seasons->get($priceKey) : null;
        $children = max(0, $children);
        $childPriced = $children > 0;
        $subtotal = 0.0;
        $listTotal = 0.0;
        $hasDateDiscount = false;
        $detail = [];
        for ($i = 0; $i < $nights; $i++) {
            $night = $checkIn->copy()->addDays($i);
            $season = $priceKey ? $priceSeason : $this->seasonForDate($night, (int) $room->service_id);
            $key = $priceKey ?? ($season ? $season->id : self::BASE);
            $split = $children > 0 ? $this->childSplit($room, $key, $adults, $ages, $nights) : null;
            $tier = self::tierPrice($tiers, $key, $split[0] ?? $adults, $paidNights);
            if ($tier === false) {
                return null;
            }
            $list = $tier ?? ($grid[$key][$split[0] ?? $adults] ?? null);
            if ($list === null) {
                return null;
            }
            $childList = 0.0;
            if ($split !== null) {
                $childList = $split[1];
                if (! $split[2]) {
                    $childPriced = false;
                }
            } elseif ($children > 0) {
                $childTier = self::tierPrice($tiers, $key, self::CHILD, $paidNights);
                $one = is_float($childTier) ? $childTier : ($grid[$key][self::CHILD] ?? $grid[self::BASE][self::CHILD] ?? null);
                if ($one === null) {
                    $childPriced = false;
                } else {
                    $childList = $one * $children;
                }
            }
            $datePct = $offer->with_date_discount ? $this->dateDiscountFor((int) $room->service_id, $night) : 0.0;
            if ($datePct > 0) {
                $hasDateDiscount = true;
            }
            $pay = round(($list + $childList) * $ratio * (1 - $datePct / 100), 2);
            $subtotal += $pay;
            $listTotal += $list + $childList;
            $detail[] = [
                'date'   => $night->toDateString(),
                'season' => $season?->name,
                'list'   => $list + $childList,
                'children_list' => $childList,
                'date_discount' => $datePct,
                'price'  => $pay,
            ];
        }
        $subtotal = round($subtotal, 2);
        $listTotal = $hasDateDiscount ? round($listTotal, 2) : $subtotal;

        $lines = [];
        foreach ($detail as $d) {
            $last = count($lines) - 1;
            if ($last >= 0 && abs($lines[$last]['price'] - $d['price']) < 0.005) {
                $lines[$last]['nights']++;
                $lines[$last]['amount'] = round($lines[$last]['amount'] + $d['price'], 2);
            } else {
                $lines[] = ['nights' => 1, 'price' => $d['price'], 'amount' => $d['price'], 'season' => $d['season']];
            }
        }

        // Free nights: their share of the stay (= free × price per night when all nights cost the same)
        $free = round($subtotal * $offer->free_nights / $nights, 2);
        $total = round($subtotal - $free, 2);
        $percent = round($offer->free_nights / $nights * 100, 2);
        $label = $offer->label();

        return [
            'nights'           => $nights,
            'subtotal'         => $subtotal,
            'lines'            => $lines,
            'tier_price'       => false,
            'stay_discount_percent' => $percent,
            'stay_discount_amount'  => $free,
            'stay_discount_rules'   => [['label' => $label, 'percent' => $percent]],
            'free_nights_offer'     => ['label' => $label, 'pay' => $offer->pay_nights, 'free' => $offer->free_nights],
            'adults'           => $adults,
            'children'         => $children,
            'child_priced'     => $childPriced,
            'total'            => $total,
            'list_total'       => $listTotal,
            'per_night'        => round($total / $nights, 2),
            'has_discount'     => $free > 0,
            'discount_percent' => $hasDateDiscount && $listTotal > 0 ? (int) round((1 - $total / $listTotal) * 100) : (int) round($percent),
            'date_discount'    => $hasDateDiscount,
            'stay_discount'    => $free > 0,
            'nights_detail'    => $detail,
        ];
    }

    /** Normal price of a stay (seasons, tiers, date and stay discounts), see quote(). */
    private function regularQuote(ServiceRoom $room, CarbonInterface $checkIn, CarbonInterface $checkOut, int $adults, int $children = 0, array $ages = []): ?array
    {
        $checkIn = Carbon::parse($checkIn->toDateString());
        $checkOut = Carbon::parse($checkOut->toDateString());
        $nights = (int) $checkIn->diffInDays($checkOut, false);
        if ($nights < 1) {
            return null;
        }

        $grid = $this->grid($room);
        $tiers = $this->tiers($room);
        $ratio = self::ratioFor($room);
        unset($this->tierGaps[$room->id]);
        $usedTier = false;

        $children = max(0, $children);
        $childPriced = $children > 0;
        $hasDateDiscount = false;
        $total = 0.0;
        $listTotal = 0.0;
        $detail = [];
        for ($i = 0; $i < $nights; $i++) {
            $night = $checkIn->copy()->addDays($i);
            $season = $this->seasonForDate($night, (int) $room->service_id);
            $key = $season ? $season->id : self::BASE;
            // Bug 4: the tier is chosen by the number of nights of the whole booking; each night by its own season.
            // Children by age: those in the room's own beds count as guests of the room price.
            $split = $children > 0 ? $this->childSplit($room, $key, $adults, $ages, $nights) : null;
            $guests = $split[0] ?? $adults;
            $tier = self::tierPrice($tiers, $key, $guests, $nights);
            if ($tier === false) {
                $this->tierGaps[$room->id] = $nights;

                return null;
            }
            if ($tier !== null) {
                $usedTier = true;
            }
            $list = $tier ?? ($grid[$key][$guests] ?? null);
            if ($list === null) {
                return null;
            }
            $childList = 0.0;
            if ($split !== null) {
                $childList = $split[1];
                if (! $split[2]) {
                    $childPriced = false;
                }
            } elseif ($children > 0) {
                $childTier = self::tierPrice($tiers, $key, self::CHILD, $nights);
                $one = is_float($childTier) ? $childTier : ($grid[$key][self::CHILD] ?? $grid[self::BASE][self::CHILD] ?? null);
                if ($one === null) {
                    $childPriced = false;
                } else {
                    $childList = $one * $children;
                }
            }
            $list += $childList;
            $datePct = $this->dateDiscountFor((int) $room->service_id, $night);
            if ($datePct > 0) {
                $hasDateDiscount = true;
            }
            $pay = round($list * $ratio * (1 - $datePct / 100), 2);
            $listTotal += $list;
            $total += $pay;
            $detail[] = [
                'date'   => $night->toDateString(),
                'season' => $season?->name,
                'list'   => $list,
                'children_list' => $childList,
                'date_discount' => $datePct,
                'price'  => $pay,
            ];
        }

        $total = round($total, 2);
        $listTotal = round($listTotal, 2);

        // Breakdown «10 ночей × 250 = 2 500» (consecutive nights with the same price are grouped)
        $lines = [];
        foreach ($detail as $d) {
            $last = count($lines) - 1;
            if ($last >= 0 && abs($lines[$last]['price'] - $d['price']) < 0.005) {
                $lines[$last]['nights']++;
                $lines[$last]['amount'] = round($lines[$last]['amount'] + $d['price'], 2);
            } else {
                $lines[] = ['nights' => 1, 'price' => $d['price'], 'amount' => $d['price'], 'season' => $d['season']];
            }
        }

        // Bug 4: stay discount rules (length of stay, early booking) on the exact total, rounded only at the end
        $subtotal = $total;
        $stay = $this->stayDiscountFor((int) $room->service_id, $nights, $checkIn);
        $stayAmount = 0.0;
        if ($stay['percent'] > 0) {
            $total = round($subtotal * (1 - $stay['percent'] / 100), 2);
            $stayAmount = round($subtotal - $total, 2);
        }

        return [
            'nights'           => $nights,
            'subtotal'         => $subtotal,
            'lines'            => $lines,
            'tier_price'       => $usedTier,
            'stay_discount_percent' => $stay['percent'],
            'stay_discount_amount'  => $stayAmount,
            'stay_discount_rules'   => $stay['rules'],
            'adults'           => $adults,
            'children'         => $children,
            'child_priced'     => $childPriced,
            'total'            => $total,
            'list_total'       => $listTotal,
            'per_night'        => round($total / $nights, 2),
            'has_discount'     => ($ratio < 1 || $hasDateDiscount || $stayAmount > 0) && $listTotal > $total,
            // With a date or stay discount the badge shows the real saving of the whole stay.
            'discount_percent' => ($hasDateDiscount || $stayAmount > 0) && $listTotal > 0
                ? (int) round((1 - $total / $listTotal) * 100)
                : self::discountPercent($room),
            'date_discount'    => $hasDateDiscount,
            'stay_discount'    => $stayAmount > 0,
            'nights_detail'    => $detail,
        ];
    }

    /**
     * Bug 4 hint: when 1 or 2 more nights cost less than the current stay (a cheaper tier),
     * returns ['nights' => N, 'total' => …] of the cheapest such stay, otherwise null.
     */
    public function cheaperLonger(ServiceRoom $room, CarbonInterface $checkIn, int $nights, int $adults, int $children, float $currentTotal, int $maxExtra = 2, array $ages = []): ?array
    {
        $best = null;
        $gaps = $this->tierGaps;
        for ($n = $nights + 1; $n <= $nights + $maxExtra; $n++) {
            $q = $this->quote($room, $checkIn, Carbon::parse($checkIn->toDateString())->addDays($n), $adults, $children, $ages);
            if ($q && $q['total'] < $currentTotal - 0.005 && ($best === null || $q['total'] < $best['total'])) {
                $best = ['nights' => $n, 'total' => $q['total']];
            }
        }
        $this->tierGaps = $gaps;

        return $best;
    }

    /**
     * Save the admin price grid: payload [ 'base' | seasonId => [ adults => price|'' ] ].
     * Empty cell = no price. Seasons that are not in the payload are left untouched.
     */
    public static function syncGrid(ServiceRoom $room, mixed $payload): void
    {
        if (! self::tableReady() || ! is_array($payload)) {
            return;
        }

        foreach ($payload as $key => $row) {
            if (! is_array($row)) {
                continue;
            }
            $seasonId = $key === self::BASE ? null : (int) $key;
            if ($seasonId !== null && $seasonId <= 0) {
                continue;
            }
            for ($adults = self::CHILD; $adults <= RoomOccupancyPrice::MAX_ADULTS; $adults++) {
                if (! array_key_exists($adults, $row)) {
                    continue;
                }
                $raw = is_string($row[$adults]) ? str_replace([' ', ','], ['', '.'], trim($row[$adults])) : $row[$adults];
                $query = RoomOccupancyPrice::query()
                    ->where('room_id', $room->id)
                    ->where('adults', $adults)
                    ->when($seasonId === null, fn ($q) => $q->whereNull('season_id'), fn ($q) => $q->where('season_id', $seasonId));

                if ($raw === null || $raw === '' || ! is_numeric($raw) || (float) $raw <= 0) {
                    $query->delete();
                    continue;
                }

                $price = round((float) $raw, 2);
                $existing = $query->first();
                if ($existing) {
                    $existing->update(['price' => $price]);
                } else {
                    RoomOccupancyPrice::create([
                        'room_id'   => $room->id,
                        'season_id' => $seasonId,
                        'adults'    => $adults,
                        'price'     => $price,
                    ]);
                }
            }
        }

        $room->unsetRelation('occupancyPrices');
        FromPrice::flush();
    }
}
