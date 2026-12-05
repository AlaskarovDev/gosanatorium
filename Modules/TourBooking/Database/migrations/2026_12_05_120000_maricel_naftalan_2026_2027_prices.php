<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Models\RoomStayTier;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;

/**
 * Maricel Naftalan Center (Baku) — price list 2026–2027 (room, 3 meals, treatment), per room per night.
 * AZN → USD at 1.70, rounded to whole dollars. Length of stay of the whole booking: 3–5, 7–10, 11+ nights
 * (6 nights and 1–2 nights are not in the list → «price on request»).
 *  - 01.11.2026–30.04.2027 (Nov–Dec 2026, Jan–Apr 2027)
 *  - 01.05.2027–31.10.2027 (May–Oct 2027)
 * Adults only in the booking tiers (1, 2, 3 adults, 4 = «3 adults + extra bed»); child prices depend on the age
 * group (0–3.99 / 4–11.99) and are shown in the description table, the manager confirms them.
 * Only the price-list terms apply: room, date and stay discounts and free-night offers of Maricel are switched off.
 * «от» = cheapest 1-guest price (11+ nights). Old values → storage/app/backups/.
 */
return new class extends Migration
{
    private const RATE = 1.70;

    private const BACKUP = 'backups/maricel-2026-2027-prices.json';

    /** [nights min, max] of the price list columns. */
    private const STAYS = [[3, 5], [7, 10], [11, null]];

    /** AZN per room per night: season => adults => [3–5, 7–10, 11+]. */
    public const PRICES = [
        'winter' => [1 => [235, 210, 200], 2 => [300, 250, 220], 3 => [450, 375, 330], 4 => [560, 460, 440]],
        'summer' => [1 => [235, 230, 210], 2 => [300, 270, 250], 3 => [450, 405, 375], 4 => [560, 500, 460]],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('seasons') || ! Schema::hasColumn('seasons', 'service_id')
            || ! RoomPricing::tableReady() || ! RoomPricing::stayReady()) {
            return;
        }
        $service = Service::query()->where('slug', 'like', '%maricel%')->where('slug', 'not like', '%skidka%')->orderBy('id')->first();
        if (! $service) {
            return;
        }

        $backup = ['service_id' => $service->id, 'rooms' => [], 'tiers' => [], 'date_discounts' => [], 'stay_discounts' => [], 'free_nights' => []];

        DB::transaction(function () use ($service, &$backup) {
            $seasons = [
                'winter' => Season::query()->firstOrCreate(
                    ['service_id' => $service->id, 'start_date' => '2026-11-01', 'end_date' => '2027-04-30'],
                    ['name' => 'Maricel: ноябрь 2026 – апрель 2027', 'percentage' => 0, 'color' => '#3b82f6', 'status' => true],
                ),
                'summer' => Season::query()->firstOrCreate(
                    ['service_id' => $service->id, 'start_date' => '2027-05-01', 'end_date' => '2027-10-31'],
                    ['name' => 'Maricel: май – октябрь 2027', 'percentage' => 0, 'color' => '#f59e0b', 'status' => true],
                ),
            ];
            $seasonIds = array_map(fn ($s) => $s->id, $seasons);

            foreach (ServiceRoom::query()->where('service_id', $service->id)->get() as $room) {
                $maxAdults = max(1, min(4, (int) ($room->max_guests ?: 1)));

                $backup['tiers'][$room->id] = RoomStayTier::query()->where('room_id', $room->id)
                    ->whereIn('season_id', $seasonIds)->get(['season_id', 'adults', 'min_nights', 'max_nights', 'price'])->toArray();
                RoomStayTier::query()->where('room_id', $room->id)->whereIn('season_id', $seasonIds)->delete();

                $grid = [];
                foreach ($seasons as $key => $season) {
                    $row = [];
                    for ($a = 1; $a <= 4; $a++) {
                        $prices = self::PRICES[$key][$a];
                        // Grid row (room card, «от»): the 11+ nights price; the booking uses the tiers below.
                        $row[$a] = $a <= $maxAdults ? self::usd($prices[2]) : '';
                        if ($a > $maxAdults) {
                            continue;
                        }
                        foreach (self::STAYS as $i => [$min, $max]) {
                            RoomStayTier::create([
                                'room_id' => $room->id, 'season_id' => $season->id, 'adults' => $a,
                                'min_nights' => $min, 'max_nights' => $max, 'price' => self::usd($prices[$i]),
                            ]);
                        }
                    }
                    $grid[$season->id] = $row;
                }
                RoomPricing::syncGrid($room, $grid);

                if ($room->discount_price && (float) $room->discount_price > 0) {
                    $backup['rooms'][] = ['id' => $room->id, 'discount_price' => $room->getRawOriginal('discount_price')];
                    DB::table('service_rooms')->where('id', $room->id)->update(['discount_price' => null]);
                }
            }

            foreach (['service_date_discounts' => 'date_discounts', 'service_stay_discounts' => 'stay_discounts', 'service_free_night_offers' => 'free_nights'] as $table => $key) {
                if (! Schema::hasTable($table)) {
                    continue;
                }
                $ids = DB::table($table)->where('service_id', $service->id)->where('status', true)->pluck('id')->all();
                $backup[$key] = $ids;
                if ($ids !== []) {
                    DB::table($table)->whereIn('id', $ids)->update(['status' => false]);
                }
            }

            if (Schema::hasColumn('services', 'min_stay_nights')) {
                $backup['min_stay_nights'] = DB::table('services')->where('id', $service->id)->value('min_stay_nights');
                DB::table('services')->where('id', $service->id)->update(['min_stay_nights' => 3]);
            }
        });

        FromPrice::flush();
        $service->refresh();
        $min = FromPrice::roomMin($service);
        if ($min !== null && $min > 0) {
            $backup['service'] = [
                'price_per_person' => $service->getRawOriginal('price_per_person'),
                'full_price' => $service->getRawOriginal('full_price'),
                'discount_price' => $service->getRawOriginal('discount_price'),
            ];
            if ($service->is_per_person && (float) $service->price_per_person > 0) {
                $service->price_per_person = $min;
            } else {
                $service->full_price = $min;
                $service->discount_price = null;
            }
            $service->saveQuietly();
        }

        Storage::disk('local')->put(self::BACKUP, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        FromPrice::flush();
    }

    public function down(): void
    {
        if (! Storage::disk('local')->exists(self::BACKUP)) {
            return;
        }
        $b = json_decode((string) Storage::disk('local')->get(self::BACKUP), true) ?: [];
        foreach ($b['rooms'] ?? [] as $room) {
            DB::table('service_rooms')->where('id', $room['id'])->update(['discount_price' => $room['discount_price']]);
        }
        foreach (['service_date_discounts' => 'date_discounts', 'service_stay_discounts' => 'stay_discounts', 'service_free_night_offers' => 'free_nights'] as $table => $key) {
            if (! empty($b[$key])) {
                DB::table($table)->whereIn('id', $b[$key])->update(['status' => true]);
            }
        }
        $update = $b['service'] ?? [];
        if (array_key_exists('min_stay_nights', $b)) {
            $update['min_stay_nights'] = $b['min_stay_nights'];
        }
        if ($update !== []) {
            DB::table('services')->where('id', $b['service_id'])->update($update);
        }
        // Seasons, tiers and grid prices stay (edited in admin «Stay pricing»).
        FromPrice::flush();
    }

    public static function usd(int|float $azn): float
    {
        return (float) round($azn / self::RATE);
    }
};
