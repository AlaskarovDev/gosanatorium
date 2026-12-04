<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Sanatoriums with the new price lists, round 2: the site must show the price-list prices, not extra discounts.
 *  - Naftalan Central: a 5% date discount (December 2026) was applied on top of the price list
 *    (Superior 2 guests $117 → $111.15). Its date discounts, stay discounts, free-night offers and room
 *    discount prices (rooms with their own price grid) are switched off.
 *  - Promotion cards that contradict the price lists are hidden (is_active = false):
 *      Garabagh «скидка 15%» (the 2027 price list has no discount),
 *      Gold Naftalan «Ночи в подарок до 20 декабря» (replaced by the «1+1» price list from 01.12.2026),
 *      Naftalan Central «6+1 и 10+2» (not in the price list, not applied in the price calculation).
 * Old values are saved to storage/app/backups/price-list-only-discounts-2026-12-04.json; down() restores them.
 */
return new class extends Migration
{
    private const BACKUP = 'backups/price-list-only-discounts-2026-12-04.json';

    private const CENTRAL_SLUG = 'naftalan-central-wellness-resort-2026';

    private const HIDE_AKCII = [
        'akciia-v-sanatorii-karabax-5-skidka-15',
        'gold-naftalan-nochi-v-podarok-do-20-dekabrya',
        'naftalan-central-pakety-6-1-i-10-2',
    ];

    public function up(): void
    {
        if (Storage::disk('local')->exists(self::BACKUP)) {
            return;
        }

        $backup = ['rooms' => [], 'date_discounts' => [], 'stay_discounts' => [], 'free_nights' => [], 'akcii' => []];

        DB::transaction(function () use (&$backup) {
            $serviceId = Schema::hasTable('services')
                ? DB::table('services')->where('slug', self::CENTRAL_SLUG)->value('id')
                : null;

            if ($serviceId) {
                if (Schema::hasTable('service_rooms') && Schema::hasTable('room_occupancy_prices')) {
                    $rooms = DB::table('service_rooms')->where('service_id', $serviceId)
                        ->whereNotNull('discount_price')->where('discount_price', '>', 0)
                        ->whereColumn('discount_price', '<', 'price_per_night')
                        ->whereExists(function ($q) {
                            $q->select(DB::raw(1))->from('room_occupancy_prices')
                                ->whereColumn('room_occupancy_prices.room_id', 'service_rooms.id')
                                ->where('room_occupancy_prices.price', '>', 0);
                        })
                        ->get(['id', 'discount_price']);
                    foreach ($rooms as $room) {
                        $backup['rooms'][] = (array) $room;
                    }
                    if ($rooms->isNotEmpty()) {
                        DB::table('service_rooms')->whereIn('id', $rooms->pluck('id'))->update(['discount_price' => null]);
                    }
                }

                foreach (['service_date_discounts' => 'date_discounts', 'service_stay_discounts' => 'stay_discounts', 'service_free_night_offers' => 'free_nights'] as $table => $key) {
                    if (! Schema::hasTable($table)) {
                        continue;
                    }
                    $ids = DB::table($table)->where('service_id', $serviceId)->where('status', true)->pluck('id')->all();
                    $backup[$key] = $ids;
                    if ($ids !== []) {
                        DB::table($table)->whereIn('id', $ids)->update(['status' => false]);
                    }
                }
            }

            if (Schema::hasTable('akcii')) {
                $ids = DB::table('akcii')->whereIn('slug', self::HIDE_AKCII)->where('is_active', true)->pluck('id')->all();
                $backup['akcii'] = $ids;
                if ($ids !== []) {
                    DB::table('akcii')->whereIn('id', $ids)->update(['is_active' => false]);
                }
            }
        });

        Storage::disk('local')->put(self::BACKUP, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        FromPrice::flush();
        $this->forgetBanner();
    }

    public function down(): void
    {
        if (! Storage::disk('local')->exists(self::BACKUP)) {
            return;
        }
        $b = json_decode((string) Storage::disk('local')->get(self::BACKUP), true) ?: [];
        DB::transaction(function () use ($b) {
            foreach ($b['rooms'] ?? [] as $room) {
                DB::table('service_rooms')->where('id', $room['id'])->update(['discount_price' => $room['discount_price']]);
            }
            foreach (['service_date_discounts' => 'date_discounts', 'service_stay_discounts' => 'stay_discounts', 'service_free_night_offers' => 'free_nights'] as $table => $key) {
                if (! empty($b[$key])) {
                    DB::table($table)->whereIn('id', $b[$key])->update(['status' => true]);
                }
            }
            if (! empty($b['akcii'])) {
                DB::table('akcii')->whereIn('id', $b['akcii'])->update(['is_active' => true]);
            }
        });
        Storage::disk('local')->delete(self::BACKUP);
        FromPrice::flush();
        $this->forgetBanner();
    }

    /** The top «Специальные акции» bar is cached for 10 minutes per day. */
    private function forgetBanner(): void
    {
        try {
            Cache::forget('announcement_bar_' . now()->toDateString());
            Cache::forget('announcement_bar_' . now('Asia/Baku')->toDateString());
        } catch (\Throwable) {
        }
    }
};
