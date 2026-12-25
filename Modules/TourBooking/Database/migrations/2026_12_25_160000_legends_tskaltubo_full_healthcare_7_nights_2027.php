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
 * Legends Tskaltubo SPA & Resort, price list 2027 (TSR_Price_ENG_2027), sheet «7+ nights», «Full Healthcare package»:
 * full board buffet, 2 doctor's consultations, 3 treatments a day per person. USD per ROOM per night.
 *  - 2027 seasons: 05.01–31.05 low, 01.06–30.06 mid, 01.07–31.08 high, 01.09–30.09 mid, 01.10–25.12 low,
 *    25.12.2027–05.01.2028 high. The night of a boundary date belongs to the season that starts on it, so the
 *    2026 high season (25.12.2026) now ends on 04.01.2027 and keeps the 2026 prices.
 *  - Only the 7+ nights tier of the 2027 seasons changes (grid, stay tiers, child prices). The 3–6 nights tier stays.
 *  - Adults: 1 adult in a double room = 85 % of the room price; extra bed for an adult = 30 % of the room price
 *    (2026: 50 %). Children 7+ nights, all 2027 seasons: under 6 free without a bed, 6–11.99 $15, 12–15.99 $20 on an
 *    extra bed; 16–17 = adult extra bed.
 *  - The new room types of the price list (quadruple with 2 bedrooms, apartments suite, Grand Family Suite) have
 *    no room on the site and are not added.
 * Old values → storage/app/backups/legends-tskaltubo-fh7-2027.json; down() restores them (backup file is removed).
 * Applied on the server with php artisan migrate (deploy does not run migrations).
 */
