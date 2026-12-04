<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;

/**
 * Gold Naftalan «1+1» (sanatorium's text, 04.12.2026): «3 or 4 guests in one room — 78 AZN per guest».
 * The Suite (up to 4 guests) only had 1 and 2 guests in the grid, so 3 and 4 guests were «price on request».
 * Adds Suite 3 guests 234 AZN, 4 guests 312 AZN to both parts of the promotion (01.12–29.12 and 03.01–10.03).
 * New Year nights (30.12–02.01) stay as they are (only Standard has a New Year price). Existing cells are not overwritten.
 */
return new class extends Migration
{
    private const SLUG = 'gold-naftalan-hotel-spa-2026';

    private const RATE = 1.70;

    private const PER_GUEST = 78;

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
        $seasons = Season::query()->where('service_id', $service->id)
            ->where(fn ($q) => $q->where(fn ($w) => $w->where('start_date', '2026-12-01')->where('end_date', '2026-12-29'))
                ->orWhere(fn ($w) => $w->where('start_date', '2027-01-03')->where('end_date', '2027-03-10')))
            ->pluck('id')->all();
        if ($seasons === []) {
            return;
        }

        foreach (ServiceRoom::query()->where('service_id', $service->id)->with('occupancyPrices')->get() as $room) {
            $n = mb_strtolower((string) ($room->getAttributes()['name'] ?? ''));
            $isSuite = (str_contains($n, 'suite') || str_contains($n, 'сьют')) && ! str_contains($n, 'делюкс') && ! str_contains($n, 'deluxe');
            if (! $isSuite || (int) $room->max_guests < 3) {
                continue;
            }
            $payload = [];
            foreach ($seasons as $seasonId) {
                $has = $room->occupancyPrices->where('season_id', $seasonId)->pluck('adults')->map(fn ($a) => (int) $a)->all();
                $row = [];
                for ($a = 3; $a <= min(4, (int) $room->max_guests); $a++) {
                    if (! in_array($a, $has, true)) {
                        $row[$a] = (float) round($a * self::PER_GUEST / self::RATE);
                    }
                }
                if ($row !== []) {
                    $payload[$seasonId] = $row;
                }
            }
            if ($payload !== []) {
                RoomPricing::syncGrid($room, $payload);
            }
        }
        FromPrice::flush();
    }

    public function down(): void
    {
        // Prices stay (edited in admin).
    }
};
