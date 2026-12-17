<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Sun City Hotel & Spa Naftalan — offer 6+1, 8+2, 10+3 (5 January – 28 February 2027) is now sold at the
 * low (mid) season 2027 prices instead of the high season ones (letter from Sun City, 17 December 2026).
 * Example: Superior, 1 guest 133 AZN × 6 = 798 AZN; 2 guests 220 AZN × 6 = 1320 AZN; 1 night free.
 * Only new bookings: stored bookings keep their price.
 *  - service_free_night_offers: price_season_id → Sun City season 1 January – 31 May 2027.
 *  - The offer block of the description (all locales) and the /akcii card text are updated.
 */
return new class extends Migration
{
    private const SLUG = 'sun-city-hotel-spa-naftalan-lechenie-2026';
    private const MARK = 'Акция 6+1, 8+2, 10+3';
    private const AKCII_SLUG = 'sun-city-nochi-v-podarok-yanvar-fevral-2027';

    public function up(): void
    {
        if (! Schema::hasTable('services')) {
            return;
        }
        $serviceId = DB::table('services')->where('slug', self::SLUG)->value('id')
            ?: DB::table('services')->where('slug', 'like', '%sun-city%')->where('slug', 'not like', '%skidka%')->value('id');
        if (! $serviceId) {
            return;
        }

        DB::transaction(function () use ($serviceId) {
            if (Schema::hasTable('service_free_night_offers') && Schema::hasColumn('seasons', 'service_id')) {
                $low = DB::table('seasons')->where('service_id', $serviceId)
                    ->whereDate('start_date', '2027-01-01')->whereDate('end_date', '2027-05-31')->value('id');
                DB::table('service_free_night_offers')->where('service_id', $serviceId)
                    ->whereDate('start_date', '>=', '2027-01-01')->whereDate('end_date', '<=', '2027-03-31')
                    ->update([
                        'price_season_id' => $low ?: null,
                        'note' => 'Sun City: акция 6+1, 8+2, 10+3 (5 янв – 28 фев 2027, цены низкого сезона 2027)',
                        'updated_at' => now(),
                    ]);
            }
            $this->updateDescription((int) $serviceId);
            $this->updateAkcii();
        });

        try {
            FromPrice::flush();
        } catch (\Throwable) {
        }
    }

    public function down(): void
    {
        // Old texts are saved to storage/app/backups/; the offer can be switched back in the admin (price season).
    }

    private function updateDescription(int $serviceId): void
    {
        if (! Schema::hasTable('service_translations')) {
            return;
        }
        $columns = ['description'];
        if (Schema::hasColumn('service_translations', 'short_description')) {
            $columns[] = 'short_description';
        }
        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(array_merge(['id', 'locale'], $columns)) as $tr) {
            foreach ($columns as $column) {
                $html = (string) $tr->{$column};
                $start = strpos($html, '<div class="gs-offer"');
                if ($start === false) {
                    continue;
                }
                $end = strpos($html, '</div>', $start);
                if ($end === false) {
                    continue;
                }
                $end += strlen('</div>');
                $block = substr($html, $start, $end - $start);
                if (! str_contains($block, self::MARK) || str_contains($block, 'низкого сезона')) {
                    continue;
                }
                Storage::disk('local')->put('backups/sun-city-offer-low-' . $column . '-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
                DB::table('service_translations')->where('id', $tr->id)
                    ->update([$column => substr($html, 0, $start) . self::blockHtml() . substr($html, $end)]);
            }
        }
    }

    private function updateAkcii(): void
    {
        if (! Schema::hasTable('akcii')) {
            return;
        }
        $row = DB::table('akcii')->where('slug', self::AKCII_SLUG)->first(['id', 'content']);
        if (! $row || str_contains((string) $row->content, 'низкого сезона')) {
            return;
        }
        DB::table('akcii')->where('id', $row->id)->update([
            'content' => '<p>С <strong>5 января до конца февраля 2027 года</strong> в Sun City Hotel &amp; SPA действует акция «ночи в подарок»:</p>'
                . '<ul><li><strong>6+1</strong> — 1 ночь в подарок;</li><li><strong>8+2</strong> — 2 ночи в подарок;</li><li><strong>10+3</strong> — 3 ночи в подарок.</li></ul>'
                . '<p>Акция действует по тарифам <strong>низкого сезона 2027 года</strong>. Пример (номер Superior): для одного гостя 133 AZN × 6 ночей = 798 AZN, '
                . 'для двух гостей 220 AZN × 6 ночей = 1320 AZN — седьмая ночь в подарок.</p>'
                . '<p>Подарочные ночи уже учтены в цене номеров на сайте при заезде в этот период.</p>',
            'updated_at' => now(),
        ]);
    }

    public static function blockHtml(): string
    {
        $usd = fn (int|float $azn) => '<span dir="ltr">$' . number_format(round($azn / 1.70, 2), 2, '.', '') . '</span>';

        return '<div class="gs-offer" style="border:2px solid #f59e0b;border-radius:10px;padding:14px 16px;margin:0 0 18px">'
            . '<h3>' . self::MARK . ' — 5 января – 28 февраля 2027</h3>'
            . '<ul>'
            . '<li><strong>6 + 1</strong> — оплачиваете 6 ночей, 1 ночь в подарок</li>'
            . '<li><strong>8 + 2</strong> — оплачиваете 8 ночей, 2 ночи в подарок</li>'
            . '<li><strong>10 + 3</strong> — оплачиваете 10 ночей, 3 ночи в подарок</li>'
            . '</ul>'
            . '<p>Акция действует по тарифам низкого сезона 2027 года. Пример (стандартный номер Superior):</p>'
            . '<ul>'
            . '<li>для одного гостя — ' . $usd(133) . ' за ночь; 6 ночей × ' . $usd(133) . ' = ' . $usd(798) . ', 1 ночь в подарок;</li>'
            . '<li>для двух гостей — ' . $usd(220) . ' за ночь; 6 ночей × ' . $usd(220) . ' = ' . $usd(1320) . ', 1 ночь в подарок.</li>'
            . '</ul>'
            . '<p>В подарок от отеля — 2 посещения соляной комнаты (Salt Room).</p>'
            . '<p><small>При выборе дат с 5 января по 28 февраля 2027 года (от 7 ночей) цена со скидкой рассчитывается автоматически.</small></p>'
            . '</div>';
    }
};
