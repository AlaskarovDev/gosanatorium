<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\TourBooking\App\Models\RoomOccupancyPrice;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;

/**
 * Ensana Sairme North 5★ — room prices by season.
 * The rooms had only one (base) price = «Essential Spa» low season, so the site showed the same price all year.
 * Prices are taken from the «Essential Spa» table in the sanatorium description (USD per person per night):
 *   N adults = N × per-person price; 1 adult = per-person price + $24 single-use supplement (as the base row).
 * Seasons (2026–2028) are the dates of the same description («Сезоны» table), like Sairme South.
 * The base row and the child price stay as they are; season rows get the same child price as the base row.
 */
return new class extends Migration
{
    private const SLUG = 'ensana-sairme-north-5-sanatoriy-sairme-gruziya-2026';

    /** Essential Spa per person [low, mid, high]. */
    private const PRICES = [
        'superior' => [117, 126, 136],
        'scenic'   => [135, 144, 153],
        'deluxe'   => [146, 156, 165],
        'junior'   => [152, 162, 171],
    ];

    private const SINGLE_SUPPLEMENT = 24;

    /** [season index (0 low, 1 mid, 2 high), name, from, to, color] */
    private const SEASONS = [
        [0, 'Sairme North: Низкий сезон (1 ноя 2026 – 15 апр 2027)', '2026-11-01', '2027-04-15', '#60a5fa'],
        [1, 'Sairme North: Средний сезон (16 апр – 17 июн 2027)',     '2027-04-16', '2027-06-17', '#34d399'],
        [2, 'Sairme North: Высокий сезон (18 июн – 5 сен 2027)',      '2027-06-18', '2027-09-05', '#f59e0b'],
        [1, 'Sairme North: Средний сезон (6 сен – 30 окт 2027)',      '2027-09-06', '2027-10-30', '#34d399'],
        [0, 'Sairme North: Низкий сезон (31 окт 2027 – 20 янв 2028)', '2027-10-31', '2028-01-20', '#60a5fa'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('seasons') || ! Schema::hasColumn('seasons', 'service_id') || ! RoomPricing::tableReady()) {
            return;
        }
        $service = Service::query()->where('slug', self::SLUG)->first()
            ?: Service::query()->where('slug', 'like', '%sairme-north%')->where('slug', 'not like', '%skidka%')->first();
        if (! $service) {
            return;
        }

        DB::transaction(function () use ($service) {
            $seasons = [];
            foreach (self::SEASONS as $i => [$s, $name, $from, $to, $color]) {
                $seasons[$i] = [$s, Season::query()->firstOrCreate(
                    ['service_id' => $service->id, 'start_date' => $from, 'end_date' => $to],
                    ['name' => $name, 'percentage' => 0, 'color' => $color, 'status' => true],
                )];
            }

            foreach (ServiceRoom::query()->where('service_id', $service->id)->get() as $room) {
                $type = self::typeOf((string) ($room->getAttributes()['name'] ?? ''));
                if ($type === null) {
                    continue;
                }
                // Adults columns and the child price that the room already sells (base row).
                $base = RoomOccupancyPrice::query()->where('room_id', $room->id)->whereNull('season_id')
                    ->where('price', '>', 0)->pluck('price', 'adults')->all();
                $adults = array_values(array_filter(array_map('intval', array_keys($base)), fn ($a) => $a > 0));
                if (! $adults) {
                    continue;
                }
                $child = $base[RoomPricing::CHILD] ?? null;

                $payload = [];
                foreach ($seasons as [$s, $season]) {
                    $pp = self::PRICES[$type][$s];
                    $row = [RoomPricing::CHILD => $child !== null ? (float) $child : ''];
                    for ($a = 1; $a <= RoomOccupancyPrice::MAX_ADULTS; $a++) {
                        $row[$a] = in_array($a, $adults, true) ? (float) ($a === 1 ? $pp + self::SINGLE_SUPPLEMENT : $a * $pp) : '';
                    }
                    $payload[$season->id] = $row;
                }
                RoomPricing::syncGrid($room, $payload);
            }
        });

        FromPrice::flush();
    }

    public function down(): void
    {
        // Seasons and prices are edited in admin.
    }

    private static function typeOf(string $name): ?string
    {
        $n = mb_strtolower($name);

        return match (true) {
            str_contains($n, 'junior')   => 'junior',
            str_contains($n, 'premium deluxe') => 'deluxe',
            str_contains($n, 'scenic')   => 'scenic',
            str_contains($n, 'superior') => 'superior',
            default => null,
        };
    }
};
