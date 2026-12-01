<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Models\RoomOccupancyPrice;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Models\ServiceStayDiscount;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;

/**
 * Sairme Hotels & Resorts 4★ (Ensana Sairme South) — price list 1 June 2026 – 20 January 2028, USD per person per night,
 * half board, VAT and tourist tax included.
 *  - Room prices on the site = «Essential Spa» package (2 treatments a day), as on Ensana Sairme North:
 *    N adults = N × per-person price; 1 adult = per-person price + $24 single-use supplement.
 *  - Child 4–11.99 on an extra bed (half board): Premium Scenic $45, Suite / Family / Mansard / Deluxe Suite $57.
 *  - Own seasons (low / mid / high) by the dates of the price list; long-stay discounts 5 / 10 / 15%.
 * The old description block («Цены — Sairme Hotels & Resorts 4★», Traditional SPA 1/2 persons) is replaced by the
 * 2026–2027 tables in the Ensana Sairme North layout (old HTML is saved to storage/app/backups/).
 */
return new class extends Migration
{
    private const SLUG = 'sairme-hotels-and-resorts-2026';

    /** Rooms of the price list: [name, max adults, child extra bed HB or null, per-person prices by package [low, mid, high]]. */
    private const ROOMS = [
        'double'   => ['Standard Double Room', 2, null, ['healthy' => [79, 87, 98],   'essential' => [97, 104, 116],  'traditional' => [115, 122, 134], 'hb' => [62, 69, 81]]],
        'twin'     => ['Standard Twin Room',   2, null, ['healthy' => [85, 92, 104],  'essential' => [103, 110, 122], 'traditional' => [121, 128, 140], 'hb' => [68, 75, 87]]],
        'superior' => ['Superior Room',        2, null, ['healthy' => [91, 98, 110],  'essential' => [109, 116, 128], 'traditional' => [127, 134, 146], 'hb' => [74, 81, 92]]],
        'scenic'   => ['Premium Scenic Room',  3, 45,   ['healthy' => [97, 104, 116], 'essential' => [115, 122, 134], 'traditional' => [133, 140, 151], 'hb' => [79, 87, 98]]],
        'junior'   => ['Junior Suite',         2, null, ['healthy' => [101, 108, 120], 'essential' => [118, 125, 137], 'traditional' => [136, 143, 155], 'hb' => [83, 90, 102]]],
        'suite'    => ['Suite',                2, 57,   ['healthy' => [103, 110, 122], 'essential' => [121, 128, 140], 'traditional' => [138, 146, 157], 'hb' => [85, 92, 104]]],
        'family'   => ['Family Room',          2, 57,   ['healthy' => [109, 116, 128], 'essential' => [127, 134, 146], 'traditional' => [144, 151, 163], 'hb' => [91, 98, 110]]],
        'mansard'  => ['Mansard Suite',        2, 57,   ['healthy' => [109, 116, 128], 'essential' => [127, 134, 146], 'traditional' => [144, 151, 163], 'hb' => [91, 98, 110]]],
        'deluxe'   => ['Deluxe Suite',         2, 57,   ['healthy' => [127, 134, 146], 'essential' => [144, 151, 163], 'traditional' => [162, 169, 181], 'hb' => [109, 116, 128]]],
    ];

    private const SINGLE_SUPPLEMENT = 24;

    /** [key, season index (0 low, 1 mid, 2 high), name, from, to, color] */
    private const SEASONS = [
        ['low1',  0, 'Sairme South: Низкий сезон (1 ноя 2026 – 15 апр 2027)',  '2026-11-01', '2027-04-15', '#60a5fa'],
        ['mid1',  1, 'Sairme South: Средний сезон (16 апр – 17 июн 2027)',      '2027-04-16', '2027-06-17', '#34d399'],
        ['high',  2, 'Sairme South: Высокий сезон (18 июн – 5 сен 2027)',        '2027-06-18', '2027-09-05', '#f59e0b'],
        ['mid2',  1, 'Sairme South: Средний сезон (6 сен – 30 окт 2027)',        '2027-09-06', '2027-10-30', '#34d399'],
        ['low2',  0, 'Sairme South: Низкий сезон (31 окт 2027 – 20 янв 2028)',  '2027-10-31', '2028-01-20', '#60a5fa'],
    ];

    /** Long-stay discounts of the price list: [min nights, max nights, %]. */
    private const STAY_DISCOUNTS = [[6, 12, 5], [13, 19, 10], [20, null, 15]];

    public function up(): void
    {
        if (! Schema::hasTable('seasons') || ! Schema::hasColumn('seasons', 'service_id') || ! RoomPricing::tableReady()) {
            return;
        }
        $service = Service::query()->where('slug', self::SLUG)->first()
            ?: Service::query()->where('slug', 'like', '%sairme-hotels%')->where('slug', 'not like', '%skidka%')->first();
        if (! $service) {
            return;
        }

        DB::transaction(function () use ($service) {
            $seasons = [];
            foreach (self::SEASONS as [$key, , $name, $from, $to, $color]) {
                $seasons[$key] = Season::query()->firstOrCreate(
                    ['service_id' => $service->id, 'start_date' => $from, 'end_date' => $to],
                    ['name' => $name, 'percentage' => 0, 'color' => $color, 'status' => true],
                );
            }

            $rooms = ServiceRoom::query()->where('service_id', $service->id)->get();
            foreach ($rooms as $room) {
                $type = self::typeOf((string) ($room->getAttributes()['name'] ?? ''));
                if ($type === null) {
                    continue;
                }
                [, $maxAdults, $child, $packages] = self::ROOMS[$type];
                $prices = $packages['essential'];
                $limit = min($maxAdults, max(1, (int) ($room->max_guests ?: $maxAdults)));

                // Base row (nights outside the seasons) = low season.
                $payload = [RoomPricing::BASE => self::row($prices[0], $limit, $child)];
                foreach (self::SEASONS as [$key, $s]) {
                    $payload[$seasons[$key]->id] = self::row($prices[$s], $limit, $child);
                }
                RoomPricing::syncGrid($room, $payload);
            }

            if (RoomPricing::stayReady()
                && ! ServiceStayDiscount::query()->where('service_id', $service->id)->whereNull('min_days_before')->exists()) {
                foreach (self::STAY_DISCOUNTS as [$min, $max, $pct]) {
                    ServiceStayDiscount::query()->create([
                        'service_id' => $service->id,
                        'min_nights' => $min,
                        'max_nights' => $max,
                        'percentage' => $pct,
                        'note'       => 'Sairme South: скидка за длительное проживание',
                        'status'     => true,
                    ]);
                }
            }

            $this->replaceDescriptionTable($service->id);
        });

        FromPrice::flush();
    }

    public function down(): void
    {
        // Seasons and prices stay (they are edited in admin); the old description is in storage/app/backups/.
    }

    /** Grid row: child extra bed + 1..MAX_ADULTS adults ('' = not available for this many adults). */
    private static function row(int $pp, int $limit, ?int $child): array
    {
        $row = [RoomPricing::CHILD => $child !== null ? (float) $child : ''];
        for ($a = 1; $a <= RoomOccupancyPrice::MAX_ADULTS; $a++) {
            $row[$a] = $a > $limit ? '' : (float) ($a === 1 ? $pp + self::SINGLE_SUPPLEMENT : $a * $pp);
        }

        return $row;
    }

    public static function typeOf(string $name): ?string
    {
        $n = mb_strtolower($name);

        return match (true) {
            str_contains($n, 'делюкс') || str_contains($n, 'deluxe')                                       => 'deluxe',
            str_contains($n, 'мансард') || str_contains($n, 'mansard')                                     => 'mansard',
            str_contains($n, 'семейн') || str_contains($n, 'family')                                       => 'family',
            str_contains($n, 'junior') || str_contains($n, 'джуниор') || str_contains($n, 'полулюкс')     => 'junior',
            str_contains($n, 'сьют') || str_contains($n, 'suite') || str_contains($n, 'люкс')             => 'suite',
            str_contains($n, 'scenic') || str_contains($n, 'премиум') || str_contains($n, 'premium')
                || str_contains($n, 'трёхмест') || str_contains($n, 'трехмест') || str_contains($n, 'triple') => 'scenic',
            str_contains($n, 'superior') || str_contains($n, 'улучш')                                      => 'superior',
            str_contains($n, 'twin') || str_contains($n, 'твин')                                           => 'twin',
            str_contains($n, 'двухмест') || str_contains($n, 'double') || str_contains($n, 'стандарт')
                || str_contains($n, 'standard')                                                              => 'double',
            default => null,
        };
    }

    /** Replaces the old «Цены — Sairme Hotels & Resorts 4★» heading … table … ✅ notes block with the 2026–2027 one. */
    private function replaceDescriptionTable(int $serviceId): void
    {
        if (! Schema::hasTable('service_translations')) {
            return;
        }
        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', 'description']) as $tr) {
            $html = (string) $tr->description;
            if (str_contains($html, 'Цены Sairme Hotels &amp; Resorts 4★ 2026–2027')) {
                continue;
            }
            $marker = false;
            foreach (['Цены — Sairme Hotels', 'Цены &mdash; Sairme Hotels'] as $needle) {
                $marker = strpos($html, $needle);
                if ($marker !== false) {
                    break;
                }
            }
            if ($marker === false) {
                continue;
            }
            $start = strrpos(substr($html, 0, $marker), '<h');
            $tableEnd = strpos($html, '</table>', $marker);
            if ($start === false || $tableEnd === false || $marker - $start > 400) {
                continue;
            }
            $end = $tableEnd + strlen('</table>');
            // The «✅ Включено … ⚠️ Страховка» notes right after the table belong to the old price block.
            $pre = strpos($html, '</pre>', $end);
            $nextHeading = self::nextHeading($html, $end);
            if ($pre !== false && ($nextHeading === null || $pre < $nextHeading)) {
                $end = $pre + strlen('</pre>');
            }
            Storage::disk('local')->put('backups/sairme-south-description-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
            DB::table('service_translations')->where('id', $tr->id)
                ->update(['description' => substr($html, 0, $start) . self::tableHtml() . substr($html, $end)]);
        }
    }

    private static function nextHeading(string $html, int $from): ?int
    {
        return preg_match('/<h[1-6][\s>]/i', $html, $m, PREG_OFFSET_CAPTURE, $from) ? (int) $m[0][1] : null;
    }

    private static function usd(float $v): string
    {
        return '$' . number_format(round($v), 0, '.', ' ');
    }

    private static function cell(string $text, bool $center = true): string
    {
        return '<td' . ($center ? ' style="text-align: center;"' : '') . '>' . $text . '</td>';
    }

    private static function packageTable(string $package): string
    {
        $h = '<table style="width: 96.5%;">'
            . '<tr><th scope="col">Номер</th><th style="text-align: center;" scope="col">Низкий сезон</th>'
            . '<th style="text-align: center;" scope="col">Средний сезон</th><th style="text-align: center;" scope="col">Высокий сезон</th></tr>';
        foreach (self::ROOMS as [$name, , , $packages]) {
            $h .= '<tr>' . self::cell(e($name), false);
            foreach ($packages[$package] as $usd) {
                $h .= self::cell('<span dir="ltr">' . self::usd($usd) . '</span>');
            }
            $h .= '</tr>';
        }

        return $h . '</table>';
    }

    public static function tableHtml(): string
    {
        $h = '<h3>Цены Sairme Hotels &amp; Resorts 4★ 2026–2027</h3>'
            . '<p dir="ltr">Цены указаны <strong>за одного человека за ночь</strong> в долларах, с полупансионом (завтрак и ужин), НДС и туристический налог включены. Прайс действует с 1 июня 2026 по 20 января 2028 года.</p>'
            . '<p dir="ltr"><strong>Traditional Spa — 3 процедуры в день, от 5 ночей:</strong></p>' . self::packageTable('traditional')
            . '<p dir="ltr"><strong>Essential Spa — 2 процедуры в день, от 5 ночей:</strong></p>' . self::packageTable('essential')
            . '<p dir="ltr"><strong>Healthy in Ensana — 1 процедура в день, 2–6 ночей:</strong></p>' . self::packageTable('healthy')
            . '<p dir="ltr"><strong>Проживание с полупансионом, без лечения:</strong></p>' . self::packageTable('hb')
            . '<p dir="ltr">В Traditional Spa и Essential Spa входят осмотр врача в начале и в конце курса и питьевое лечение минеральной водой. При бронировании на сайте цена номера считается по пакету Essential Spa.</p>'
            . '<p dir="ltr">Доплаты:</p><ul>'
            . '<li dir="ltr">одноместное размещение в двухместном номере — $' . self::SINGLE_SUPPLEMENT . ' за ночь;</li>'
            . '<li dir="ltr">полный пансион (обед) — $18 с человека в день.</li></ul>'
            . '<p dir="ltr">Дети:</p><ul>'
            . '<li dir="ltr">до 4 лет — бесплатно (с двумя взрослыми, оплачивающими полную стоимость);</li>'
            . '<li dir="ltr">4–11 лет на дополнительной кровати, полупансион: Premium Scenic Room — $45, Suite и Family Room — $57 за ночь.</li></ul>'
            . '<h4 dir="ltr" aria-level="6">Сезоны</h4>'
            . '<table style="width: 96.5%;"><tr><th scope="col">Сезон</th><th style="text-align: center;" scope="col">Даты</th></tr>'
            . '<tr>' . self::cell('Низкий', false) . self::cell('01.11.2026 – 15.04.2027, 31.10.2027 – 20.01.2028') . '</tr>'
            . '<tr>' . self::cell('Средний', false) . self::cell('01.06 – 18.06.2026, 07.09 – 31.10.2026, 16.04 – 17.06.2027, 06.09 – 30.10.2027') . '</tr>'
            . '<tr>' . self::cell('Высокий', false) . self::cell('19.06 – 06.09.2026, 18.06 – 05.09.2027') . '</tr>'
            . '</table>'
            . '<p dir="ltr">В праздничные дни (Новый год и Рождество 30.12.2026 – 10.01.2027 и 30.12.2027 – 09.01.2028, Пасха 30.04 – 03.05.2027) бронирование только с полупансионом и обязательной доплатой. Детям 4–11 лет — скидка 50% на праздничную доплату.</p>'
            . '<h4 dir="ltr" aria-level="6">Скидки</h4>'
            . '<p dir="ltr">Скидки суммируются:</p>'
            . '<table style="width: 65%;"><tr><th scope="col">Условие</th><th style="text-align: center;" scope="col">Скидка</th></tr>'
            . '<tr>' . self::cell('Бронирование за 30 дней до заезда', false) . self::cell('<span dir="ltr">5%</span>') . '</tr>';
        foreach (self::STAY_DISCOUNTS as [$min, $max, $pct]) {
            $label = $max === null ? $min . ' ночей и больше' : $min . '–' . $max . ' ночей';
            $h .= '<tr>' . self::cell($label, false) . self::cell('<span dir="ltr">' . $pct . '%</span>') . '</tr>';
        }
        $h .= '</table>'
            . '<h4 dir="ltr" aria-level="6">Сколько стоит курс лечения</h4>'
            . '<p dir="ltr">Traditional Spa на двоих, низкий сезон:</p>'
            . '<table style="width: 65%;"><tr><th scope="col">Номер</th><th style="text-align: center;" scope="col">7 ночей</th><th style="text-align: center;" scope="col">14 ночей</th></tr>';
        foreach (['double', 'deluxe'] as $type) {
            [$name, , , $packages] = self::ROOMS[$type];
            $pp = $packages['traditional'][0];
            $h .= '<tr>' . self::cell(e($name), false)
                . self::cell('<span dir="ltr">' . self::usd($pp * 2 * 7 * 0.95) . '</span>')
                . self::cell('<span dir="ltr">' . self::usd($pp * 2 * 14 * 0.90) . '</span>') . '</tr>';
        }
        $h .= '</table>'
            . '<p dir="ltr">Цены с учётом скидки за длительное проживание. При бронировании за месяц стоимость снижается ещё на 5%.</p>'
            . '<p dir="ltr">Без предоплаты. Виза для граждан СНГ не нужна. С 2026 года в Грузии обязательна медицинская страховка.</p>';

        return $h;
    }
};
