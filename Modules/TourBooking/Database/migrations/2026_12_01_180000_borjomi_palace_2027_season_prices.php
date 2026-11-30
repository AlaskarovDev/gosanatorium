<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Models\RoomOccupancyPrice;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;

/**
 * Borjomi Palace & Spa — 2027 price list, full board (F/B) with the treatment package, 7+ nights, per room per night, USD.
 *  - Low season: 5 January – 31 May and 1 October – 25 December 2027; high season: 1 June – 30 September 2027.
 *  - The price list has no single-use price for the double rooms: one guest pays the room price.
 *  - Triple: one price for the room (1–3 guests). Extra bed F/B: adult +$50 / +$60, child 6–12 $25 / $30 (low / high).
 * Nights outside these dates keep the current base price. The old description table («Цены — Borjomi Palace …»
 * with the «Дополнительно» table) is replaced by the 2027 one (old HTML is saved to storage/app/backups/).
 */
return new class extends Migration
{
    private const SLUG = 'borjomi-palace-sanatoriy-2026';

    /** USD per room per night, F/B: [name, low, high]. B/B prices are shown in the description table only. */
    private const PRICES = [
        'single_econ' => ['Одноместный Эконом',                [90, 110]],
        'single_std'  => ['Одноместный Стандарт',              [105, 125]],
        'double_econ' => ['Двухместный Эконом',                [165, 185]],
        'double'      => ['Двухместный Стандарт',              [170, 210]],
        'balcony'     => ['Двухместный с балконом',            [180, 220]],
        'upgrade'     => ['Двухместный Улучшенный',            [190, 230]],
        'triple'      => ['Трехместный',                       [220, 260]],
        'family'      => ['Семейный',                          [190, 230]],
        'luxe'        => ['Люкс / Представительский Люкс',     [230, 270]],
        'romanov'     => ['Люкс «Романова»',                   [240, 280]],
    ];

    /** B/B (breakfast only) prices of the price list, for the description table: [low, high]. */
    private const PRICES_BB = [
        'single_econ' => [60, 80],
        'single_std'  => [75, 95],
        'double_econ' => [90, 125],
        'double'      => [100, 140],
        'balcony'     => [110, 150],
        'upgrade'     => [120, 160],
        'triple'      => [140, 180],
        'family'      => [120, 160],
        'luxe'        => [160, 200],
        'romanov'     => [170, 210],
    ];

    /** Extra bed, F/B: [low, high]. */
    private const EXTRA_ADULT = [50, 60];
    private const CHILD = [25, 30];

    public function up(): void
    {
        if (! Schema::hasTable('seasons') || ! Schema::hasColumn('seasons', 'service_id') || ! RoomPricing::tableReady()) {
            return;
        }
        $service = Service::query()->where('slug', self::SLUG)->first()
            ?: Service::query()->where('slug', 'like', '%borjomi-palace%')->where('slug', 'not like', '%skidka%')->first();
        if (! $service) {
            return;
        }

        DB::transaction(function () use ($service) {
            $seasons = [];
            foreach ([
                ['lowa', 'Borjomi Palace: Низкий сезон (5 янв – 31 мая 2027)', '2027-01-05', '2027-05-31', '#60a5fa'],
                ['high', 'Borjomi Palace: Высокий сезон (1 июн – 30 сен 2027)', '2027-06-01', '2027-09-30', '#f59e0b'],
                ['lowb', 'Borjomi Palace: Низкий сезон (1 окт – 25 дек 2027)', '2027-10-01', '2027-12-25', '#60a5fa'],
            ] as [$key, $name, $from, $to, $color]) {
                $seasons[$key] = Season::query()->firstOrCreate(
                    ['service_id' => $service->id, 'start_date' => $from, 'end_date' => $to],
                    ['name' => $name, 'percentage' => 0, 'color' => $color, 'status' => true],
                );
            }

            // Common seasons stop applying to this sanatorium: keep the price of nights outside these dates
            // by making sure every room has a base row (copied from the common season of mid-December 2026 when missing).
            $pricing = new RoomPricing(Season::query()->whereNull('service_id')->orderBy('start_date')->get());
            $dec2026 = $pricing->seasonForDate(Carbon::parse('2026-12-15'));

            $rooms = ServiceRoom::query()->where('service_id', $service->id)->with(RoomPricing::eagerLoads())->get();
            foreach ($rooms as $room) {
                $type = self::typeOf((string) ($room->getAttributes()['name'] ?? ''));
                if ($type === null) {
                    continue;
                }
                $grid = $pricing->grid($room);
                $base = $grid[RoomPricing::BASE] ?? [];
                if ($dec2026 && isset($grid[$dec2026->id])) {
                    $base += $grid[$dec2026->id];
                }
                $payload = [RoomPricing::BASE => []];
                foreach ($base as $adults => $price) {
                    $payload[RoomPricing::BASE][$adults] = $price;
                }

                $single = str_starts_with($type, 'single');
                $maxGuests = max($single ? 1 : 2, min(RoomOccupancyPrice::MAX_ADULTS, (int) ($room->max_guests ?: ($single ? 1 : 2))));
                [, $fb] = self::PRICES[$type];
                foreach (['lowa' => 0, 'high' => 1, 'lowb' => 0] as $key => $s) {
                    $price = $fb[$s];
                    $row = [0 => (float) self::CHILD[$s]];
                    for ($a = 1; $a <= RoomOccupancyPrice::MAX_ADULTS; $a++) {
                        $included = $type === 'triple' ? 3 : ($single ? 1 : 2);
                        $row[$a] = $a > $maxGuests ? '' : (float) ($price + max(0, $a - $included) * self::EXTRA_ADULT[$s]);
                    }
                    $payload[$seasons[$key]->id] = $row;
                }
                RoomPricing::syncGrid($room, $payload);
            }

            $this->replaceDescriptionTable($service->id);
        });

        FromPrice::flush();
    }

    public function down(): void
    {
        // Seasons and prices stay (they are edited in admin); nothing to roll back automatically.
    }

    public static function typeOf(string $name): ?string
    {
        $n = mb_strtolower($name);
        $single = str_contains($n, 'одномест') || str_contains($n, 'single');
        $econ = str_contains($n, 'эконом') || str_contains($n, 'econom');

        return match (true) {
            str_contains($n, 'романов') || str_contains($n, 'romanov')                                   => 'romanov',
            str_contains($n, 'люкс') || str_contains($n, 'luxe') || str_contains($n, 'executive')
                || str_contains($n, 'представит')                                                         => 'luxe',
            str_contains($n, 'трехмест') || str_contains($n, 'трёхмест') || str_contains($n, 'triple')   => 'triple',
            str_contains($n, 'семейн') || str_contains($n, 'family')                                     => 'family',
            $single                                                                                       => $econ ? 'single_econ' : 'single_std',
            str_contains($n, 'улучш') || str_contains($n, 'upgrade') || str_contains($n, 'superior')     => 'upgrade',
            str_contains($n, 'балкон') || str_contains($n, 'balcony')                                    => 'balcony',
            str_contains($n, 'двухмест') || str_contains($n, 'double') || str_contains($n, 'twin')       => $econ ? 'double_econ' : 'double',
            default => null,
        };
    }

    /** Replaces the old «Цены — Borjomi Palace …» heading … «Дополнительно» </table> block with the 2027 one. */
    private function replaceDescriptionTable(int $serviceId): void
    {
        if (! Schema::hasTable('service_translations')) {
            return;
        }
        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', 'description']) as $tr) {
            $html = (string) $tr->description;
            if (str_contains($html, 'Цены 2027 — Borjomi Palace')) {
                continue;
            }
            $marker = strpos($html, 'Цены — Borjomi Palace');
            if ($marker === false) {
                $marker = strpos($html, 'Цены &mdash; Borjomi Palace');
            }
            if ($marker === false) {
                continue;
            }
            $start = strrpos(substr($html, 0, $marker), '<h');
            $end = strpos($html, '</table>', $marker);
            if ($start === false || $end === false || $marker - $start > 400) {
                continue;
            }
            $end += strlen('</table>');
            // The «Дополнительно» table (balcony, extra bed, children) right after belongs to the old price list too.
            $extra = strpos($html, 'Дополнительно', $end);
            if ($extra !== false && $extra - $end < 300) {
                $extraEnd = strpos($html, '</table>', $extra);
                $nextHeading = strpos($html, '<h', $extra);
                if ($extraEnd !== false && ($nextHeading === false || $extraEnd < $nextHeading)) {
                    $end = $extraEnd + strlen('</table>');
                }
            }
            Storage::disk('local')->put('backups/borjomi-palace-description-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
            DB::table('service_translations')->where('id', $tr->id)
                ->update(['description' => substr($html, 0, $start) . self::tableHtml() . substr($html, $end)]);
        }
    }

    public static function tableHtml(): string
    {
        $td = 'style="text-align:center;padding:6px 10px;white-space:nowrap"';
        $tl = 'style="text-align:left;padding:6px 10px"';
        $h = '<h3 class="mt-3">Цены 2027 — Borjomi Palace &amp; Spa 4★</h3>'
            . '<p>Цена за номер за ночь, минимум 7 ночей. Полный пансион (F/B) — с лечебным пакетом в подарок; B/B — только завтрак. НДС включён.</p>'
            . '<div style="overflow-x:auto"><table class="gs-price-table" style="width:100%;border-collapse:collapse">'
            . '<tr><th rowspan="2" ' . $tl . '>Категория номера</th>'
            . '<th colspan="2" ' . $td . '>Низкий сезон<br><small>5 янв – 31 мая, 1 окт – 25 дек 2027</small></th>'
            . '<th colspan="2" ' . $td . '>Высокий сезон<br><small>1 июн – 30 сен 2027</small></th></tr>'
            . '<tr><th ' . $td . '>Полный пансион + лечение</th><th ' . $td . '>Завтрак</th>'
            . '<th ' . $td . '>Полный пансион + лечение</th><th ' . $td . '>Завтрак</th></tr>';
        foreach (self::PRICES as $type => [$name, $fb]) {
            $bb = self::PRICES_BB[$type];
            $h .= '<tr><td ' . $tl . '>' . e($name) . '</td>';
            foreach ([$fb[0], $bb[0], $fb[1], $bb[1]] as $usd) {
                $h .= '<td ' . $td . '>$' . $usd . '</td>';
            }
            $h .= '</tr>';
        }
        $h .= '</table></div>'
            . '<p><strong>Дополнительная кровать (за ночь, низкий / высокий сезон):</strong></p><ul>'
            . '<li>Взрослый: $' . self::EXTRA_ADULT[0] . ' / $' . self::EXTRA_ADULT[1] . ' (полный пансион), $25 / $30 (завтрак)</li>'
            . '<li>Дети 6–12 лет: $' . self::CHILD[0] . ' / $' . self::CHILD[1] . ' (полный пансион), $15 / $20 (завтрак)</li>'
            . '<li>Дети до 6 лет: первый ребёнок бесплатно, второй — $10 / $20</li>'
            . '<li>Обед или ужин отдельно: $20</li>'
            . '</ul>'
            . '<p>Раннее бронирование (минимум за 2 месяца) — скидка 10%, предоплата 30% в течение месяца. Бесплатная отмена — за месяц до заезда.</p>';

        return $h;
    }
};
