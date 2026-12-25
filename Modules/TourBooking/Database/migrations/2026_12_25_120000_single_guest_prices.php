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
 * Price for 1 guest in the room selection, where it was missing (25.12.2026 check of every sanatorium).
 *
 * 1) Baku sanatoriums whose description table has «1 человек» prices but the rooms only had the 2-guest price:
 *    Absheron, Guneshli, Shikhov. AZN from the table → USD at 1.70, whole dollars (as the 2-guest prices).
 *
 * 2) Sanatoriums with 2027 price lists (own seasons) where the nights outside those seasons
 *    (end of December 2026; Borjomi Palace and Lankaran Springs also 1–4 January 2027) only kept the old
 *    2-guest price, so 1 guest got «Цена по запросу»: Chinar, Garabagh, Nafta, Sun City, Borjomi Palace,
 *    Lankaran Springs. The 1-guest price of these nights = their 2-guest price minus the single-guest reduction
 *    of the sanatorium's first 2027 season for the same room (Borjomi Palace and the triple rooms: reduction 0,
 *    one guest pays the room price, as in their price lists).
 *
 * Only list prices are written: room discounts and date/stay discounts are applied on top exactly as for 2 guests
 * (no promotion is counted twice). Existing 1-guest prices are never changed. down() removes only the rows added here.
 */
return new class extends Migration
{
    private const BACKUP = 'backups/single-guest-prices-2026-12-25.json';

    private const RATE = 1.70;

    /** slug => [room id => [expected 2-guest base price USD, 1-guest price AZN]] */
    private const TABLE = [
        'sanatoriy-absheron-baku-lechenie-2026' => [284 => [165, 220], 285 => [177, 250], 286 => [247, 350]],
        'sanatoriy-guneshli-baku-lechenie-2026' => [278 => [94, 110], 279 => [177, 250]],
        'shikhovo-sanatoriy-baku-lechenie-2026' => [287 => [106, 135], 288 => [165, 220]],
    ];

    private const DERIVED = [
        'chinar-hotel-spa-naftalan-2026',
        'garabagh-resort-spa-naftalan-2026',
        'nafta-sanatoriy-naftalan-2026',
        'sun-city-hotel-spa-naftalan-lechenie-2026',
        'borjomi-palace-sanatoriy-2026',
        'lankaran-springs-wellness-resort-2026',
    ];

    public function up(): void
    {
        if (! RoomPricing::tableReady() || ! Schema::hasColumn('seasons', 'service_id')) {
            return;
        }
        if (Storage::disk('local')->exists(self::BACKUP)) {
            return;
        }
        $added = [];

        DB::transaction(function () use (&$added) {
            foreach (self::TABLE as $slug => $rooms) {
                $service = Service::query()->where('slug', $slug)->first();
                if (! $service) {
                    continue;
                }
                foreach ($rooms as $roomId => [$double, $singleAzn]) {
                    $room = ServiceRoom::query()->where('id', $roomId)->where('service_id', $service->id)->with('occupancyPrices')->first();
                    if (! $room) {
                        continue;
                    }
                    $base = $this->row($room, null);
                    // Only when the room is the one of the table (same 2-guest price) and has no 1-guest price yet.
                    if (isset($base[1]) || ! isset($base[2]) || abs($base[2] - $double) > 0.5) {
                        continue;
                    }
                    $added[] = $this->add($room, null, (float) round($singleAzn / self::RATE));
                }
            }

            foreach (self::DERIVED as $slug) {
                $service = Service::query()->where('slug', $slug)->first();
                if (! $service) {
                    continue;
                }
                $first = Season::query()->where('service_id', $service->id)->where('status', true)
                    ->where('start_date', '>=', '2026-12-26')->orderBy('start_date')->first();
                if (! $first) {
                    continue;
                }
                foreach (ServiceRoom::query()->where('service_id', $service->id)->with('occupancyPrices')->get() as $room) {
                    if ((int) ($room->max_guests ?: 2) < 2) {
                        continue;
                    }
                    $single = self::derivedSingle($this->row($room, null), $this->row($room, $first->id));
                    if ($single !== null) {
                        $added[] = $this->add($room, null, $single);
                    }
                }
            }
        });

        Storage::disk('local')->put(self::BACKUP, json_encode(['added' => $added], JSON_PRETTY_PRINT));
        FromPrice::flush();
    }

    public function down(): void
    {
        if (! Storage::disk('local')->exists(self::BACKUP)) {
            return;
        }
        $ids = json_decode((string) Storage::disk('local')->get(self::BACKUP), true)['added'] ?? [];
        RoomOccupancyPrice::query()->whereIn('id', $ids)->delete();
        Storage::disk('local')->delete(self::BACKUP);
        FromPrice::flush();
    }

    /**
     * 1-guest price for a row that only has the 2-guest price: 2-guest price minus the reduction
     * (2 guests − 1 guest) of the reference season. Null when the row already has it or nothing to derive from.
     *
     * @param  array<int, float>  $row  adults => price of the row to fill
     * @param  array<int, float>  $ref  adults => price of the reference season
     */
    public static function derivedSingle(array $row, array $ref): ?float
    {
        if (isset($row[1]) || ! isset($row[2], $ref[1], $ref[2]) || $ref[1] > $ref[2]) {
            return null;
        }
        $single = round($row[2] - ($ref[2] - $ref[1]), 2);

        return $single > 0 ? $single : null;
    }

    /** @return array<int, float> adults => price of one grid row (season null = base) */
    private function row(ServiceRoom $room, ?int $seasonId): array
    {
        $out = [];
        foreach ($room->occupancyPrices as $p) {
            if (($p->season_id === null ? null : (int) $p->season_id) === $seasonId && (float) $p->price > 0) {
                $out[(int) $p->adults] = round((float) $p->price, 2);
            }
        }

        return $out;
    }

    private function add(ServiceRoom $room, ?int $seasonId, float $price): int
    {
        return (int) RoomOccupancyPrice::create([
            'room_id' => $room->id,
            'season_id' => $seasonId,
            'adults' => 1,
            'price' => $price,
        ])->id;
    }
};
