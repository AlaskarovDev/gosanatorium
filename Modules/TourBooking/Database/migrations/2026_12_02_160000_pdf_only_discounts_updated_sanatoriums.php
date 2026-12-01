<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Sanatoriums with the new price lists: only the discounts written in their price lists are applied.
 * Before, extra discounts were stacked on the price-list prices, e.g. Sairme South 7 nights for tomorrow
 * got 10% (old 5% room discount + 5% long stay) although 10% needs 6+ nights AND booking 30 days ahead.
 *
 *  - Room discounts (discount_price < price_per_night) are removed on rooms that have their own price grid
 *    (the grid already holds the price-list prices). Rooms without a grid are left as they are.
 *  - Date discounts («Скидки по датам») of these sanatoriums are switched off.
 *  - Stay discount rules are switched off and only the price-list rules are created:
 *      Sairme South / Ensana Sairme North: 30+ days before arrival 5%; 6–12 nights 5%, 13–19 nights 10%,
 *      20+ nights 15% (they add up);
 *      Borjomi Palace: early booking at least 2 months (60 days) before arrival 10%.
 *  - «Ночи в подарок» offers are switched off, except Sun City 5 Jan – 28 Feb 2027 (6+1, 8+2, 10+3) from its 2027 offer.
 *  - Promotion cards with discounts that are not in the price lists are hidden (is_active = false).
 * Old values are saved to storage/app/backups/pdf-only-discounts-2026-12-02.json; down() restores them.
 */
