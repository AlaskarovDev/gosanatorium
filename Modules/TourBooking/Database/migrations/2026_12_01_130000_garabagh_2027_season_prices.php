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
 * Garabagh Resort & SPA — 2027 price list (Standard Therapeutic Package, FB + Medical, min 7 nights).
 * Prices come in AZN and are stored in USD at 1 USD = 1.70 AZN, rounded to whole dollars.
 *  - Season 1: January–April and December 2027; Season 2: May–November 2027 (own seasons of the sanatorium).
 *  - 3rd/4th guest from 12 y/o with extra bed and treatment: +140 AZN per night.
 *  - Child 6–11 with extra bed and treatment: 110 AZN per night (the «1 ребёнок» column).
 * Nights before 2027 keep the current base price. The old description table («Низкий сезон ноябрь – апрель»)
 * is replaced by the 2027 one (old HTML is saved to storage/app/backups/).
 */
return new class extends Migration
{
    private const SLUG = 'garabagh-resort-spa-naftalan-2026';

    private const RATE = 1.70;

    /** AZN per room per night: [single, double] for season 1 and season 2. */
    private const PRICES = [
        'deluxe'    => ['Deluxe King/Twin',             [225, 350], [265, 390]],
        'grand'     => ['Grand Deluxe King/Twin',       [240, 365], [280, 405]],
        'junior'    => ['Junior Suite King/Twin',       [280, 405], [320, 445]],
        'executive' => ['Executive Suite (2 комнаты)',  [335, 460], [375, 500]],
    ];

    private const EXTRA_ADULT_MED = 140;
    private const EXTRA_ADULT_NOMED = 110;
    private const CHILD_MED = 110;
    private const CHILD_NOMED = 70;
    private const CHILD_SMALL_2ND = 30;
    private const INSURANCE = 2;

    public function up(): void
    {
        if (! Schema::hasTable('seasons') || ! Schema::hasColumn('seasons', 'service_id') || ! RoomPricing::tableReady()) {
            return;
        }
        $service = Service::query()->where('slug', self::SLUG)->first();
        if (! $service) {
            return;
        }

        DB::transaction(function () use ($service) {
            $seasons = [];
            foreach ([
                ['s1a', 'Garabagh: Сезон 1 (янв–апр 2027)', '2027-01-01', '2027-04-30', '#60a5fa'],
                ['s2',  'Garabagh: Сезон 2 (май–ноя 2027)', '2027-05-01', '2027-11-30', '#f59e0b'],
                ['s1b', 'Garabagh: Сезон 1 (дек 2027)',     '2027-12-01', '2027-12-31', '#60a5fa'],
            ] as [$key, $name, $from, $to, $color]) {
                $seasons[$key] = Season::query()->firstOrCreate(
                    ['service_id' => $service->id, 'start_date' => $from, 'end_date' => $to],
                    ['name' => $name, 'percentage' => 0, 'color' => $color, 'status' => true],
                );
            }

            // Common seasons stop applying to Garabagh: keep the price of nights before 2027 by making sure
            // every room has a base row (copied from the common season of mid-December 2026 when missing).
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

                $maxGuests = max(2, min(RoomOccupancyPrice::MAX_ADULTS, (int) ($room->max_guests ?: 2)));
                [, $s1, $s2] = self::PRICES[$type];
                foreach (['s1a' => $s1, 's2' => $s2, 's1b' => $s1] as $key => [$single, $double]) {
                    $row = [1 => self::usd($single), 2 => self::usd($double), 0 => self::usd(self::CHILD_MED)];
                    for ($a = 3; $a <= RoomOccupancyPrice::MAX_ADULTS; $a++) {
                        $row[$a] = $a <= $maxGuests ? self::usd($double + ($a - 2) * self::EXTRA_ADULT_MED) : '';
                    }
                    $payload[$seasons[$key]->id] = $row;
                }
                RoomPricing::syncGrid($room, $payload);
            }

            if (Schema::hasColumn('services', 'min_stay_nights')) {
                DB::table('services')->where('id', $service->id)->update(['min_stay_nights' => 7]);
            }

            $this->replaceDescriptionTable($service->id);
        });

        FromPrice::flush();
    }

    public function down(): void
    {
        // Seasons and prices stay (they are edited in admin); nothing to roll back automatically.
    }

    public static function usd(int|float $azn): float
    {
        return (float) round($azn / self::RATE);
    }

    public static function typeOf(string $name): ?string
    {
        $n = mb_strtolower($name);

        return match (true) {
            str_contains($n, 'grand') || str_contains($n, 'гранд')                                   => 'grand',
            str_contains($n, 'junior') || str_contains($n, 'джуниор')                               => 'junior',
            str_contains($n, 'executive') || str_contains($n, 'экзекьютив') || str_contains($n, 'сьют') || str_contains($n, 'suite') => 'executive',
            str_contains($n, 'deluxe') || str_contains($n, 'делюкс')                                => 'deluxe',
            default => null,
        };
    }

    /** Replaces heading … </table> of the old price table with the 2027 block (plain string functions, no regex). */
    private function replaceDescriptionTable(int $serviceId): void
    {
        if (! Schema::hasTable('service_translations')) {
            return;
        }
        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', 'description']) as $tr) {
            $html = (string) $tr->description;
            $marker = strpos($html, 'Низкий сезон ноя');
            if ($marker === false) {
                continue;
            }
            $before = substr($html, 0, $marker);
            $table = strrpos($before, '<table');
            $end = strpos($html, '</table>', $marker);
            if ($table === false || $end === false) {
                continue;
            }
            $heading = strrpos(substr($html, 0, $table), '<h');
            $start = ($heading !== false && $table - $heading < 400) ? $heading : $table;
            // The old «Цены — Garabagh …» h3 sits right above the «за ночь / 2 человека» h4: replace it too.
            $h3 = strrpos(substr($html, 0, $start), '<h3');
            if ($h3 !== false && $start - $h3 < 400 && str_contains(substr($html, $h3, $start - $h3), 'Цены')) {
                $start = $h3;
            }
            $end += strlen('</table>');
            Storage::disk('local')->put('backups/garabagh-description-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
            DB::table('service_translations')->where('id', $tr->id)
                ->update(['description' => substr($html, 0, $start) . self::tableHtml() . substr($html, $end)]);
        }
    }

    public static function tableHtml(): string
    {
        $td = 'style="text-align:center;padding:6px 10px;white-space:nowrap"';
        $tl = 'style="text-align:left;padding:6px 10px"';
        $h = '<h3 class="mt-3">Цены 2027 — Garabagh Resort &amp; SPA 5★ Нафталан</h3>'
            . '<p>Лечебный пакет Standard Therapeutic: проживание, 3-разовое питание и лечение. Цена за номер за ночь, минимум 7 ночей.</p>'
            . '<div style="overflow-x:auto"><table class="gs-price-table" style="width:100%;border-collapse:collapse">'
            . '<tr><th rowspan="2" ' . $tl . '>Категория номера</th>'
            . '<th colspan="2" ' . $td . '>Сезон 1<br><small>январь–апрель, декабрь 2027</small></th>'
            . '<th colspan="2" ' . $td . '>Сезон 2<br><small>май–ноябрь 2027</small></th></tr>'
            . '<tr><th ' . $td . '>1 гость</th><th ' . $td . '>2 гостя</th><th ' . $td . '>1 гость</th><th ' . $td . '>2 гостя</th></tr>';
        foreach (self::PRICES as [$name, $s1, $s2]) {
            $h .= '<tr><td ' . $tl . '>' . e($name) . '</td>';
            foreach ([$s1[0], $s1[1], $s2[0], $s2[1]] as $azn) {
                $h .= '<td ' . $td . '>$' . (int) self::usd($azn) . '</td>';
            }
            $h .= '</tr>';
        }
        $h .= '</table></div>'
            . '<p><strong>Дети и дополнительные гости (доп. кровать, за ночь):</strong></p><ul>'
            . '<li>Дети до 5 лет: первый ребёнок бесплатно, второй — $' . (int) self::usd(self::CHILD_SMALL_2ND) . '</li>'
            . '<li>Дети 6–11 лет: $' . (int) self::usd(self::CHILD_NOMED) . ' без лечения, $' . (int) self::usd(self::CHILD_MED) . ' с лечением</li>'
            . '<li>С 12 лет и взрослые: $' . (int) self::usd(self::EXTRA_ADULT_NOMED) . ' без лечения, $' . (int) self::usd(self::EXTRA_ADULT_MED) . ' с лечением</li>'
            . '<li>Медицинская страховка: ≈$' . number_format(self::INSURANCE / self::RATE, 2) . ' с человека за ночь (2 AZN)</li>'
            . '</ul>';

        return $h;
    }
};
