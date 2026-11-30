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
 * Nafta Sanatorium — 2027 price list. Prices come in AZN and are stored in USD at 1 USD = 1.70 AZN,
 * rounded to whole dollars.
 *  - Low season: January–April and December 2027; high season: May–November 2027 (own seasons of the sanatorium).
 *  - Triple room: one price for the room (1–3 guests).
 *  - 3rd adult (18+) on an extra bed: +100 AZN per night; child 7–11 with treatment: 60 AZN (the «1 ребёнок» column).
 * Nights before 2027 keep the current base price. The old description table («Низкий сезон ноябрь – апрель»)
 * is replaced by the 2027 one (old HTML is saved to storage/app/backups/).
 */
return new class extends Migration
{
    private const SLUG = 'nafta-sanatoriy-naftalan-2026';

    private const RATE = 1.70;

    /** AZN per room per night: [single, double] for the low and the high season. Triple: same price for 1–3 guests. */
    private const PRICES = [
        'standard' => ['Стандарт DBL/TWN, 22 м²', [139, 229], [149, 239]],
        'junior'   => ['Джуниор Сьют, 30 м²',     [149, 236], [159, 269]],
        'deluxe'   => ['Делюкс, 42 м²',           [161, 249], [171, 279]],
        'triple'   => ['Трёхместный, 24 м²',      [285, 285], [343, 343]],
    ];

    /** AZN per night: [1 guest, 2 guests]. */
    private const PACKAGES = [
        'Detox'       => [178, 319],
        'Dermatology' => [189, 330],
        'Premium'     => [220, 369],
    ];

    private const EXTRA_ADULT = 100;
    private const CHILD_MED = 60;
    private const CHILD_NOMED = 40;
    private const TEEN_MED = 96;
    private const TEEN_NOMED = 75;
    private const CHILD_SMALL_2ND = 30;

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
                ['lowa', 'Nafta: Низкий сезон (янв–апр 2027)',   '2027-01-01', '2027-04-30', '#60a5fa'],
                ['high', 'Nafta: Высокий сезон (май–ноя 2027)', '2027-05-01', '2027-11-30', '#f59e0b'],
                ['lowb', 'Nafta: Низкий сезон (дек 2027)',      '2027-12-01', '2027-12-31', '#60a5fa'],
            ] as [$key, $name, $from, $to, $color]) {
                $seasons[$key] = Season::query()->firstOrCreate(
                    ['service_id' => $service->id, 'start_date' => $from, 'end_date' => $to],
                    ['name' => $name, 'percentage' => 0, 'color' => $color, 'status' => true],
                );
            }

            // Common seasons stop applying to Nafta: keep the price of nights before 2027 by making sure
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
                [, $low, $high] = self::PRICES[$type];
                foreach (['lowa' => $low, 'high' => $high, 'lowb' => $low] as $key => [$single, $double]) {
                    $row = [1 => self::usd($single), 2 => self::usd($double), 0 => self::usd(self::CHILD_MED)];
                    for ($a = 3; $a <= RoomOccupancyPrice::MAX_ADULTS; $a++) {
                        if ($a > $maxGuests) {
                            $row[$a] = '';
                        } elseif ($type === 'triple') {
                            $row[$a] = $a === 3 ? self::usd($double) : self::usd($double + ($a - 3) * self::EXTRA_ADULT);
                        } else {
                            $row[$a] = self::usd($double + ($a - 2) * self::EXTRA_ADULT);
                        }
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

    public static function usd(int|float $azn): float
    {
        return (float) round($azn / self::RATE);
    }

    public static function typeOf(string $name): ?string
    {
        $n = mb_strtolower($name);

        return match (true) {
            str_contains($n, 'трехмест') || str_contains($n, 'трёхмест') || str_contains($n, 'triple')      => 'triple',
            str_contains($n, 'junior') || str_contains($n, 'джуниор')                                     => 'junior',
            str_contains($n, 'deluxe') || str_contains($n, 'делюкс')                                      => 'deluxe',
            str_contains($n, 'standard') || str_contains($n, 'стандарт')                                  => 'standard',
            default => null,
        };
    }

    /** Replaces the old «Цены — …» heading … </table> block with the 2027 one (plain string functions, no regex). */
    private function replaceDescriptionTable(int $serviceId): void
    {
        if (! Schema::hasTable('service_translations')) {
            return;
        }
        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', 'description']) as $tr) {
            $html = (string) $tr->description;
            if (str_contains($html, 'Цены 2027 — Nafta')) {
                continue;
            }
            $marker = strpos($html, 'Низкий');
            if ($marker === false) {
                continue;
            }
            $table = strrpos(substr($html, 0, $marker), '<table');
            $end = strpos($html, '</table>', $marker);
            if ($table === false || $end === false) {
                continue;
            }
            $start = $table;
            $heading = strrpos(substr($html, 0, $table), '<h');
            if ($heading !== false && $table - $heading < 400) {
                $start = $heading;
            }
            $h3 = strrpos(substr($html, 0, $start), '<h3');
            if ($h3 !== false && $start - $h3 < 400 && str_contains(substr($html, $h3, $start - $h3), 'Цены')) {
                $start = $h3;
            }
            $end += strlen('</table>');
            Storage::disk('local')->put('backups/nafta-description-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
            DB::table('service_translations')->where('id', $tr->id)
                ->update(['description' => substr($html, 0, $start) . self::tableHtml() . substr($html, $end)]);
        }
    }

    public static function tableHtml(): string
    {
        $td = 'style="text-align:center;padding:6px 10px;white-space:nowrap"';
        $tl = 'style="text-align:left;padding:6px 10px"';
        $h = '<h3 class="mt-3">Цены 2027 — Nafta Sanatorium 4★ Нафталан</h3>'
            . '<p>Цена за номер за ночь. Трёхместный номер — одна цена за номер.</p>'
            . '<div style="overflow-x:auto"><table class="gs-price-table" style="width:100%;border-collapse:collapse">'
            . '<tr><th rowspan="2" ' . $tl . '>Категория номера</th>'
            . '<th colspan="2" ' . $td . '>Низкий сезон<br><small>январь–апрель, декабрь 2027</small></th>'
            . '<th colspan="2" ' . $td . '>Высокий сезон<br><small>май–ноябрь 2027</small></th></tr>'
            . '<tr><th ' . $td . '>1 гость</th><th ' . $td . '>2 гостя</th><th ' . $td . '>1 гость</th><th ' . $td . '>2 гостя</th></tr>';
        foreach (self::PRICES as $key => [$name, $low, $high]) {
            $h .= '<tr><td ' . $tl . '>' . e($name) . '</td>';
            if ($key === 'triple') {
                $h .= '<td colspan="2" ' . $td . '>$' . (int) self::usd($low[0]) . '</td><td colspan="2" ' . $td . '>$' . (int) self::usd($high[0]) . '</td>';
            } else {
                foreach ([$low[0], $low[1], $high[0], $high[1]] as $azn) {
                    $h .= '<td ' . $td . '>$' . (int) self::usd($azn) . '</td>';
                }
            }
            $h .= '</tr>';
        }
        $h .= '</table></div>'
            . '<p><strong>Медицинские пакеты:</strong></p>'
            . '<div style="overflow-x:auto"><table class="gs-price-table" style="width:100%;border-collapse:collapse">'
            . '<tr><th ' . $tl . '>Пакет</th><th ' . $td . '>1 гость</th><th ' . $td . '>2 гостя</th></tr>';
        foreach (self::PACKAGES as $name => [$one, $two]) {
            $h .= '<tr><td ' . $tl . '>' . e($name) . '</td><td ' . $td . '>$' . (int) self::usd($one) . '</td><td ' . $td . '>$' . (int) self::usd($two) . '</td></tr>';
        }
        $h .= '</table></div>'
            . '<p><strong>Дети и дополнительные гости (за ночь):</strong></p><ul>'
            . '<li>Дети 0–6 лет: первый ребёнок бесплатно, второй — $' . (int) self::usd(self::CHILD_SMALL_2ND) . '</li>'
            . '<li>Дети 7–11 лет: $' . (int) self::usd(self::CHILD_NOMED) . ' без лечения, $' . (int) self::usd(self::CHILD_MED) . ' с лечением</li>'
            . '<li>С 12 лет: $' . (int) self::usd(self::TEEN_NOMED) . ' без лечения, $' . (int) self::usd(self::TEEN_MED) . ' с лечением</li>'
            . '<li>С 18 лет: $' . (int) self::usd(self::EXTRA_ADULT) . '</li>'
            . '</ul>'
            . '<p><small>Праздничные даты (blackout): Новый год 25 декабря – 4 января, Новруз 19–26 марта.</small></p>';

        return $h;
    }
};
