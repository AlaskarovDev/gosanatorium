<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Models\RoomChildPrice;
use Modules\TourBooking\App\Models\RoomOccupancyPrice;
use Modules\TourBooking\App\Models\RoomStayTier;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;

/**
 * Legends Tskaltubo SPA & Resort, price list 2026, «Full Healthcare package»: adds the 3–6 nights prices
 * next to the 7+ nights prices (migration 2026_12_05_160000), children by age and the extra bed. USD per ROOM per night.
 *  - Stay tiers: 3–6 nights and 7+ nights (the price list has no 1–2 nights package: price on request).
 *  - Children (age from the search form): under 6 free without a bed; 6–11 and 12–15 on an extra bed by the
 *    price-list column of the season; 16–17 = adult extra bed. Children first fill the free beds of the room
 *    (the room price covers them), see RoomPricing::childSplit(). «—» in the price list = price on request.
 *  - Extra bed for an adult = 50 % of the room price: 2-person rooms take a 3rd guest (max_guests 2 → 3).
 *  - Room capacity (base_price_for) = persons of the room type.
 * Old values → storage/app/backups/legends-tskaltubo-fh-3-6-children.json.
 */
return new class extends Migration
{
    private const BACKUP = 'backups/legends-tskaltubo-fh-3-6-children.json';

    public const SINGLE_USE = 0.85;

    public const EXTRA_BED = 0.5;

    /** Room type => [capacity, 3–6 nights [low, mid, high], 7+ nights [low, mid, high]] USD per room per night. */
    public const PRICES = [
        'single'         => [1, [93, 104, 109],  [82, 92, 97]],
        'standard'       => [2, [135, 151, 159], [119, 133, 140]],
        'triple'         => [3, [187, 209, 220], [167, 186, 196]],
        'quadruple'      => [4, [241, 269, 283], [210, 235, 247]],
        'balcony'        => [2, [145, 162, 171], [129, 144, 152]],
        'deluxe'         => [2, [163, 182, 192], [145, 162, 170]],
        'deluxe_balcony' => [2, [171, 191, 201], [151, 169, 178]],
        'suite'          => [2, [190, 213, 224], [169, 189, 199]],
    ];

    /**
     * Children on an extra bed per price-list column:
     * 0 = 07.01–31.05, 1 = 01.06–30.06, 2 = 01.07–31.08, 3 = 01.09–30.09, 4 = 01.10–25.12, 5 = 25.12–07.01.
     * null = «—» (price on request).
     */
    public const CHILDREN = [
        '3-6' => ['6-11' => [14, 15, 16, 15, 14, 16], '12-15' => [20, 23, 24, 23, 20, 24]],
        '7+'  => ['6-11' => [null, 12, 13, 12, 11, 13], '12-15' => [15, 17, 18, 17, 15, 18]],
    ];

    /** Stay tiers: key => [min nights, max nights|null, index in PRICES]. */
    public const TIERS = ['3-6' => [3, 6, 1], '7+' => [7, null, 2]];

    /** Season dates of migration 2026_12_05_160000 => [level (0 low, 1 mid, 2 high), price-list column]. */
    public const SEASONS = [
        '2026-10-01' => [0, 4], '2026-12-25' => [2, 5], '2027-01-07' => [0, 0], '2027-06-01' => [1, 1],
        '2027-07-01' => [2, 2], '2027-09-01' => [1, 3], '2027-10-01' => [0, 4], '2027-12-25' => [2, 5],
    ];

    /** Nights outside the seasons: low season, column 01.10–25.12. */
    public const BASE = [0, 4];

    private const ROOM_IDS = [
        220 => 'single', 221 => 'standard', 222 => 'balcony', 223 => 'suite',
        224 => 'deluxe', 225 => 'triple', 226 => 'quadruple', 272 => 'deluxe_balcony',
    ];

    private const NOTE_MARKER = 'gs-legends-fh7-note';

    public function up(): void
    {
        if (! Schema::hasTable('room_child_prices') || ! RoomPricing::tableReady() || ! RoomPricing::stayReady()) {
            return;
        }
        $service = Service::query()->where('slug', 'legends-tskaltubo-spa-resort')->first()
            ?: Service::query()->where('slug', 'like', '%legends-tskaltubo%')->where('slug', 'not like', '%skidka%')->orderBy('id')->first();
        if (! $service) {
            return;
        }
        $seasons = [];
        foreach (Season::query()->where('service_id', $service->id)->where('status', true)->get() as $s) {
            $from = $s->start_date?->toDateString();
            if (isset(self::SEASONS[$from])) {
                $seasons[$s->id] = self::SEASONS[$from];
            }
        }
        if ($seasons === []) {
            return; // the 7+ nights migration has not run
        }

        $backup = ['service_id' => $service->id, 'season_ids' => array_keys($seasons), 'rooms' => [], 'grids' => [], 'tiers' => [], 'children' => [], 'descriptions' => []];

        DB::transaction(function () use ($service, $seasons, &$backup) {
            $keys = [RoomPricing::BASE => self::BASE] + $seasons;
            foreach (ServiceRoom::query()->where('service_id', $service->id)->get() as $room) {
                $type = self::typeOf((int) $room->id, (string) ($room->getAttributes()['name'] ?? ''));
                if ($type === null) {
                    continue;
                }
                $capacity = self::PRICES[$type][0];
                $maxGuests = self::maxGuests($capacity);
                $backup['rooms'][] = ['id' => $room->id, 'max_guests' => $room->getRawOriginal('max_guests'), 'base_price_for' => $room->getRawOriginal('base_price_for')];
                DB::table('service_rooms')->where('id', $room->id)->update(['max_guests' => $maxGuests, 'base_price_for' => $capacity]);
                $room->max_guests = $maxGuests;

                $seasonIds = array_keys($seasons);
                $own = fn ($q) => $q->where('room_id', $room->id)->where(fn ($w) => $w->whereNull('season_id')->orWhereIn('season_id', $seasonIds));
                $backup['grids'][$room->id] = RoomOccupancyPrice::query()->where($own)->get(['season_id', 'adults', 'price'])->toArray();
                $backup['tiers'][$room->id] = RoomStayTier::query()->where($own)->get(['season_id', 'adults', 'min_nights', 'max_nights', 'price'])->toArray();
                $backup['children'][$room->id] = RoomChildPrice::query()->where($own)->get(['season_id', 'age_from', 'age_to', 'min_nights', 'max_nights', 'price'])->toArray();
                RoomStayTier::query()->where($own)->delete();
                RoomChildPrice::query()->where($own)->delete();

                $grid = [];
                foreach ($keys as $key => [$level, $column]) {
                    $seasonId = $key === RoomPricing::BASE ? null : $key;
                    foreach (self::TIERS as $tier => [$min, $max, $index]) {
                        $roomPrice = self::PRICES[$type][$index][$level];
                        $row = self::row($capacity, $maxGuests, $roomPrice);
                        if ($tier === '7+') {
                            $grid[$key] = $row; // the price grid (and «from» prices) shows the 7+ nights prices
                        }
                        foreach ($row as $adults => $price) {
                            if ($price !== '') {
                                RoomStayTier::create(['room_id' => $room->id, 'season_id' => $seasonId, 'adults' => $adults,
                                    'min_nights' => $min, 'max_nights' => $max, 'price' => $price]);
                            }
                        }
                        foreach (self::childBands($tier, $column, $roomPrice) as [$from, $to, $price]) {
                            RoomChildPrice::create(['room_id' => $room->id, 'season_id' => $seasonId, 'age_from' => $from, 'age_to' => $to,
                                'min_nights' => $min, 'max_nights' => $max, 'price' => $price]);
                        }
                    }
                }
                RoomPricing::syncGrid($room, $grid);
            }

            if (Schema::hasTable('service_translations')) {
                foreach (DB::table('service_translations')->where('service_id', $service->id)->get(['id', 'description']) as $tr) {
                    $html = (string) $tr->description;
                    $new = self::replaceNote($html);
                    if ($new !== $html) {
                        $backup['descriptions'][$tr->id] = $html;
                        DB::table('service_translations')->where('id', $tr->id)->update(['description' => $new]);
                    }
                }
            }
        });

        Storage::disk('local')->put(self::BACKUP, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        FromPrice::flush();
    }

    public function down(): void
    {
        if (! Storage::disk('local')->exists(self::BACKUP)) {
            return;
        }
        $b = json_decode((string) Storage::disk('local')->get(self::BACKUP), true) ?: [];
        DB::transaction(function () use ($b) {
            foreach ($b['rooms'] ?? [] as $r) {
                DB::table('service_rooms')->where('id', $r['id'])->update(['max_guests' => $r['max_guests'], 'base_price_for' => $r['base_price_for']]);
            }
            foreach (['grids' => RoomOccupancyPrice::class, 'tiers' => RoomStayTier::class, 'children' => RoomChildPrice::class] as $key => $model) {
                foreach ($b[$key] ?? [] as $roomId => $rows) {
                    $model::query()->where('room_id', $roomId)
                        ->where(fn ($w) => $w->whereNull('season_id')->orWhereIn('season_id', $b['season_ids'] ?? []))->delete();
                    foreach ($rows as $row) {
                        $model::create(['room_id' => $roomId] + $row);
                    }
                }
            }
            foreach ($b['descriptions'] ?? [] as $id => $html) {
                DB::table('service_translations')->where('id', $id)->update(['description' => $html]);
            }
        });
        FromPrice::flush();
    }

    /** 2-person rooms take an extra bed (3 guests); other rooms keep their capacity. */
    public static function maxGuests(int $capacity): int
    {
        return $capacity === 2 ? 3 : $capacity;
    }

    /** Grid row: CHILD empty, adults 1..MAX_ADULTS ('' = no price). Extra adult on an extra bed = +50 % of the room. */
    public static function row(int $capacity, int $maxGuests, int $roomPrice): array
    {
        $row = [RoomPricing::CHILD => ''];
        for ($a = 1; $a <= RoomOccupancyPrice::MAX_ADULTS; $a++) {
            $row[$a] = match (true) {
                $a > $maxGuests => '',
                $a > $capacity => round($roomPrice * (1 + self::EXTRA_BED * ($a - $capacity)), 2),
                $capacity === 1 => (float) $roomPrice,
                $capacity === 2 => $a === 1 ? round($roomPrice * self::SINGLE_USE, 2) : (float) $roomPrice,
                default => $a >= 2 ? (float) $roomPrice : '',
            };
        }

        return $row;
    }

    /** [[ageFrom, ageTo, price|null], …] of a tier and price-list column. */
    public static function childBands(string $tier, int $column, int $roomPrice): array
    {
        return [
            [0, 5, 0.0],
            [6, 11, self::CHILDREN[$tier]['6-11'][$column]],
            [12, 15, self::CHILDREN[$tier]['12-15'][$column]],
            [16, 17, round($roomPrice * self::EXTRA_BED, 2)],
        ];
    }

    public static function typeOf(int $id, string $name): ?string
    {
        if (isset(self::ROOM_IDS[$id])) {
            return self::ROOM_IDS[$id];
        }
        $n = mb_strtolower($name);
        $has = fn (string ...$parts) => array_filter($parts, fn ($p) => str_contains($n, $p)) !== [];

        return match (true) {
            $has('делюкс', 'deluxe') && $has('балкон', 'balcon') => 'deluxe_balcony',
            $has('делюкс', 'deluxe')                              => 'deluxe',
            $has('люкс', 'suite')                                 => 'suite',
            $has('одномест', 'single')                            => 'single',
            $has('трехмест', 'трёхмест', 'triple')                => 'triple',
            $has('четырехмест', 'четырёхмест', 'quadruple')       => 'quadruple',
            $has('балкон', 'balcon')                              => 'balcony',
            $has('двухмест', 'standard', 'стандарт')              => 'standard',
            default => null,
        };
    }

    /** Replaces the 7+ nights note (or adds it after the «Сезон 3» table) with the full Full Healthcare terms. */
    public static function replaceNote(string $html): string
    {
        $note = self::noteHtml();
        $start = strpos($html, '<div class="' . self::NOTE_MARKER . '">');
        if ($start !== false) {
            $end = strpos($html, '</div>', $start);
            if ($end === false) {
                return $html;
            }

            return substr($html, 0, $start) . $note . substr($html, $end + strlen('</div>'));
        }
        $s3 = strpos($html, 'Сезон 3');
        $end = $s3 === false ? false : strpos($html, '</table>', $s3);
        if ($end === false) {
            return $html;
        }
        $end += strlen('</table>');

        return substr($html, 0, $end) . $note . substr($html, $end);
    }

    public static function noteHtml(): string
    {
        return '<div class="' . self::NOTE_MARKER . '">'
            . '<p><strong>Пакет Full Healthcare.</strong> Цена за номер за ночь: полный пансион «шведский стол», '
            . '3 процедуры в день на человека (радоновая/ароматная ванна, физиотерапия, массаж 10 мин), трансфер до водолечебницы. '
            . 'От 7 ночей: 2 консультации врача, цены в таблицах выше. 3–6 ночей: 1 консультация врача, цены ниже.</p>'
            . '<p><strong>3–6 ночей, цена номера за ночь</strong> (7 янв – 31 мая и 1 окт – 25 дек / июнь и сентябрь / июль–август и 25 дек – 7 янв): '
            . 'одноместный $93/$104/$109, двухместный стандарт $135/$151/$159, с балконом $145/$162/$171, делюкс $163/$182/$192, '
            . 'делюкс с балконом $171/$191/$201, люкс с балконом $190/$213/$224, трёхместный $187/$209/$220, четырёхместный $241/$269/$283. '
            . 'На 1–2 ночи цену уточнит менеджер.</p><ul>'
            . '<li>Один взрослый в двухместном номере: 85% от цены номера.</li>'
            . '<li>Дети до 6 лет без дополнительного места: бесплатно.</li>'
            . '<li>Дети 6–11,99 лет на доп. кровати: 3–6 ночей $14/$15/$16; от 7 ночей $11 (1 окт – 25 дек), $12 (июнь, сентябрь), $13 (июль–август, 25 дек – 7 янв), 7 янв – 31 мая: по запросу.</li>'
            . '<li>Дети 12–15,99 лет на доп. кровати: 3–6 ночей $20/$23/$24; от 7 ночей $15/$17/$18.</li>'
            . '<li>Дополнительная кровать для взрослого: 50% от цены номера.</li>'
            . '</ul></div>';
    }
};