return new class extends Migration
{
    private const BACKUP = 'backups/pdf-only-discounts-2026-12-02.json';

    /** [exact slug, like-pattern fallback] */
    private const SERVICES = [
        'gashalti'     => ['gashalti-health-hotel-naftalan-2026', '%gashalti%'],
        'chinar'       => ['chinar-hotel-spa-naftalan-2026', '%chinar%'],
        'garabagh'     => ['garabagh-resort-spa-naftalan-2026', '%garabagh-resort%'],
        'nafta'        => ['nafta-sanatoriy-naftalan-2026', 'nafta-sanatoriy%'],
        'karvan'       => ['karvan-hotel-naftalan-2026', '%karvan%'],
        'lankaran'     => ['lankaran-springs-wellness-resort-2026', '%lankaran-springs%'],
        'park'         => ['park-naftalan-sanatoriy-2026', '%park-naftalan%'],
        'borjomi'      => ['borjomi-palace-sanatoriy-2026', '%borjomi-palace%'],
        'sun_city'     => ['sun-city-hotel-spa-naftalan-lechenie-2026', '%sun-city%'],
        'sairme_south' => ['sairme-hotels-and-resorts-2026', '%sairme-hotels%'],
        'sairme_north' => ['ensana-sairme-north-5-sanatoriy-sairme-gruziya-2026', '%sairme-north%'],
    ];

    private const ENSANA_RULES = [
        // [min nights, max nights, min days before, %, note]
        [null, null, 30, 5, 'Раннее бронирование за 30 дней (прайс-лист)'],
        [6, 12, null, 5, 'Скидка за длительное проживание (прайс-лист)'],
        [13, 19, null, 10, 'Скидка за длительное проживание (прайс-лист)'],
        [20, null, null, 15, 'Скидка за длительное проживание (прайс-лист)'],
    ];

    private const PRICE_LIST_RULES = [
        'sairme_south' => self::ENSANA_RULES,
        'sairme_north' => self::ENSANA_RULES,
        'borjomi'      => [[null, null, 60, 10, 'Раннее бронирование минимум за 2 месяца (прайс-лист)']],
    ];

    /** Promotion cards whose discount is not in the price lists. */
    private const HIDE_AKCII = [
        'chinar-skidka-10',
        'gashalti-skidka-10-medicinskie-pakety',
        'borzhomi-skidka-5',
        'park-naftalan-skidka-15',
        'sun-city-osennyaya-kampaniya-skidka-do-10',
        'karvan-noyabr-skidka-10-dekabr-podarki',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('service_rooms') || Storage::disk('local')->exists(self::BACKUP)) {
            return;
        }

        $ids = [];
        foreach (self::SERVICES as $key => [$slug, $like]) {
            $service = Service::query()->where('slug', $slug)->first()
                ?: Service::query()->where('slug', 'like', $like)->where('slug', 'not like', '%skidka%')->first();
            if ($service) {
                $ids[$key] = (int) $service->id;
            }
        }
        if ($ids === []) {
            return;
        }

        $backup = ['services' => $ids, 'rooms' => [], 'date_discounts' => [], 'stay_discounts' => [], 'created_stay_ids' => [], 'free_nights' => [], 'akcii' => []];

        DB::transaction(function () use ($ids, &$backup) {
            $serviceIds = array_values($ids);

            // 1. Room discounts on rooms with their own price grid.
            if (Schema::hasTable('room_occupancy_prices')) {
                $rooms = DB::table('service_rooms')->whereIn('service_id', $serviceIds)
                    ->whereNotNull('discount_price')->where('discount_price', '>', 0)
                    ->whereColumn('discount_price', '<', 'price_per_night')
                    ->whereExists(function ($q) {
                        $q->select(DB::raw(1))->from('room_occupancy_prices')
                            ->whereColumn('room_occupancy_prices.room_id', 'service_rooms.id')
                            ->where('room_occupancy_prices.price', '>', 0);
                    })
                    ->get(['id', 'service_id', 'price_per_night', 'discount_price']);
                foreach ($rooms as $room) {
                    $backup['rooms'][] = (array) $room;
                }
                if ($rooms->isNotEmpty()) {
                    DB::table('service_rooms')->whereIn('id', $rooms->pluck('id'))->update(['discount_price' => null]);
                }
            }

            // 2. Date discounts.
            if (Schema::hasTable('service_date_discounts')) {
                $rows = DB::table('service_date_discounts')->whereIn('service_id', $serviceIds)->where('status', true)->get(['id']);
                $backup['date_discounts'] = $rows->pluck('id')->all();
                if ($rows->isNotEmpty()) {
                    DB::table('service_date_discounts')->whereIn('id', $rows->pluck('id'))->update(['status' => false]);
                }
            }

            // 3. Stay discount rules: only the price-list ones.
            if (Schema::hasTable('service_stay_discounts')) {
                $rows = DB::table('service_stay_discounts')->whereIn('service_id', $serviceIds)->where('status', true)->get(['id']);
                $backup['stay_discounts'] = $rows->pluck('id')->all();
                if ($rows->isNotEmpty()) {
                    DB::table('service_stay_discounts')->whereIn('id', $rows->pluck('id'))->update(['status' => false]);
                }
                foreach (self::PRICE_LIST_RULES as $key => $rules) {
                    if (! isset($ids[$key])) {
                        continue;
                    }
                    foreach ($rules as [$min, $max, $daysBefore, $pct, $note]) {
                        $backup['created_stay_ids'][] = DB::table('service_stay_discounts')->insertGetId([
                            'service_id'      => $ids[$key],
                            'min_nights'      => $min,
                            'max_nights'      => $max,
                            'min_days_before' => $daysBefore,
                            'percentage'      => $pct,
                            'note'            => $note,
                            'status'          => true,
                            'created_at'      => now(),
                            'updated_at'      => now(),
                        ]);
                    }
                }
            }

            // 4. Free-night offers, except Sun City 2027 (5 Jan – 28 Feb 2027).
            if (Schema::hasTable('service_free_night_offers')) {
                $rows = DB::table('service_free_night_offers')->whereIn('service_id', $serviceIds)->where('status', true)
                    ->get(['id', 'service_id', 'start_date', 'end_date']);
                $off = $rows->reject(fn ($r) => isset($ids['sun_city']) && (int) $r->service_id === $ids['sun_city']
                    && substr((string) $r->start_date, 0, 10) === '2027-01-05' && substr((string) $r->end_date, 0, 10) === '2027-02-28');
                $backup['free_nights'] = $off->pluck('id')->values()->all();
                if ($off->isNotEmpty()) {
                    DB::table('service_free_night_offers')->whereIn('id', $off->pluck('id'))->update(['status' => false]);
                }
            }

            // 5. Promotion cards that are not in the price lists.
            if (Schema::hasTable('akcii')) {
                $rows = DB::table('akcii')->whereIn('slug', self::HIDE_AKCII)->where('is_active', true)->get(['id']);
                $backup['akcii'] = $rows->pluck('id')->all();
                if ($rows->isNotEmpty()) {
                    DB::table('akcii')->whereIn('id', $rows->pluck('id'))->update(['is_active' => false]);
                }
            }
        });

        Storage::disk('local')->put(self::BACKUP, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        FromPrice::flush();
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
            if (! empty($b['date_discounts'])) {
                DB::table('service_date_discounts')->whereIn('id', $b['date_discounts'])->update(['status' => true]);
            }
            if (! empty($b['created_stay_ids'])) {
                DB::table('service_stay_discounts')->whereIn('id', $b['created_stay_ids'])->delete();
            }
            if (! empty($b['stay_discounts'])) {
                DB::table('service_stay_discounts')->whereIn('id', $b['stay_discounts'])->update(['status' => true]);
            }
            if (! empty($b['free_nights'])) {
                DB::table('service_free_night_offers')->whereIn('id', $b['free_nights'])->update(['status' => true]);
            }
            if (! empty($b['akcii'])) {
                DB::table('akcii')->whereIn('id', $b['akcii'])->update(['is_active' => true]);
            }
        });
        Storage::disk('local')->delete(self::BACKUP);
        FromPrice::flush();
    }
};
