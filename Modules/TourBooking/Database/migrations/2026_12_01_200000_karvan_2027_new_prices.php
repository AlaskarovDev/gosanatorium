<?php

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
 * Karvan Hotel Naftalan — new 2027 price list (replaces the prices of 2026_12_01_150000, same own season
 * 01.12.2026–31.12.2027, one price for the whole year). AZN → USD at 1.70, rounded to whole dollars.
 *  - Standard Double/Twin: 1 guest 110, 2 guests 180, 3 guests 265.
 *  - Deluxe: 1 guest 125, 2 guests 190.
 *  - Karvan Suite: 2 guests 355 (no single price in the list, 1 guest stays «on request»).
 * Economy, Cottage, Comfort and Family rooms from the list are not on the site and are not created.
 * The price table in description / short_description is replaced too (old HTML saved to storage/app/backups/).
 */
return new class extends Migration
{
    private const SLUG = 'karvan-hotel-naftalan-2026';

    private const RATE = 1.70;

    private const PRICES = [
        'standard' => ['Двухместный Стандарт', [1 => 110, 2 => 180, 3 => 265]],
        'deluxe'   => ['Двухместный Делюкс',   [1 => 125, 2 => 190]],
        'suite'    => ['Karvan Suite',          [2 => 355]],
    ];

    private const OLD_HEADING = '<h3 class="mt-3">Цены 2026–2027 — Karvan';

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
            $season = Season::query()->firstOrCreate(
                ['service_id' => $service->id, 'start_date' => '2026-12-01', 'end_date' => '2027-12-31'],
                ['name' => 'Karvan: Цены 2026–2027', 'percentage' => 0, 'color' => '#10b981', 'status' => true],
            );

            $rooms = ServiceRoom::query()->where('service_id', $service->id)->get();
            foreach ($rooms as $room) {
                $type = self::typeOf((string) ($room->getAttributes()['name'] ?? ''));
                if ($type === null) {
                    continue;
                }
                $row = [];
                for ($a = 1; $a <= RoomOccupancyPrice::MAX_ADULTS; $a++) {
                    $azn = self::PRICES[$type][1][$a] ?? null;
                    $row[$a] = $azn === null ? '' : self::usd($azn);
                }
                // child price of the season row is left as it is
                RoomPricing::syncGrid($room, [$season->id => $row]);
            }

            foreach (['description', 'short_description'] as $column) {
                if (Schema::hasColumn('service_translations', $column)) {
                    $this->replaceTable($service->id, $column);
                }
            }
        });

        FromPrice::flush();
    }

    public function down(): void
    {
        // Old prices are in 2026_12_01_150000; old HTML is in storage/app/backups/.
    }

    public static function usd(int|float $azn): float
    {
        return (float) round($azn / self::RATE);
    }

    public static function typeOf(string $name): ?string
    {
        $n = mb_strtolower($name);

        return match (true) {
            str_contains($n, 'deluxe') || str_contains($n, 'делюкс')                          => 'deluxe',
            str_contains($n, 'suite') || str_contains($n, 'сьют') || str_contains($n, 'люкс') => 'suite',
            str_contains($n, 'standard') || str_contains($n, 'стандарт')                      => 'standard',
            default => null,
        };
    }

    private function replaceTable(int $serviceId, string $column): void
    {
        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', $column]) as $tr) {
            $html = (string) $tr->{$column};
            if (str_contains($html, 'Цены 2027 — Karvan')) {
                continue;
            }
            $start = strpos($html, self::OLD_HEADING);
            if ($start === false) {
                continue;
            }
            $end = strpos($html, '</table></div>', $start);
            if ($end === false) {
                continue;
            }
            $end += strlen('</table></div>');
            Storage::disk('local')->put('backups/karvan-2027-' . $column . '-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
            DB::table('service_translations')->where('id', $tr->id)
                ->update([$column => substr($html, 0, $start) . self::tableHtml() . substr($html, $end)]);
        }
    }

    public static function tableHtml(): string
    {
        $td = 'style="text-align:center;padding:6px 10px;white-space:nowrap"';
        $tl = 'style="text-align:left;padding:6px 10px"';
        $h = '<h3 class="mt-3">Цены 2027 — Karvan Hotel 4★ Нафталан</h3>'
            . '<p>Цена за номер за ночь, с лечением и трёхразовым питанием. Одна цена на весь год.</p>'
            . '<div style="overflow-x:auto"><table class="gs-price-table" style="width:100%;border-collapse:collapse">'
            . '<tr><th ' . $tl . '>Категория номера</th><th ' . $td . '>1 гость</th><th ' . $td . '>2 гостя</th><th ' . $td . '>3 гостя</th></tr>';
        foreach (self::PRICES as [$name, $prices]) {
            $h .= '<tr><td ' . $tl . '>' . e($name) . '</td>';
            for ($a = 1; $a <= 3; $a++) {
                $h .= '<td ' . $td . '>' . (isset($prices[$a]) ? '$' . (int) self::usd($prices[$a]) : '—') . '</td>';
            }
            $h .= '</tr>';
        }
        $h .= '</table></div>';

        return $h;
    }
};