return new class extends Migration
{
    private const BACKUP = 'backups/legends-tskaltubo-fh7-2027.json';

    public const MIN_NIGHTS = 7;

    public const SINGLE_USE = 0.85;

    public const EXTRA_BED = 0.3;

    /** Room type => [capacity, [low, mid, high] USD per room per night], 7+ nights 2027. */
    public const PRICES = [
        'single'         => [1, [98, 109, 115]],
        'standard'       => [2, [136, 152, 160]],
        'triple'         => [3, [183, 204, 215]],
        'quadruple'      => [4, [227, 254, 267]],
        'balcony'        => [2, [146, 163, 172]],
        'deluxe'         => [2, [162, 181, 190]],
        'deluxe_balcony' => [2, [168, 188, 198]],
        'suite'          => [2, [186, 208, 219]],
    ];

    /** Children on an extra bed, 7+ nights, every 2027 season. */
    public const CHILDREN = ['6-11' => 15, '12-15' => 20];

    /** Seasons of migration 2026_12_05_160000 whose dates move: [old from, old to] => [new from, new to, name]. */
    public const MOVES = [
        ['2026-12-25', '2027-01-06', '2026-12-25', '2027-01-04', 'Legends Tskaltubo: высокий сезон (25 дек 2026 – 4 янв 2027)'],
        ['2027-01-07', '2027-05-31', '2027-01-05', '2027-05-31', 'Legends Tskaltubo: низкий сезон (5 янв – 31 мая 2027)'],
        ['2027-12-25', '2028-01-06', '2027-12-25', '2028-01-04', 'Legends Tskaltubo: высокий сезон (25 дек 2027 – 4 янв 2028)'],
    ];

    /** 2027 season start (after the moves) => level (0 low, 1 mid, 2 high). */
    public const SEASONS_2027 = [
        '2027-01-05' => 0, '2027-06-01' => 1, '2027-07-01' => 2, '2027-09-01' => 1, '2027-10-01' => 0, '2027-12-25' => 2,
    ];

    private const ROOM_IDS = [
        220 => 'single', 221 => 'standard', 222 => 'balcony', 223 => 'suite',
        224 => 'deluxe', 225 => 'triple', 226 => 'quadruple', 272 => 'deluxe_balcony',
    ];

    /** Room name in the description tables => type. */
    public const TABLE_ROOMS = [
        'Одноместный Стандарт'                  => 'single',
        'Двухместный Стандарт'                  => 'standard',
        'Двухместный с балконом'                => 'balcony',
        'Двухместный Делюкс'                    => 'deluxe',
        'Двухместный Делюкс TWN/DBL с балконом' => 'deluxe_balcony',
        'Двухместный Люкс с балконом'           => 'suite',
        'Трёхместный'                           => 'triple',
        'Четырёхместный Стандарт'               => 'quadruple',
    ];

    /** Description section heading => [level, old date line, new date line]. */
    public const TABLES = [
        'Сезон 1' => [0, '07 янв – 31 май | 01 окт – 25 дек', '05 янв – 31 май | 01 окт – 25 дек 2027'],
        'Сезон 2' => [1, '01 июн – 30 июн | 01 сен – 30 сен', '01 июн – 30 июн | 01 сен – 30 сен 2027'],
        'Сезон 3' => [2, '01 июл – 31 авг | 25 дек – 07 янв', '01 июл – 31 авг | 25 дек 2027 – 05 янв 2028'],
    ];

    private const NOTE_MARKER = 'gs-legends-fh7-note';

    public function up(): void
    {
        if (! Schema::hasTable('room_child_prices') || ! Schema::hasColumn('seasons', 'service_id')
            || ! RoomPricing::tableReady() || ! RoomPricing::stayReady()) {
            return;
        }
        if (Storage::disk('local')->exists(self::BACKUP)) {
            return; // already applied
        }
        $service = Service::query()->where('slug', 'legends-tskaltubo-spa-resort')->first()
            ?: Service::query()->where('slug', 'like', '%legends-tskaltubo%')->where('slug', 'not like', '%skidka%')->orderBy('id')->first();
        if (! $service) {
            return;
        }

        $backup = ['service_id' => $service->id, 'seasons' => [], 'season_ids' => [], 'grids' => [], 'tiers' => [], 'children' => [], 'descriptions' => []];

        DB::transaction(function () use ($service, &$backup) {
            foreach (self::MOVES as [$oldFrom, $oldTo, $newFrom, $newTo, $name]) {
                $season = Season::query()->where('service_id', $service->id)
                    ->whereDate('start_date', $oldFrom)->whereDate('end_date', $oldTo)->first();
                if ($season) {
                    $backup['seasons'][] = ['id' => $season->id, 'name' => $season->getRawOriginal('name'),
                        'start_date' => $season->getRawOriginal('start_date'), 'end_date' => $season->getRawOriginal('end_date')];
                    $season->update(['start_date' => $newFrom, 'end_date' => $newTo, 'name' => $name]);
                }
            }

            $seasons = []; // season id => level
            foreach (Season::query()->where('service_id', $service->id)->where('status', true)->get() as $s) {
                $from = $s->start_date?->toDateString();
                if (isset(self::SEASONS_2027[$from]) && $s->start_date->year === 2027) {
                    $seasons[$s->id] = self::SEASONS_2027[$from];
                }
            }
            $ids = array_keys($seasons);
            $backup['season_ids'] = $ids;
            if ($ids === []) {
                return;
            }

            foreach (ServiceRoom::query()->where('service_id', $service->id)->get() as $room) {
                $type = self::typeOf((int) $room->id, (string) ($room->getAttributes()['name'] ?? ''));
                if ($type === null) {
                    continue;
                }
                [$capacity, $prices] = self::PRICES[$type];
                $maxGuests = max(1, (int) ($room->max_guests ?: $capacity));

                $backup['grids'][$room->id] = RoomOccupancyPrice::query()->where('room_id', $room->id)->whereIn('season_id', $ids)
                    ->get(['season_id', 'adults', 'price'])->toArray();
                $tiers = fn () => RoomStayTier::query()->where('room_id', $room->id)->whereIn('season_id', $ids)->where('min_nights', self::MIN_NIGHTS);
                $children = fn () => RoomChildPrice::query()->where('room_id', $room->id)->whereIn('season_id', $ids)->where('min_nights', self::MIN_NIGHTS);
                $backup['tiers'][$room->id] = $tiers()->get(['season_id', 'adults', 'min_nights', 'max_nights', 'price'])->toArray();
                $backup['children'][$room->id] = $children()->get(['season_id', 'age_from', 'age_to', 'min_nights', 'max_nights', 'price'])->toArray();
                $tiers()->delete();
                $children()->delete();

                $grid = [];
                foreach ($seasons as $seasonId => $level) {
                    $roomPrice = $prices[$level];
                    $grid[$seasonId] = $row = self::row($capacity, $maxGuests, $roomPrice);
                    foreach ($row as $adults => $price) {
                        if ($price !== '') {
                            RoomStayTier::create(['room_id' => $room->id, 'season_id' => $seasonId, 'adults' => $adults,
                                'min_nights' => self::MIN_NIGHTS, 'max_nights' => null, 'price' => $price]);
                        }
                    }
                    foreach (self::childBands($roomPrice) as [$from, $to, $price]) {
                        RoomChildPrice::create(['room_id' => $room->id, 'season_id' => $seasonId, 'age_from' => $from, 'age_to' => $to,
                            'min_nights' => self::MIN_NIGHTS, 'max_nights' => null, 'price' => $price]);
                    }
                }
                RoomPricing::syncGrid($room, $grid);
            }

            if (Schema::hasTable('service_translations')) {
                foreach (DB::table('service_translations')->where('service_id', $service->id)->get(['id', 'description']) as $tr) {
                    $html = (string) $tr->description;
                    $new = self::fixDescription($html);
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
        $ids = $b['season_ids'] ?? [];
        DB::transaction(function () use ($b, $ids) {
            foreach ($b['seasons'] ?? [] as $s) {
                DB::table('seasons')->where('id', $s['id'])->update(['name' => $s['name'], 'start_date' => $s['start_date'], 'end_date' => $s['end_date']]);
            }
            foreach (['grids' => RoomOccupancyPrice::class, 'tiers' => RoomStayTier::class, 'children' => RoomChildPrice::class] as $key => $model) {
                foreach ($b[$key] ?? [] as $roomId => $rows) {
                    $model::query()->where('room_id', $roomId)->whereIn('season_id', $ids)
                        ->when($key !== 'grids', fn ($q) => $q->where('min_nights', self::MIN_NIGHTS))->delete();
                    foreach ($rows as $row) {
                        $model::create(['room_id' => $roomId] + $row);
                    }
                }
            }
            foreach ($b['descriptions'] ?? [] as $id => $html) {
                DB::table('service_translations')->where('id', $id)->update(['description' => $html]);
            }
        });
        Storage::disk('local')->delete(self::BACKUP);
        FromPrice::flush();
    }

    /** Grid row: CHILD empty, adults 1..MAX_ADULTS ('' = no price). Extra adult on an extra bed = +30 % of the room. */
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

    /** [[ageFrom, ageTo, price], …] for a room price. */
    public static function childBands(int $roomPrice): array
    {
        return [
            [0, 5, 0.0],
            [6, 11, (float) self::CHILDREN['6-11']],
            [12, 15, (float) self::CHILDREN['12-15']],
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

    /** 2027 prices and dates in the «Сезон 1/2/3» tables, new note with the 2027 terms. */
    public static function fixDescription(string $html): string
    {
        foreach (self::TABLES as $heading => [$level, $oldDates, $newDates]) {
            $start = strpos($html, $heading);
            $end = $start === false ? false : strpos($html, '</table>', $start);
            if ($start === false || $end === false) {
                continue;
            }
            $part = substr($html, $start, $end - $start);
            if (! str_contains($part, $newDates)) {
                $part = str_replace($oldDates, $newDates, $part);
            }
            foreach (self::TABLE_ROOMS as $room => $type) {
                $price = self::PRICES[$type][1][$level];
                $pattern = '~(>\s*' . preg_quote($room, '~') . '\s*</td>\s*<td[^>]*>\s*)\$?\d+\s*\$?(\s*</td>)~u';
                $part = preg_replace($pattern, '${1}' . $price . '\$${2}', $part, 1) ?? $part;
            }
            $html = substr($html, 0, $start) . $part . substr($html, $end);
        }

        $start = strpos($html, '<div class="' . self::NOTE_MARKER . '">');
        if ($start !== false) {
            $end = strpos($html, '</div>', $start);
            if ($end !== false) {
                $html = substr($html, 0, $start) . self::noteHtml() . substr($html, $end + strlen('</div>'));
            }
        }

        return $html;
    }

    public static function noteHtml(): string
    {
        return '<div class="' . self::NOTE_MARKER . '">'
            . '<p><strong>Пакет Full Healthcare, цены 2027 года от 7 ночей</strong> (таблицы выше). Цена за номер за ночь: '
            . 'полный пансион «шведский стол», 2 консультации врача, 3 процедуры в день на человека '
            . '(радоновая/ароматная ванна, физиотерапия, массаж 10 мин), трансфер до водолечебницы.</p>'
            . '<p>25 дек 2026 – 4 янв 2027 действуют цены 2026 года: одноместный $97, двухместный стандарт $140, с балконом $152, '
            . 'делюкс $170, делюкс с балконом $178, люкс с балконом $199, трёхместный $196, четырёхместный $247.</p>'
            . '<p><strong>3–6 ночей, цена номера за ночь</strong> (7 янв – 31 мая и 1 окт – 25 дек / июнь и сентябрь / июль–август и 25 дек – 7 янв): '
            . 'одноместный $93/$104/$109, двухместный стандарт $135/$151/$159, с балконом $145/$162/$171, делюкс $163/$182/$192, '
            . 'делюкс с балконом $171/$191/$201, люкс с балконом $190/$213/$224, трёхместный $187/$209/$220, четырёхместный $241/$269/$283. '
            . 'На 1–2 ночи цену уточнит менеджер.</p><ul>'
            . '<li>Один взрослый в двухместном номере: 85% от цены номера.</li>'
            . '<li>Дети до 6 лет без дополнительного места: бесплатно.</li>'
            . '<li>Дети 6–11,99 лет на доп. кровати: от 7 ночей (2027) $15; 3–6 ночей $14/$15/$16.</li>'
            . '<li>Дети 12–15,99 лет на доп. кровати: от 7 ночей (2027) $20; 3–6 ночей $20/$23/$24.</li>'
            . '<li>Дополнительная кровать для взрослого: от 7 ночей (2027) 30% от цены номера; 3–6 ночей 50%.</li>'
            . '</ul></div>';
    }
};
