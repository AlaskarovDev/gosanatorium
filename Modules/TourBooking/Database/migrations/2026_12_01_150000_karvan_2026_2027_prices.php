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
 * Karvan Hotel Naftalan — price list 2026–2027 (one price for the whole year, no seasons).
 * Prices come in AZN and are stored in USD at 1 USD = 1.70 AZN, rounded to whole dollars.
 * Only the categories the site already has are updated:
 *  - Standard Double/Twin: 1 guest 95, 2 guests 150; 3 guests 225 (the hotel's «Standard Triple Room» price).
 *  - Deluxe: 1 guest 105, 2 guests 160.
 *  - Karvan Suite: 2 guests 300 (the list has no single price, so 1 guest is not sold).
 * Economy, Cottage, Comfort and Family rooms from the list are not on the site and are not created.
 * The prices apply to nights from 01.12.2026 to 31.12.2027 (own season of the hotel); the child price is kept.
 */
return new class extends Migration
{
    private const SLUG = 'karvan-hotel-naftalan-2026';

    private const RATE = 1.70;

    /** AZN per room per night: [name in the table, [adults => price]]. */
    private const PRICES = [
        'standard' => ['Двухместный Стандарт', [1 => 95, 2 => 150, 3 => 225]],
        'deluxe'   => ['Двухместный Делюкс',   [1 => 105, 2 => 160]],
        'suite'    => ['Karvan Suite',          [2 => 300]],
    ];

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

            // Common seasons stop applying to Karvan: every room keeps a base row (copied from the common
            // season of mid-December 2026 when missing) for nights outside the own season.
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
                $payload = [RoomPricing::BASE => $base];

                $row = [];
                for ($a = 1; $a <= RoomOccupancyPrice::MAX_ADULTS; $a++) {
                    $azn = self::PRICES[$type][1][$a] ?? null;
                    $row[$a] = $azn === null ? '' : self::usd($azn);
                }
                $row[RoomPricing::CHILD] = $base[RoomPricing::CHILD] ?? '';
                $payload[$season->id] = $row;

                RoomPricing::syncGrid($room, $payload);
            }

            $this->replaceDescriptionTable($service->id);
        });

        FromPrice::flush();
    }

    public function down(): void
    {
        // The season and prices stay (they are edited in admin); nothing to roll back automatically.
    }

    public static function usd(int|float $azn): float
    {
        return (float) round($azn / self::RATE);
    }

    public static function typeOf(string $name): ?string
    {
        $n = mb_strtolower($name);

        return match (true) {
            str_contains($n, 'deluxe') || str_contains($n, 'делюкс')                                  => 'deluxe',
            str_contains($n, 'suite') || str_contains($n, 'сьют') || str_contains($n, 'люкс')         => 'suite',
            str_contains($n, 'standard') || str_contains($n, 'стандарт')                              => 'standard',
            default => null,
        };
    }

    /** Replaces the old «Цены — …» heading … </table> block with the 2026–2027 one (plain string functions). */
    private function replaceDescriptionTable(int $serviceId): void
    {
        if (! Schema::hasTable('service_translations')) {
            return;
        }
        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', 'description']) as $tr) {
            $html = (string) $tr->description;
            if (str_contains($html, 'Цены 2026–2027 — Karvan')) {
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
            Storage::disk('local')->put('backups/karvan-description-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
            DB::table('service_translations')->where('id', $tr->id)
                ->update(['description' => substr($html, 0, $start) . self::tableHtml() . substr($html, $end)]);
        }
    }

    public static function tableHtml(): string
    {
        $td = 'style="text-align:center;padding:6px 10px;white-space:nowrap"';
        $tl = 'style="text-align:left;padding:6px 10px"';
        $h = '<h3 class="mt-3">Цены 2026–2027 — Karvan Hotel 4★ Нафталан</h3>'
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
