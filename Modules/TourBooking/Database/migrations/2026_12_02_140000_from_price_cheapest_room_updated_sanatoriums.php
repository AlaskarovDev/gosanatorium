<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Services\FromPrice;
use Modules\TourBooking\App\Services\RoomPricing;

/**
 * «от $X» of the sanatoriums whose prices were updated (Gashalti, Chinar, Garabagh, Nafta, Karvan,
 * Lankaran Springs, Park Naftalan, Borjomi Palace, Sun City): the admin «Pricing Details» price is set to
 * the cheapest current/upcoming room price, so guests see the lowest price first.
 * Only lowered, never raised. Old values are saved to storage/app/backups/ and restored by down().
 */
return new class extends Migration
{
    private const BACKUP = 'backups/from_price_cheapest_room_2026_12_02.json';

    /** [exact slug, LIKE fallback] */
    private const SANATORIUMS = [
        ['gashalti-health-hotel-naftalan-2026', '%gashalti%'],
        ['chinar-hotel-spa-naftalan-2026', '%chinar%'],
        ['garabagh-resort-spa-naftalan-2026', '%garabagh%'],
        ['nafta-sanatoriy-naftalan-2026', '%nafta-sanatoriy%'],
        ['karvan-hotel-naftalan-2026', '%karvan%'],
        ['lankaran-springs-wellness-resort-2026', '%lankaran-springs%'],
        ['park-naftalan-sanatoriy-2026', '%park-naftalan%'],
        ['borjomi-palace-sanatoriy-2026', '%borjomi-palace%'],
        ['sun-city-hotel-spa-naftalan-lechenie-2026', '%sun-city%'],
    ];

    public function up(): void
    {
        if (! RoomPricing::tableReady()) {
            return;
        }
        $backup = [];
        foreach (self::SANATORIUMS as [$slug, $like]) {
            $service = Service::query()->where('slug', $slug)->first()
                ?: Service::query()->where('slug', 'like', $like)->where('slug', 'not like', '%skidka%')->first();
            if (! $service) {
                continue;
            }
            $min = FromPrice::roomMin($service);
            $current = FromPrice::adminPrice($service);
            if ($min === null || $min <= 0 || ($current !== null && $min >= $current - 0.005)) {
                continue;
            }
            $backup[$service->id] = [
                'slug' => $service->slug,
                'price_per_person' => $service->getRawOriginal('price_per_person'),
                'full_price' => $service->getRawOriginal('full_price'),
                'discount_price' => $service->getRawOriginal('discount_price'),
                'new_from' => $min,
            ];
            if ($service->is_per_person && (float) $service->price_per_person > 0) {
                $service->price_per_person = $min;
            } else {
                // No struck-through «old» price: the cheapest room price is the plain price.
                $service->full_price = $min;
                $service->discount_price = null;
            }
            $service->saveQuietly();
        }
        if ($backup !== []) {
            Storage::put(self::BACKUP, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        FromPrice::flush();
    }

    public function down(): void
    {
        if (! Storage::exists(self::BACKUP)) {
            return;
        }
        foreach ((array) json_decode((string) Storage::get(self::BACKUP), true) as $id => $row) {
            Service::query()->whereKey($id)->update([
                'price_per_person' => $row['price_per_person'],
                'full_price' => $row['full_price'],
                'discount_price' => $row['discount_price'],
            ]);
        }
        FromPrice::flush();
    }
};
