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
 * Lankaran Springs Wellness Resort — 2027 Standard therapeutic package (full board + medical), min. 7 nights.
 * Prices come in AZN and are stored in USD at 1 USD = 1.70 AZN, rounded to whole dollars.
 *  - Low season: 5 January – 11 June and 16 October – 30 December 2027; high season: 12 June – 15 October 2027.
 *  - 3rd guest 12+ on an extra bed with treatment: +130 AZN per night; child 6–11 (extra bed, no treatment): 70 AZN.
 * Nights outside these dates keep the current base price. The old description table («Цены — Lankaran …»)
 * is replaced by the 2027 one (old HTML is saved to storage/app/backups/).
 */
return new class extends Migration
{
    private const SLUG = 'lankaran-springs-wellness-resort-2026';

    private const RATE = 1.70;

    /** AZN per room per night: [single, double] for the low and the high season. */
    private const PRICES = [
        'std_balcony'  => ['Standard с балконом',   [250, 320], [320, 360]],
        'std_terrace'  => ['Standard с террасой',   [290, 360], [380, 420]],
        'sup_nobalc'   => ['Superior без балкона',  [290, 360], [360, 400]],
        'sup_balcony'  => ['Superior с балконом',   [330, 400], [400, 440]],
        'fam_balcony'  => ['Family с балконом',     [380, 450], [450, 490]],
        'fam_terrace'  => ['Family с террасой',     [370, 440], [490, 530]],
        'king'         => ['King Suite',            [500, 570], [600, 640]],
    ];

    private const EXTRA_MED = 130;
    private const EXTRA_NOMED = 105;
    private const CHILD = 70;
    private const CHILD_SMALL_2ND = 40;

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
                ['lowa', 'Lankaran: Низкий сезон (5 янв – 11 июн 2027)',  '2027-01-05', '2027-06-11', '#60a5fa'],
                ['high', 'Lankaran: Высокий сезон (12 июн – 15 окт 2027)', '2027-06-12', '2027-10-15', '#f59e0b'],
                ['lowb', 'Lankaran: Низкий сезон (16 окт – 30 дек 2027)', '2027-10-16', '2027-12-30', '#60a5fa'],
            ] as [$key, $name, $from, $to, $color]) {
                $seasons[$key] = Season::query()->firstOrCreate(
                    ['service_id' => $service->id, 'start_date' => $from, 'end_date' => $to],
                    ['name' => $name, 'percentage' => 0, 'color' => $color, 'status' => true],
                );
            }

            // Common seasons stop applying to this sanatorium: keep the price of nights before 2027 by making sure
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
                    $row = [1 => self::usd($single), 2 => self::usd($double), 0 => self::usd(self::CHILD)];
                    for ($a = 3; $a <= RoomOccupancyPrice::MAX_ADULTS; $a++) {
                        $row[$a] = $a > $maxGuests ? '' : self::usd($double + ($a - 2) * self::EXTRA_MED);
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
        $terrace = str_contains($n, 'террас') || str_contains($n, 'terrace');
        $noBalcony = str_contains($n, 'без балкон') || str_contains($n, 'without balcony');

        return match (true) {
            str_contains($n, 'королев') || str_contains($n, 'king')                         => 'king',
            str_contains($n, 'семейн') || str_contains($n, 'family')                        => $terrace ? 'fam_terrace' : 'fam_balcony',
            str_contains($n, 'супериор') || str_contains($n, 'superior')                    => $noBalcony ? 'sup_nobalc' : 'sup_balcony',
            str_contains($n, 'стандарт') || str_contains($n, 'standard')                    => $terrace ? 'std_terrace' : 'std_balcony',
            default => null,
        };
    }

    /** Replaces the old «Цены — Lankaran …» headings … </table> block with the 2027 one (plain string functions). */
    private function replaceDescriptionTable(int $serviceId): void
    {
        if (! Schema::hasTable('service_translations')) {
            return;
        }
        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', 'description']) as $tr) {
            $html = (string) $tr->description;
            if (str_contains($html, 'Цены 2027 — Lankaran')) {
                continue;
            }
            $marker = strpos($html, 'Цены — Lankaran');
            if ($marker === false) {
                continue;
            }
            $start = strrpos(substr($html, 0, $marker), '<h');
            $end = strpos($html, '</table>', $marker);
            if ($start === false || $end === false || $marker - $start > 400) {
                continue;
            }
            $end += strlen('</table>');
            Storage::disk('local')->put('backups/lankaran-description-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
            DB::table('service_translations')->where('id', $tr->id)
                ->update(['description' => substr($html, 0, $start) . self::tableHtml() . substr($html, $end)]);
        }
    }

    public static function tableHtml(): string
    {
        $td = 'style="text-align:center;padding:6px 10px;white-space:nowrap"';
        $tl = 'style="text-align:left;padding:6px 10px"';
        $h = '<h3 class="mt-3">Цены 2027 — Lankaran Springs Wellness Resort 5★</h3>'
            . '<p>Стандартный лечебный пакет (полный пансион + лечение), цена за номер за ночь. Минимум 7 ночей.</p>'
            . '<div style="overflow-x:auto"><table class="gs-price-table" style="width:100%;border-collapse:collapse">'
            . '<tr><th rowspan="2" ' . $tl . '>Категория номера</th>'
            . '<th colspan="2" ' . $td . '>Низкий сезон<br><small>5 янв – 11 июн, 16 окт – 30 дек 2027</small></th>'
            . '<th colspan="2" ' . $td . '>Высокий сезон<br><small>12 июн – 15 окт 2027</small></th></tr>'
            . '<tr><th ' . $td . '>1 гость</th><th ' . $td . '>2 гостя</th><th ' . $td . '>1 гость</th><th ' . $td . '>2 гостя</th></tr>';
        foreach (self::PRICES as [$name, $low, $high]) {
            $h .= '<tr><td ' . $tl . '>' . e($name) . '</td>';
            foreach ([$low[0], $low[1], $high[0], $high[1]] as $azn) {
                $h .= '<td ' . $td . '>$' . (int) self::usd($azn) . '</td>';
            }
            $h .= '</tr>';
        }
        $h .= '</table></div>'
            . '<p><strong>Дети и дополнительные гости (за ночь, на доп. кровати, полный пансион):</strong></p><ul>'
            . '<li>Дети 0–5 лет: первый ребёнок бесплатно, второй — $' . (int) self::usd(self::CHILD_SMALL_2ND) . '</li>'
            . '<li>Дети 6–11 лет: $' . (int) self::usd(self::CHILD) . ' (без лечения)</li>'
            . '<li>С 12 лет: $' . (int) self::usd(self::EXTRA_NOMED) . ' без лечения, $' . (int) self::usd(self::EXTRA_MED) . ' с лечением</li>'
            . '</ul>';

        return $h;
    }
};
