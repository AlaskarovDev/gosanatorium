<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Lankaran Springs winter promotion (sanatorium post, 07.12.2026): until 30 December 2026,
 * 10% with breakfast, 15% with two or three meals a day; not valid on Saturdays.
 *
 * The site sells Lankaran Springs only as the therapeutic package with full board, so room prices get 15%
 * through «Скидки по датам»: every night from today to 30.12.2026 except Saturdays (12, 19, 26 December).
 * A promotion card is added to the «Акции» page; it disappears after 30.12 by itself (valid_until).
 * down() removes both.
 */
return new class extends Migration
{
    private const SERVICE = 'lankaran-springs-wellness-resort-2026';
    private const PROMO = 'lankaran-springs-skidka-15-dekabr';
    private const NOTE = 'Lankaran Springs: зимняя акция до 30.12.2026, кроме суббот (15% — 2–3-разовое питание)';

    /** Sunday–Friday blocks between today and 30 December; Saturdays stay at the full price. */
    private const RANGES = [
        ['2026-12-07', '2026-12-11'],
        ['2026-12-13', '2026-12-18'],
        ['2026-12-20', '2026-12-25'],
        ['2026-12-27', '2026-12-30'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('services')) {
            return;
        }
        $serviceId = DB::table('services')->where('slug', self::SERVICE)->value('id')
            ?: DB::table('services')->where('slug', 'like', '%lankaran-springs%')->value('id');
        if (! $serviceId) {
            return;
        }
        $now = now();

        DB::transaction(function () use ($serviceId, $now) {
            if (Schema::hasTable('service_date_discounts')
                && ! DB::table('service_date_discounts')->where('service_id', $serviceId)->where('note', self::NOTE)->exists()) {
                foreach (self::RANGES as [$from, $to]) {
                    DB::table('service_date_discounts')->insert([
                        'service_id' => $serviceId,
                        'start_date' => $from,
                        'end_date'   => $to,
                        'percentage' => 15,
                        'note'       => self::NOTE,
                        'status'     => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            if (Schema::hasTable('akcii') && ! DB::table('akcii')->where('slug', self::PROMO)->exists()) {
                $desc = 'Зимняя акция в Lankaran Springs Wellness Resort до 30 декабря: скидка 15% при двух- и трёхразовом питании, 10% — с завтраком. Не действует по субботам.';
                $content = '<p>Отдохните на юге Азербайджана до конца года: до <strong>30 декабря 2026</strong> в Lankaran Springs Wellness Resort действуют специальные скидки.</p>'
                    . '<ul>'
                    . '<li><strong>15%</strong> — при бронировании с двух- или трёхразовым питанием;</li>'
                    . '<li><strong>10%</strong> — при бронировании с завтраком.</li>'
                    . '</ul>'
                    . '<p>Крытый и открытый бассейны, фитнес и SPA-центр, развлекательные программы.</p>'
                    . '<p>Скидка 15% уже учтена в цене номеров на сайте (лечебный пакет с полным пансионом) для ночей до 30 декабря.</p>'
                    . '<p><em>Предложение действует до 30 декабря 2026 года и не распространяется на субботы.</em></p>';

                DB::table('akcii')->insert([
                    'title'            => 'Lankaran Springs — скидка до 15%',
                    'slug'             => self::PROMO,
                    'description'      => $desc,
                    'content'          => $content,
                    'discount_percent' => 15,
                    'badge_text'       => 'до −15%',
                    'valid_from'       => null,
                    'valid_until'      => '2026-12-30',
                    'sanatorium_name'  => 'Lankaran Springs',
                    'service_id'       => $serviceId,
                    'is_hot'           => false,
                    'is_active'        => true,
                    'sort_order'       => 110,
                    'lang'             => 'ru',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }
        });

        $this->flush();
    }

    public function down(): void
    {
        if (Schema::hasTable('service_date_discounts')) {
            DB::table('service_date_discounts')->where('note', self::NOTE)->delete();
        }
        if (Schema::hasTable('akcii')) {
            DB::table('akcii')->where('slug', self::PROMO)->delete();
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
