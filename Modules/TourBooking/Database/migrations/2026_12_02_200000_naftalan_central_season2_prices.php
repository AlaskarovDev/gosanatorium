<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\TourBooking\App\Models\Season;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;

/**
 * Naftalan Central Wellness Resort — «Standart Plus» price list, Season 2 (July–October), USD as in the list.
 * Season 1 (November–June) = the room base prices already on the site (Superior 76/117, Deluxe 177/177),
 * so only the missing Season 2 is added: Superior 1 guest 88, 2 guests 130; Deluxe 1 guest 188, 2 guests 188.
 * Before this, July–October showed the Season 1 prices («Когда ехать выгоднее?» was flat at $76).
 */
return new class extends Migration
{
    private const SLUG = 'naftalan-central-wellness-resort-2026';

    private const SEASON2 = [
        'superior' => [1 => 88, 2 => 130],
        'deluxe'   => [1 => 188, 2 => 188],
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
            foreach (['2027-07-01' => '2027-10-31', '2028-07-01' => '2028-10-31'] as $start => $end) {
                $season = Season::query()->firstOrCreate(
                    ['service_id' => $service->id, 'start_date' => $start, 'end_date' => $end],
                    ['name' => 'Naftalan Central: Сезон 2 (июль–октябрь)', 'percentage' => 0, 'color' => '#f59e0b', 'status' => true],
                );
                foreach (ServiceRoom::query()->where('service_id', $service->id)->get() as $room) {
                    $type = self::typeOf((string) ($room->getAttributes()['name'] ?? ''));
                    if ($type !== null) {
                        RoomPricing::syncGrid($room, [$season->id => self::SEASON2[$type]]);
                    }
                }
            }
        });

        FromPrice::flush();
    }

    public function down(): void
    {
        // Season 2 rows can be removed in the admin panel (Seasons) if needed.
    }

    public static function typeOf(string $name): ?string
    {
        $n = mb_strtolower($name);

        return match (true) {
            str_contains($n, 'deluxe') || str_contains($n, 'делюкс')                                 => 'deluxe',
            str_contains($n, 'superior') || str_contains($n, 'плюс') || str_contains($n, 'стандарт') => 'superior',
            default => null,
        };
    }
};
