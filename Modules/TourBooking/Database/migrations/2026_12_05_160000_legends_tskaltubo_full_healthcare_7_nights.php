<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Models\RoomOccupancyPrice;
use Modules\TourBooking\App\Models\RoomStayTier;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;

/**
 * Legends Tskaltubo SPA & Resort (Tskaltubo Spa Resort) — price list 2026, «Full Healthcare package · 7+ nights» only:
 * full board buffet, 2 doctor's consultations, 3 treatments a day per person. USD per ROOM per night.
 *  - Seasons: low 07.01–31.05 and 01.10–25.12, mid 01.06–30.06 and 01.09–30.09, high 01.07–31.08 and 25.12–07.01.
 *    The night of 25.12 belongs to the 25.12–07.01 season, the night of 07.01 to 07.01–31.05.
 *    Until the 2027 list arrives the 2026 seasons are repeated for 2027 (same prices).
 *  - Only stays of 7+ nights have a price (length-of-stay tier 7+); 1–6 nights = price on request.
 *  - 1 adult in a double room = 85 % of the room price (price list note). Triple/quadruple room: the room price
 *    for 2 adults up to the room capacity (prices are given for the room).
 *  - Children (2.99–5.99 free, 6–15.99 extra bed) and the adult extra bed (50 %) are listed in the description,
 *    the manager confirms them.
 * Only the price-list terms apply: room discount, date/stay discounts and free-night offers of the resort are switched off.
 * Old values → storage/app/backups/legends-tskaltubo-full-healthcare.json.
 */
