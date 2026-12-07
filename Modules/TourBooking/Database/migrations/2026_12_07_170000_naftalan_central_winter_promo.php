<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Naftalan Central winter campaign (sanatorium posts, 07.12.2026):
 *  - packages 6+1, 10+2, 14+3 (free nights);
 *  - stays in December 2026: 5% for everyone;
 *  - stays from 15 January 2027: 10% for everyone.
 * The posts give no end date: packages and the 10% run until 28.02.2027 (end of winter), adjustable in the admin panel.
 *
 * Room prices: «Скидки по датам» 5% (07.12–31.12.2026) and 10% (15.01–28.02.2027); the free-night offers have
 * with_date_discount = true, so a 6+1 stay in December also gets the 5% (new column, false for all other offers).
 * Two promotion cards on «Акции», each hidden after its own deadline. down() removes the data (the column stays).
 */
return new class extends Migration
{
    private const SERVICE = 'naftalan-central-wellness-resort-2026';
    private const NOTE = 'Naftalan Central: зимняя кампания 2026/27';
    private const PACKAGES = [[6, 1], [10, 2], [14, 3]];
    private const OFFER_FROM = '2026-12-07';
    private const OFFER_TO = '2027-02-28';
    private const DISCOUNTS = [
        ['2026-12-07', '2026-12-31', 5],
        ['2027-01-15', '2027-02-28', 10],
    ];
    private const PROMO_DEC = 'naftalan-central-zimnyaya-kampaniya-5-dekabr';
    private const PROMO_JAN = 'naftalan-central-skidka-10-s-15-yanvarya';

    public function up(): void
    {
        if (Schema::hasTable('service_free_night_offers') && ! Schema::hasColumn('service_free_night_offers', 'with_date_discount')) {
            Schema::table('service_free_night_offers', function (Blueprint $table) {
                $table->boolean('with_date_discount')->default(false)->after('price_season_id');
            });
        }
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
            if (Schema::hasTable('service_date_discounts')
                && ! DB::table('service_date_discounts')->where('service_id', $serviceId)->where('note', self::NOTE)->exists()) {
                foreach (self::DISCOUNTS as [$from, $to, $pct]) {
                    DB::table('service_date_discounts')->insert([
                        'service_id' => $serviceId, 'start_date' => $from, 'end_date' => $to, 'percentage' => $pct,
                        'note' => self::NOTE, 'status' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            if (Schema::hasTable('service_free_night_offers')
                && ! DB::table('service_free_night_offers')->where('service_id', $serviceId)->where('note', self::NOTE)->exists()) {
                foreach (self::PACKAGES as [$pay, $free]) {
                    DB::table('service_free_night_offers')->insert([
                        'service_id' => $serviceId, 'start_date' => self::OFFER_FROM, 'end_date' => self::OFFER_TO,
                        'pay_nights' => $pay, 'free_nights' => $free, 'price_season_id' => null, 'with_date_discount' => true,
                        'note' => self::NOTE, 'status' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            if (! Schema::hasTable('akcii')) {
                return;
            }
            $packages = '<ul><li><strong>6+1</strong> — 1 ночь в подарок;</li><li><strong>10+2</strong> — 2 ночи в подарок;</li><li><strong>14+3</strong> — 3 ночи в подарок.</li></ul>';
            $cards = [
                self::PROMO_DEC => [
                    'title' => 'Naftalan Central — зимняя кампания: 6+1, 10+2, 14+3 и −5%',
                    'description' => 'Зимняя кампания в Naftalan Central Wellness Resort: пакеты 6+1, 10+2, 14+3 и скидка 5% для всех, кто бронирует отдых на декабрь.',
                    'content' => '<p>В Naftalan Central Wellness Resort действует <strong>зимняя кампания</strong>.</p>' . $packages
                        . '<p>Всем, кто бронирует отдых на <strong>декабрь</strong>, — дополнительная скидка <strong>5%</strong>.</p>'
                        . '<p>Скидка 5% и ночи в подарок уже учтены в цене номеров на сайте для ночей до 31 декабря.</p>'
                        . '<p><em>Скидка 5% действует для проживания до 31 декабря 2026 года.</em></p>',
                    'discount_percent' => 5, 'badge_text' => '6+1 · −5%', 'valid_from' => null, 'valid_until' => '2026-12-31', 'sort_order' => 105,
                ],
                self::PROMO_JAN => [
                    'title' => 'Naftalan Central — скидка 10% с 15 января',
                    'description' => 'Всем, кто бронирует отдых в Naftalan Central Wellness Resort с 15 января, — скидка 10%. Пакеты 6+1, 10+2, 14+3.',
                    'content' => '<p>Всем, кто бронирует отдых в Naftalan Central Wellness Resort <strong>с 15 января 2027 года</strong>, — скидка <strong>10%</strong>.</p>' . $packages
                        . '<p>Скидка 10% и ночи в подарок уже учтены в цене номеров на сайте для ночей с 15 января.</p>'
                        . '<p><em>Не упустите эту возможность.</em></p>',
                    'discount_percent' => 10, 'badge_text' => '−10%', 'valid_from' => null, 'valid_until' => self::OFFER_TO, 'sort_order' => 106,
                ],
            ];
            foreach ($cards as $slug => $c) {
                if (DB::table('akcii')->where('slug', $slug)->exists()) {
                    continue;
                }
                DB::table('akcii')->insert($c + [
                    'slug' => $slug, 'sanatorium_name' => 'Naftalan Central', 'service_id' => $serviceId,
                    'is_hot' => false, 'is_active' => true, 'lang' => 'ru', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        });

        $this->flush();
    }

    public function down(): void
    {
        foreach (['service_date_discounts', 'service_free_night_offers'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->where('note', self::NOTE)->delete();
            }
        }
        if (Schema::hasTable('akcii')) {
            DB::table('akcii')->whereIn('slug', [self::PROMO_DEC, self::PROMO_JAN])->delete();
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
