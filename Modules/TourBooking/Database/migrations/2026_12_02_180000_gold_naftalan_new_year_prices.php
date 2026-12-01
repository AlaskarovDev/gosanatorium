<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;

/**
 * Gold Naftalan — New Year price (from the sanatorium, 02.12.2026): nights 30.12.2026–02.01.2027,
 * per room per night with treatment: 1 guest 200 AZN, 2 guests 350 AZN (Standard room).
 * Other rooms / guest counts have no New Year price → «price on request» for these nights (no guessing).
 * Seasons are picked by start date, so the «1+1» season (01.12–10.03) is split around the New Year nights:
 * 01.12–29.12, New Year 30.12–02.01, 03.01–10.03 (same «1+1» prices copied).
 */
return new class extends Migration
{
    private const SLUG = 'gold-naftalan-hotel-spa-2026';

    private const RATE = 1.70;

    private const NY = [1 => 200, 2 => 350];

    public function up(): void
    {
        if (! Schema::hasTable('seasons') || ! Schema::hasColumn('seasons', 'service_id') || ! RoomPricing::tableReady()) {
            return;
        }
        $service = Service::query()->where('slug', self::SLUG)->first()
            ?: Service::query()->where('slug', 'like', '%gold-naftalan%')->where('slug', 'not like', '%skidka%')->first();
        if (! $service) {
            return;
        }
        $promo = Season::query()->where('service_id', $service->id)
            ->where('start_date', '2026-12-01')->where('end_date', '2027-03-10')->first();
        if (! $promo) {
            return;
        }

        DB::transaction(function () use ($service, $promo) {
            $ny = Season::query()->firstOrCreate(
                ['service_id' => $service->id, 'start_date' => '2026-12-30', 'end_date' => '2027-01-02'],
                ['name' => 'Gold Naftalan: Новый год (30.12–02.01)', 'percentage' => 0, 'color' => '#f59e0b', 'status' => true],
            );
            $promo2 = Season::query()->firstOrCreate(
                ['service_id' => $service->id, 'start_date' => '2027-01-03', 'end_date' => '2027-03-10'],
                ['name' => 'Gold Naftalan: акция 1+1 (03.01–10.03.2027)', 'percentage' => 0, 'color' => '#ef4444', 'status' => true],
            );
            $promo->update(['end_date' => '2026-12-29', 'name' => 'Gold Naftalan: акция 1+1 (01.12–29.12.2026)']);

            foreach (ServiceRoom::query()->where('service_id', $service->id)->with('occupancyPrices')->get() as $room) {
                // copy «1+1» prices to the second part of the promotion
                $row = [];
                foreach ($room->occupancyPrices->where('season_id', $promo->id) as $p) {
                    $row[(int) $p->adults] = (float) $p->price;
                }
                if ($row !== []) {
                    RoomPricing::syncGrid($room, [$promo2->id => $row]);
                }

                $n = mb_strtolower((string) ($room->getAttributes()['name'] ?? ''));
                if (str_contains($n, 'standard') || str_contains($n, 'стандарт')) {
                    $nyRow = [];
                    for ($a = 0; $a <= 6; $a++) {
                        $nyRow[$a] = isset(self::NY[$a]) ? (float) round(self::NY[$a] / self::RATE) : '';
                    }
                    RoomPricing::syncGrid($room, [$ny->id => $nyRow]);
                }
            }

            $this->addNote($service->id);
        });
        FromPrice::flush();
    }

    public function down(): void
    {
        // Seasons and prices stay (edited in admin).
    }

    private function addNote(int $serviceId): void
    {
        $note = '<p class="gs-gold-newyear-2027"><strong>🎄 Новый год (ночи 30 декабря – 2 января):</strong> '
            . 'Стандарт — 1 гость $' . (int) round(200 / self::RATE) . ', 2 гостя $' . (int) round(350 / self::RATE)
            . ' за номер за ночь (с лечением). Цены на другие номера в эти даты — по запросу.</p>';
        foreach (['short_description', 'description'] as $column) {
            if (! Schema::hasColumn('service_translations', $column)) {
                continue;
            }
            foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', $column]) as $tr) {
                $html = (string) $tr->{$column};
                if (! str_contains($html, 'gs-gold-prices-2027') || str_contains($html, 'gs-gold-newyear-2027')) {
                    continue;
                }
                $pos = mb_strpos($html, '</table></div>', mb_strpos($html, 'gs-gold-prices-2027'));
                if ($pos === false) {
                    continue;
                }
                $pos += mb_strlen('</table></div>');
                DB::table('service_translations')->where('id', $tr->id)
                    ->update([$column => mb_substr($html, 0, $pos) . $note . mb_substr($html, $pos)]);
            }
        }
    }
};
