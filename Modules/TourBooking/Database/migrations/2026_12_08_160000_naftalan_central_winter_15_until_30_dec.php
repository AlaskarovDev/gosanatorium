<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Naftalan Central winter campaign, update (sanatorium post, 08.12.2026): packages 6+1, 10+2, 14+3 stay;
 * until 30 December — 15% on all bookings (instead of the December 5%).
 *
 * Room prices: the December «Скидки по датам» row of the campaign (5%, 07.12–31.12) becomes 15% for 07.12–30.12;
 * 31.12 keeps the old 5% (new row). Free-night offers already have with_date_discount, so 6+1/10+2/14+3 in
 * December also get 15%. The December promotion card gets the new title/texts and is hidden after 30.12.
 * The January 10% (from 15.01) is unchanged. down() restores the 5% state.
 */
return new class extends Migration
{
    private const SERVICE = 'naftalan-central-wellness-resort-2026';
    private const NOTE = 'Naftalan Central: зимняя кампания 2026/27';
    private const NOTE_31 = 'Naftalan Central: зимняя кампания 2026/27 (31.12 — 5%)';
    private const PROMO_DEC = 'naftalan-central-zimnyaya-kampaniya-5-dekabr';

    public function up(): void
    {
        if (! Schema::hasTable('services')) {
            return;
        }
        $serviceId = DB::table('services')->where('slug', self::SERVICE)->value('id')
            ?: DB::table('services')->where('slug', 'like', '%naftalan-central%')->value('id');
        if (! $serviceId) {
            return;
        }
        $now = now();

        DB::transaction(function () use ($serviceId, $now) {
            if (Schema::hasTable('service_date_discounts')) {
                $dec = DB::table('service_date_discounts')
                    ->where('service_id', $serviceId)->where('note', self::NOTE)
                    ->where('start_date', '<=', '2026-12-31')->where('end_date', '>=', '2026-12-08')
                    ->first();
                if ($dec) {
                    DB::table('service_date_discounts')->where('id', $dec->id)->update([
                        'end_date' => '2026-12-30', 'percentage' => 15, 'status' => true, 'updated_at' => $now,
                    ]);
                } else {
                    DB::table('service_date_discounts')->insert([
                        'service_id' => $serviceId, 'start_date' => '2026-12-08', 'end_date' => '2026-12-30', 'percentage' => 15,
                        'note' => self::NOTE, 'status' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
                if (! DB::table('service_date_discounts')->where('service_id', $serviceId)->where('note', self::NOTE_31)->exists()) {
                    DB::table('service_date_discounts')->insert([
                        'service_id' => $serviceId, 'start_date' => '2026-12-31', 'end_date' => '2026-12-31', 'percentage' => 5,
                        'note' => self::NOTE_31, 'status' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            if (Schema::hasTable('akcii')) {
                $packages = '<ul><li><strong>6+1</strong> — 1 ночь в подарок;</li><li><strong>10+2</strong> — 2 ночи в подарок;</li><li><strong>14+3</strong> — 3 ночи в подарок.</li></ul>';
                DB::table('akcii')->where('slug', self::PROMO_DEC)->update([
                    'title' => 'Naftalan Central — зимняя кампания: 6+1, 10+2, 14+3 и −15% до 30 декабря',
                    'description' => 'Зимняя кампания в Naftalan Central Wellness Resort: пакеты 6+1, 10+2, 14+3 и скидка 15% на все бронирования до 30 декабря.',
                    'content' => '<p>В Naftalan Central Wellness Resort действует <strong>зимняя кампания</strong>.</p>' . $packages
                        . '<p>До <strong>30 декабря</strong> — скидка <strong>15%</strong> на все бронирования.</p>'
                        . '<p>Скидка 15% и ночи в подарок уже учтены в цене номеров на сайте для ночей до 30 декабря.</p>'
                        . '<p><em>Не упустите эту возможность!</em></p>',
                    'discount_percent' => 15, 'badge_text' => '6+1 · −15%', 'valid_until' => '2026-12-30', 'is_hot' => true,
                    'is_active' => true, 'updated_at' => $now,
                ]);
            }
        });

        $this->flush();
    }

    public function down(): void
    {
        if (Schema::hasTable('service_date_discounts')) {
            DB::table('service_date_discounts')->where('note', self::NOTE_31)->delete();
            DB::table('service_date_discounts')->where('note', self::NOTE)->where('percentage', 15)
                ->update(['end_date' => '2026-12-31', 'percentage' => 5]);
        }
        if (Schema::hasTable('akcii')) {
            DB::table('akcii')->where('slug', self::PROMO_DEC)->update([
                'title' => 'Naftalan Central — зимняя кампания: 6+1, 10+2, 14+3 и −5%',
                'description' => 'Зимняя кампания в Naftalan Central Wellness Resort: пакеты 6+1, 10+2, 14+3 и скидка 5% для всех, кто бронирует отдых на декабрь.',
                'discount_percent' => 5, 'badge_text' => '6+1 · −5%', 'valid_until' => '2026-12-31', 'is_hot' => false,
            ]);
        }
        $this->flush();
    }

    private function flush(): void
    {
        try {
            FromPrice::flush();
            Cache::forget('announcement_bar_' . now('Asia/Baku')->toDateString());
        } catch (\Throwable) {
        }
    }
};