return new class extends Migration
{
    private const BACKUP = 'backups/legends-tskaltubo-full-healthcare.json';

    public const MIN_NIGHTS = 7;

    public const SINGLE_USE = 0.85;

    /** Room type => [capacity, [low, mid, high] USD per room per night]. */
    public const PRICES = [
        'single'         => [1, [82, 92, 97]],
        'standard'       => [2, [119, 133, 140]],
        'triple'         => [3, [167, 186, 196]],
        'quadruple'      => [4, [210, 235, 247]],
        'balcony'        => [2, [129, 144, 152]],
        'deluxe'         => [2, [145, 162, 170]],
        'deluxe_balcony' => [2, [151, 169, 178]],
        'suite'          => [2, [169, 189, 199]],
    ];

    /** Production room ids (checked on the live page) → type; other rooms are matched by name. */
    private const ROOM_IDS = [
        220 => 'single', 221 => 'standard', 222 => 'balcony', 223 => 'suite',
        224 => 'deluxe', 225 => 'triple', 226 => 'quadruple', 272 => 'deluxe_balcony',
    ];

    /** [level (0 low, 1 mid, 2 high), name, from, to, color] */
    public const SEASONS = [
        [0, 'Legends Tskaltubo: низкий сезон (1 окт – 24 дек 2026)',     '2026-10-01', '2026-12-24', '#60a5fa'],
        [2, 'Legends Tskaltubo: высокий сезон (25 дек 2026 – 6 янв 2027)', '2026-12-25', '2027-01-06', '#f59e0b'],
        [0, 'Legends Tskaltubo: низкий сезон (7 янв – 31 мая 2027)',      '2027-01-07', '2027-05-31', '#60a5fa'],
        [1, 'Legends Tskaltubo: средний сезон (1–30 июн 2027)',           '2027-06-01', '2027-06-30', '#34d399'],
        [2, 'Legends Tskaltubo: высокий сезон (1 июл – 31 авг 2027)',     '2027-07-01', '2027-08-31', '#f59e0b'],
        [1, 'Legends Tskaltubo: средний сезон (1–30 сен 2027)',           '2027-09-01', '2027-09-30', '#34d399'],
        [0, 'Legends Tskaltubo: низкий сезон (1 окт – 24 дек 2027)',      '2027-10-01', '2027-12-24', '#60a5fa'],
        [2, 'Legends Tskaltubo: высокий сезон (25 дек 2027 – 6 янв 2028)', '2027-12-25', '2028-01-06', '#f59e0b'],
    ];

    /** Wrong cells of the old description tables: [season heading, room name, old $, price-list $]. */
    private const DESCRIPTION_FIXES = [
        ['Сезон 1', 'Двухместный Делюкс TWN/DBL с балконом', 169, 151],
        ['Сезон 1', 'Двухместный Люкс с балконом', 151, 169],
        ['Сезон 2', 'Двухместный Делюкс TWN/DBL с балконом', 189, 169],
        ['Сезон 2', 'Двухместный Люкс с балконом', 169, 189],
        ['Сезон 2', 'Четырёхместный Стандарт', 180, 235],
        ['Сезон 3', 'Двухместный Делюкс TWN/DBL с балконом', 199, 178],
        ['Сезон 3', 'Двухместный Люкс с балконом', 178, 199],
    ];

    private const NOTE_MARKER = 'gs-legends-fh7-note';

    public function up(): void
    {
        if (! Schema::hasTable('seasons') || ! Schema::hasColumn('seasons', 'service_id')
            || ! RoomPricing::tableReady() || ! RoomPricing::stayReady()) {
            return;
        }
        $service = Service::query()->where('slug', 'legends-tskaltubo-spa-resort')->first()
            ?: Service::query()->where('slug', 'like', '%legends-tskaltubo%')->where('slug', 'not like', '%skidka%')->orderBy('id')->first();
        if (! $service) {
            return;
        }

        $backup = ['service_id' => $service->id, 'grids' => [], 'tiers' => [], 'rooms' => [], 'seasons_off' => [],
            'date_discounts' => [], 'stay_discounts' => [], 'free_nights' => [], 'descriptions' => []];

        DB::transaction(function () use ($service, &$backup) {
            // Older own seasons of the resort that overlap the price-list dates would hide the new prices.
            $first = self::SEASONS[0][2];
            $last = self::SEASONS[count(self::SEASONS) - 1][3];
            $own = Season::query()->where('service_id', $service->id)->where('status', true)
                ->whereDate('start_date', '<=', $last)->whereDate('end_date', '>=', $first)->get();

            $seasons = [];
            foreach (self::SEASONS as $i => [$level, $name, $from, $to, $color]) {
                $seasons[$i] = Season::query()->firstOrCreate(
                    ['service_id' => $service->id, 'start_date' => $from, 'end_date' => $to],
                    ['name' => $name, 'percentage' => 0, 'color' => $color, 'status' => true],
                );
            }
            $newIds = array_map(fn ($s) => $s->id, $seasons);
            foreach ($own as $old) {
                if (! in_array($old->id, $newIds, true)) {
                    $backup['seasons_off'][] = $old->id;
                    $old->update(['status' => false]);
                }
            }

            foreach (ServiceRoom::query()->where('service_id', $service->id)->get() as $room) {
                $type = self::typeOf((int) $room->id, (string) ($room->getAttributes()['name'] ?? ''));
                if ($type === null) {
                    continue;
                }
                [$capacity, $prices] = self::PRICES[$type];
                $limit = min($capacity, max(1, (int) ($room->max_guests ?: $capacity)));

                $backup['grids'][$room->id] = RoomOccupancyPrice::query()->where('room_id', $room->id)
                    ->get(['season_id', 'adults', 'price'])->toArray();
                $tierQuery = fn () => RoomStayTier::query()->where('room_id', $room->id)
                    ->where(fn ($q) => $q->whereNull('season_id')->orWhereIn('season_id', $newIds));
                $backup['tiers'][$room->id] = $tierQuery()->get(['season_id', 'adults', 'min_nights', 'max_nights', 'price'])->toArray();
                $tierQuery()->delete();

                // Base (nights outside the seasons) = low season.
                $payload = [RoomPricing::BASE => self::row($capacity, $limit, $prices[0])];
                foreach (self::SEASONS as $i => [$level]) {
                    $payload[$seasons[$i]->id] = self::row($capacity, $limit, $prices[$level]);
                }
                RoomPricing::syncGrid($room, $payload);

                foreach ($payload as $key => $row) {
                    foreach ($row as $adults => $price) {
                        if ($price === '') {
                            continue;
                        }
                        RoomStayTier::create([
                            'room_id' => $room->id, 'season_id' => $key === RoomPricing::BASE ? null : $key, 'adults' => $adults,
                            'min_nights' => self::MIN_NIGHTS, 'max_nights' => null, 'price' => $price,
                        ]);
                    }
                }

                if ($room->discount_price && (float) $room->discount_price > 0) {
                    $backup['rooms'][] = ['id' => $room->id, 'discount_price' => $room->getRawOriginal('discount_price')];
                    DB::table('service_rooms')->where('id', $room->id)->update(['discount_price' => null]);
                }
            }

            foreach (['service_date_discounts' => 'date_discounts', 'service_stay_discounts' => 'stay_discounts', 'service_free_night_offers' => 'free_nights'] as $table => $key) {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                $ids = DB::table($table)->where('service_id', $service->id)->where('status', true)->pluck('id')->all();
                $backup[$key] = $ids;
                if ($ids !== []) {
                    DB::table($table)->whereIn('id', $ids)->update(['status' => false]);
                }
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
        foreach ($b['rooms'] ?? [] as $room) {
            DB::table('service_rooms')->where('id', $room['id'])->update(['discount_price' => $room['discount_price']]);
        }
        foreach (['service_date_discounts' => 'date_discounts', 'service_stay_discounts' => 'stay_discounts', 'service_free_night_offers' => 'free_nights'] as $table => $key) {
            if (! empty($b[$key])) {
                DB::table($table)->whereIn('id', $b[$key])->update(['status' => true]);
            }
        }
        if (! empty($b['seasons_off'])) {
            Season::query()->whereIn('id', $b['seasons_off'])->update(['status' => true]);
        }
        foreach ($b['descriptions'] ?? [] as $id => $html) {
            DB::table('service_translations')->where('id', $id)->update(['description' => $html]);
        }
        // Seasons, grid and tiers stay (edited in admin «Stay pricing»); old values are in the backup file.
        FromPrice::flush();
    }

    /** Grid row for a room: CHILD empty, 1..MAX_ADULTS adults ('' = no price for this many adults). */
    public static function row(int $capacity, int $limit, int $roomPrice): array
    {
        $row = [RoomPricing::CHILD => ''];
        for ($a = 1; $a <= RoomOccupancyPrice::MAX_ADULTS; $a++) {
            $row[$a] = match (true) {
                $a > $limit => '',
                $capacity === 1 => (float) $roomPrice,
                $capacity === 2 => $a === 1 ? round($roomPrice * self::SINGLE_USE, 2) : (float) $roomPrice,
                default => $a >= 2 ? (float) $roomPrice : '',
            };
        }

        return $row;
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

    /** Fixes the swapped cells of the season tables and adds the price-list note after the «Сезон 3» table. */
    public static function fixDescription(string $html): string
    {
        foreach (self::DESCRIPTION_FIXES as [$heading, $room, $old, $new]) {
            $start = strpos($html, $heading);
            $end = $start === false ? false : strpos($html, '</table>', $start);
            if ($start === false || $end === false) {
                continue;
            }
            $part = substr($html, $start, $end - $start);
            $pattern = '~(>\s*' . preg_quote($room, '~') . '\s*</td>\s*<td[^>]*>\s*)\$?' . $old . '\s*\$?(\s*</td>)~u';
            $fixed = preg_replace($pattern, '${1}' . $new . '\$${2}', $part, 1);
            if (is_string($fixed) && $fixed !== $part) {
                $html = substr($html, 0, $start) . $fixed . substr($html, $end);
            }
        }

        if (! str_contains($html, self::NOTE_MARKER)) {
            $start = strpos($html, 'Сезон 3');
            $end = $start === false ? false : strpos($html, '</table>', $start);
            if ($end !== false) {
                $end += strlen('</table>');
                $html = substr($html, 0, $end) . self::noteHtml() . substr($html, $end);
            }
        }

        return $html;
    }

    public static function noteHtml(): string
    {
        return '<div class="' . self::NOTE_MARKER . '">'
            . '<p><strong>Пакет Full Healthcare, от 7 ночей.</strong> Цена за номер за ночь: полный пансион «шведский стол», '
            . '2 консультации врача, 3 процедуры в день на человека (радоновая/ароматная ванна, физиотерапия, массаж 10 мин), '
            . 'трансфер до водолечебницы.</p><ul>'
            . '<li>Один взрослый в двухместном номере: 85% от цены номера.</li>'
            . '<li>Дети 2,99–5,99 лет без дополнительного места: бесплатно.</li>'
            . '<li>Дети 6–11,99 лет на доп. кровати: $11 (1 окт – 25 дек) / $12 (июнь, сентябрь) / $13 (июль–август, 25 дек – 7 янв), 7 янв – 31 мая: по запросу.</li>'
            . '<li>Дети 12–15,99 лет на доп. кровати: $15 (низкий сезон) / $17 (средний) / $18 (высокий).</li>'
            . '<li>Дополнительная кровать для взрослого: 50% от цены номера.</li>'
            . '</ul></div>';
    }
};
