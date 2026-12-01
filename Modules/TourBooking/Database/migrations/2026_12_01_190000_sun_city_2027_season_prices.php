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
 * Sun City Hotel & Spa Naftalan — 2027 «Medical Weekly Rates» (treatment + full board), per room per night.
 * Only the price list with treatment is used (the one without treatment is not sold on the site).
 * Prices come in AZN and are stored in USD at 1 USD = 1.70 AZN, rounded to cents.
 *  - Mid season: 1 January – 31 May and 1 November – 31 December 2027; high season: 1 June – 31 October 2027.
 *  - Triple: one price for the room (1–3 guests), 310 AZN in both seasons.
 *  - Extra guest 12+ (treatment, extra bed, F/B): +75 AZN per night; child 7–11 with treatment: 55 AZN.
 * Nights before 2027 keep the current price. The old description table («Цены — Sun City …»,
 * in description and/or short_description) is replaced by the 2027 one (old HTML saved to storage/app/backups/).
 */
return new class extends Migration
{
    private const RATE = 1.70;

    /** AZN per room per night with treatment + F/B: [name, [single, double] mid, [single, double] high]. */
    private const PRICES = [
        'superior' => ['Superior (23 м²)',       [133, 220], [157, 251]],
        'deluxe'   => ['Deluxe Queen (25 м²)',   [146, 232], [165, 272]],
        'triple'   => ['Трёхместный (27 м²)',    [310, 310], [310, 310]],
        'family'   => ['Семейный люкс (50 м²)',  [212, 331], [257, 392]],
    ];

    private const EXTRA_MED = 75;
    private const CHILD_MED = 55;

    public function up(): void
    {
        if (! Schema::hasTable('seasons') || ! Schema::hasColumn('seasons', 'service_id') || ! RoomPricing::tableReady()) {
            return;
        }
        $service = Service::query()->where('slug', 'sun-city-hotel-spa-naftalan-lechenie-2026')->first()
            ?: Service::query()->where('slug', 'like', '%sun-city%')->where('slug', 'not like', '%skidka%')->first();
        if (! $service) {
            return;
        }

        DB::transaction(function () use ($service) {
            $seasons = [];
            foreach ([
                ['lowa', 'Sun City: Средний сезон (янв – май 2027)',  '2027-01-01', '2027-05-31', '#60a5fa'],
                ['high', 'Sun City: Высокий сезон (июн – окт 2027)',  '2027-06-01', '2027-10-31', '#f59e0b'],
                ['lowb', 'Sun City: Средний сезон (ноя – дек 2027)',  '2027-11-01', '2027-12-31', '#60a5fa'],
            ] as [$key, $name, $from, $to, $color]) {
                $seasons[$key] = Season::query()->firstOrCreate(
                    ['service_id' => $service->id, 'start_date' => $from, 'end_date' => $to],
                    ['name' => $name, 'percentage' => 0, 'color' => $color, 'status' => true],
                );
            }

            // Common seasons stop applying to this sanatorium: keep a base row for nights outside these dates
            // (copied from the common season of mid-December 2026 when missing).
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
                [, $mid, $high] = self::PRICES[$type];
                foreach (['lowa' => $mid, 'high' => $high, 'lowb' => $mid] as $key => [$single, $double]) {
                    $row = [1 => self::usd($single), 2 => self::usd($double), 0 => self::usd(self::CHILD_MED)];
                    for ($a = 3; $a <= RoomOccupancyPrice::MAX_ADULTS; $a++) {
                        if ($a > $maxGuests) {
                            $row[$a] = '';
                        } elseif ($type === 'triple') {
                            $row[$a] = self::usd($double + max(0, $a - 3) * self::EXTRA_MED);
                        } else {
                            $row[$a] = self::usd($double + ($a - 2) * self::EXTRA_MED);
                        }
                    }
                    $payload[$seasons[$key]->id] = $row;
                }
                RoomPricing::syncGrid($room, $payload);
            }

            $this->replaceDescriptionTables($service->id);
        });

        FromPrice::flush();
    }

    public function down(): void
    {
        // Seasons and prices stay (they are edited in admin); nothing to roll back automatically.
    }

    public static function usd(int|float $azn): float
    {
        return round($azn / self::RATE, 2);
    }

    public static function typeOf(string $name): ?string
    {
        $n = mb_strtolower($name);

        return match (true) {
            str_contains($n, 'трехмест') || str_contains($n, 'трёхмест') || str_contains($n, 'triple') => 'triple',
            str_contains($n, 'семейн') || str_contains($n, 'family')                                   => 'family',
            str_contains($n, 'deluxe') || str_contains($n, 'делюкс')                                   => 'deluxe',
            str_contains($n, 'супериор') || str_contains($n, 'superior')                               => 'superior',
            default => null,
        };
    }

    /** Replaces the old «Цены — Sun City …» heading … </table> block (description and short_description). */
    private function replaceDescriptionTables(int $serviceId): void
    {
        if (! Schema::hasTable('service_translations')) {
            return;
        }
        $columns = ['description'];
        if (Schema::hasColumn('service_translations', 'short_description')) {
            $columns[] = 'short_description';
        }
        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(array_merge(['id', 'locale'], $columns)) as $tr) {
            foreach ($columns as $column) {
                $html = (string) $tr->{$column};
                if ($html === '' || str_contains($html, 'Цены 2027 — Sun City')) {
                    continue;
                }
                $marker = false;
                foreach (['Цены — Sun City', 'Цены &mdash; Sun City', 'Цены&nbsp;&mdash; Sun City', 'Цены&nbsp;— Sun City'] as $needle) {
                    if (($marker = strpos($html, $needle)) !== false) {
                        break;
                    }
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
                Storage::disk('local')->put('backups/sun-city-' . $column . '-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
                DB::table('service_translations')->where('id', $tr->id)
                    ->update([$column => substr($html, 0, $start) . self::tableHtml() . substr($html, $end)]);
            }
        }
    }

    public static function tableHtml(): string
    {
        $td = 'style="text-align:center;padding:6px 10px;white-space:nowrap"';
        $tl = 'style="text-align:left;padding:6px 10px"';
        $h = '<h3>Цены 2027 — Sun City Hotel &amp; SPA 4★ Нафталан</h3>'
            . '<p>Цена за номер за ночь, с лечением и полным пансионом (3-разовое питание). НДС включён.</p>'
            . '<div style="overflow-x:auto"><table class="gs-price-table" style="width:100%;border-collapse:collapse">'
            . '<tr><th rowspan="2" ' . $tl . '>Категория номера</th>'
            . '<th colspan="2" ' . $td . '>Средний сезон<br><small>ноябрь – май</small></th>'
            . '<th colspan="2" ' . $td . '>Высокий сезон<br><small>июнь – октябрь</small></th></tr>'
            . '<tr><th ' . $td . '>1 человек</th><th ' . $td . '>2 человека</th>'
            . '<th ' . $td . '>1 человек</th><th ' . $td . '>2 человека</th></tr>';
        foreach (self::PRICES as $type => [$name, $mid, $high]) {
            $h .= '<tr><td ' . $tl . '>' . e($name) . '</td>';
            if ($type === 'triple') {
                $h .= '<td colspan="2" ' . $td . '>' . self::cell($mid[1]) . ' <small>(до 3 человек)</small></td>'
                    . '<td colspan="2" ' . $td . '>' . self::cell($high[1]) . ' <small>(до 3 человек)</small></td>';
            } else {
                foreach ([$mid[0], $mid[1], $high[0], $high[1]] as $azn) {
                    $h .= '<td ' . $td . '>' . self::cell($azn) . '</td>';
                }
            }
            $h .= '</tr>';
        }
        $h .= '</table></div>'
            . '<p><strong>Дети и дополнительное место (за ночь):</strong></p><ul>'
            . '<li>0–6 лет: первый ребёнок бесплатно, второй — ' . self::cell(25) . '</li>'
            . '<li>7–11 лет: ' . self::cell(self::CHILD_MED) . ' с лечением (без дополнительной кровати)</li>'
            . '<li>12+ лет: ' . self::cell(self::EXTRA_MED) . ' с лечением, дополнительной кроватью и полным пансионом</li>'
            . '</ul>'
            . '<p>В праздничные и особые дни цены могут отличаться.</p>';

        return $h;
    }

    private static function cell(int|float $azn): string
    {
        return '<span dir="ltr">$' . number_format(self::usd($azn), 2, '.', '') . '</span>';
    }
};
