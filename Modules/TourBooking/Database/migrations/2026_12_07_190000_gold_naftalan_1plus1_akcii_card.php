<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gold Naftalan «1+1» promotion card on the «Акции» page (request 07.12.2026).
 * The terms are already in the room prices (2026_12_02_170000, 2026_12_02_180000, 2026_12_04_160000):
 * 01.12.2026–10.03.2027, second guest free, minimum 7 nights, Medical package (room, 3 meals, treatment);
 * Standard 1 guest $71 / 2 guests $92, Suite $118 / $147, 3–4 guests in one room $46 per guest;
 * Deluxe is not in the promotion, New Year nights 30.12–02.01 have their own price.
 * Only the card is added (valid_until 2027-03-10, hides itself); down() removes it.
 */
return new class extends Migration
{
    private const SERVICE = 'gold-naftalan-hotel-spa-2026';
    private const PROMO = 'gold-naftalan-akciya-1-plus-1';

    public function up(): void
    {
        if (! Schema::hasTable('akcii') || DB::table('akcii')->where('slug', self::PROMO)->exists()) {
            return;
        }
        $serviceId = DB::table('services')->where('slug', self::SERVICE)->value('id')
            ?: DB::table('services')->where('slug', 'like', '%gold-naftalan%')->where('slug', 'not like', '%skidka%')->value('id');

        $content = '<p>В Gold Naftalan Hotel &amp; Spa 5★ действует акция <strong>«1+1»</strong>: второй гость в номере — бесплатно.</p>'
            . '<p>Medical пакет: проживание, 3-разовое питание и лечение. Цена за номер за ночь:</p>'
            . '<ul>'
            . '<li><strong>Двухместный Стандарт</strong> — 1 гость $71, 2 гостя $92;</li>'
            . '<li><strong>Сьют</strong> — 1 гость $118, 2 гостя $147;</li>'
            . '<li><strong>3–4 человека в одном номере</strong> — $46 с человека за ночь.</li>'
            . '</ul>'
            . '<p>Минимальный срок проживания — 7 ночей. Цены акции уже учтены на сайте при выборе дат.</p>'
            . '<p><em>Акция действует с 1 декабря 2026 по 10 марта 2027 года. Новогодние ночи (30 декабря – 2 января) — по отдельной цене; номер Делюкс в акции не участвует.</em></p>';

        DB::table('akcii')->insert([
            'title'            => 'Gold Naftalan — акция «1+1»: второй гость бесплатно',
            'slug'             => self::PROMO,
            'description'      => 'Акция «1+1» в Gold Naftalan Hotel & Spa 5★ до 10 марта 2027: второй гость в номере — бесплатно. Лечение и 3-разовое питание включены, от 7 ночей.',
            'content'          => $content,
            'discount_percent' => null,
            'badge_text'       => '1+1',
            'valid_from'       => null,
            'valid_until'      => '2027-03-10',
            'sanatorium_name'  => 'Gold Naftalan',
            'service_id'       => $serviceId ?: null,
            'is_hot'           => false,
            'is_active'        => true,
            'sort_order'       => 100,
            'lang'             => 'ru',
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        $this->flush();
    }

    public function down(): void
    {
        if (Schema::hasTable('akcii')) {
            DB::table('akcii')->where('slug', self::PROMO)->delete();
        }
        $this->flush();
    }

    private function flush(): void
    {
        try {
            Cache::forget('announcement_bar_' . now('Asia/Baku')->toDateString());
        } catch (\Throwable) {
        }
    }
};
