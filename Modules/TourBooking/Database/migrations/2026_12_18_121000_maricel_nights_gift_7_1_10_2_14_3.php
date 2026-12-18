<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Maricel Naftalan Center — campaign from the centre (Telegram, 18.12.2026): for bookings made until the end of
 * December 2026, stays in December – March: 7+1, 10+2, 14+3 (pay 7/10/14 nights, 1/2/3 nights free).
 *  - service_free_night_offers: stays 1 Dec 2026 – 31 Mar 2027, book_until 31 Dec 2026. The nights are priced with
 *    the length-of-stay tier of the paid nights (7+1 → «7–10 nights» price), see RoomPricing::offerQuote().
 *  - An offer block at the top of the description (ru/az/en), a card on «Акции» (hides itself after 31 Dec).
 * Old descriptions → storage/app/backups/. down() removes the offers, the card and the block.
 */
return new class extends Migration
{
    private const NOTE = 'Maricel: акция 7+1, 10+2, 14+3 (бронирование до 31.12.2026, проживание до 31.03.2027)';
    private const SLUG = 'maricel-naftalan-center-baku-lechenie-2026';
    private const AKCII_SLUG = 'maricel-nochi-v-podarok-7-1-10-2-14-3';
    private const MARK = 'gs-offer-maricel-7-1';
    private const PACKAGES = [[7, 1], [10, 2], [14, 3]];

    public function up(): void
    {
        if (! Schema::hasTable('services')) {
            return;
        }
        $serviceId = DB::table('services')->where('slug', self::SLUG)->value('id')
            ?: DB::table('services')->where('slug', 'like', '%maricel%')->where('slug', 'not like', '%skidka%')->orderBy('id')->value('id');
        if (! $serviceId) {
            return;
        }
        $serviceId = (int) $serviceId;
        $now = now();

        DB::transaction(function () use ($serviceId, $now) {
            if (Schema::hasTable('service_free_night_offers')) {
                $hasFlag = Schema::hasColumn('service_free_night_offers', 'with_date_discount');
                $hasBookUntil = Schema::hasColumn('service_free_night_offers', 'book_until');
                foreach (self::PACKAGES as [$pay, $free]) {
                    if (DB::table('service_free_night_offers')->where('service_id', $serviceId)->where('note', self::NOTE)
                        ->where('pay_nights', $pay)->where('free_nights', $free)->exists()) {
                        continue;
                    }
                    $row = [
                        'service_id' => $serviceId, 'start_date' => '2026-12-01', 'end_date' => '2027-03-31',
                        'pay_nights' => $pay, 'free_nights' => $free, 'price_season_id' => null,
                        'note' => self::NOTE, 'status' => true, 'created_at' => $now, 'updated_at' => $now,
                    ];
                    if ($hasFlag) {
                        $row['with_date_discount'] = false;
                    }
                    if ($hasBookUntil) {
                        $row['book_until'] = '2026-12-31';
                    }
                    DB::table('service_free_night_offers')->insert($row);
                }
            }
            $this->addDescriptionBlock($serviceId);
            $this->addCard($serviceId, $now);
        });

        $this->flush();
    }

    public function down(): void
    {
        if (Schema::hasTable('service_free_night_offers')) {
            DB::table('service_free_night_offers')->where('note', self::NOTE)->delete();
        }
        if (Schema::hasTable('akcii')) {
            DB::table('akcii')->where('slug', self::AKCII_SLUG)->delete();
        }
        if (Schema::hasTable('service_translations')) {
            foreach (DB::table('service_translations')->where('description', 'like', '%' . self::MARK . '%')->get(['id', 'description']) as $tr) {
                $html = (string) $tr->description;
                $start = strpos($html, '<div class="gs-offer ' . self::MARK . '"');
                $end = $start === false ? false : strpos($html, '</div>', $start);
                if ($end !== false) {
                    DB::table('service_translations')->where('id', $tr->id)
                        ->update(['description' => substr($html, 0, $start) . substr($html, $end + strlen('</div>'))]);
                }
            }
        }
        $this->flush();
    }

    private function addDescriptionBlock(int $serviceId): void
    {
        if (! Schema::hasTable('service_translations')) {
            return;
        }
        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', 'description']) as $tr) {
            $html = (string) $tr->description;
            if (trim($html) === '' || str_contains($html, self::MARK)) {
                continue;
            }
            Storage::disk('local')->put('backups/maricel-offer-7-1-description-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
            DB::table('service_translations')->where('id', $tr->id)
                ->update(['description' => self::blockHtml((string) $tr->locale) . $html]);
        }
    }

    private function addCard(int $serviceId, $now): void
    {
        if (! Schema::hasTable('akcii') || DB::table('akcii')->where('slug', self::AKCII_SLUG)->exists()) {
            return;
        }
        $row = [
            'slug' => self::AKCII_SLUG,
            'title' => 'Maricel — ночи в подарок: 7+1, 10+2, 14+3',
            'description' => 'При бронировании до 31 декабря 2026 года: 7+1, 10+2 и 14+3 — ночи в подарок с декабря по март.',
            'content' => '<p>При бронировании <strong>до 31 декабря 2026 года</strong> в Maricel Naftalan Center действует акция «ночи в подарок» '
                . 'на проживание в <strong>декабре, январе, феврале и марте</strong>:</p>'
                . '<ul><li><strong>7+1</strong> — при бронировании 7 ночей 1 ночь в подарок;</li>'
                . '<li><strong>10+2</strong> — при бронировании 10 ночей 2 ночи в подарок;</li>'
                . '<li><strong>14+3</strong> — при бронировании 14 ночей 3 ночи в подарок.</li></ul>'
                . '<p>Подарочные ночи уже учтены в цене номеров на сайте при проживании до 31 марта 2027 года.</p>',
            'discount_percent' => null, 'badge_text' => '7+1 · 10+2 · 14+3', 'valid_until' => '2026-12-31',
            'sanatorium_name' => 'Maricel Naftalan Center', 'service_id' => $serviceId,
            'valid_from' => null, 'is_hot' => false, 'is_active' => true, 'sort_order' => 100, 'lang' => 'ru',
            'created_at' => $now, 'updated_at' => $now,
        ];
        $columns = Schema::getColumnListing('akcii');
        DB::table('akcii')->insert(array_intersect_key($row, array_flip($columns)));
    }

    public static function blockHtml(string $locale): string
    {
        $t = match ($locale) {
            'az' => [
                'h' => 'Aksiya 7+1, 10+2, 14+3 — dekabr – mart',
                'li' => ['7 gecə bron edin — 1 gecə hədiyyə', '10 gecə bron edin — 2 gecə hədiyyə', '14 gecə bron edin — 3 gecə hədiyyə'],
                'p' => '31 dekabr 2026-cı ilədək edilən bronlara aiddir, yaşayış dekabr, yanvar, fevral və mart aylarında (31 mart 2027-dək).',
                's' => 'Hədiyyə gecələr saytda otaq qiymətində avtomatik nəzərə alınır.',
            ],
            'en' => [
                'h' => 'Offer 7+1, 10+2, 14+3 — December – March',
                'li' => ['book 7 nights — 1 night free', 'book 10 nights — 2 nights free', 'book 14 nights — 3 nights free'],
                'p' => 'For bookings made until 31 December 2026, stays in December, January, February and March (until 31 March 2027).',
                's' => 'The free nights are already included in the room prices on the site.',
            ],
            default => [
                'h' => 'Акция 7+1, 10+2, 14+3 — декабрь – март',
                'li' => ['бронируете 7 ночей — 1 ночь в подарок', 'бронируете 10 ночей — 2 ночи в подарок', 'бронируете 14 ночей — 3 ночи в подарок'],
                'p' => 'Для бронирований до 31 декабря 2026 года, проживание в декабре, январе, феврале и марте (до 31 марта 2027 года).',
                's' => 'Подарочные ночи уже учтены в цене номеров на сайте.',
            ],
        };
        $items = '';
        foreach (self::PACKAGES as $i => [$pay, $free]) {
            $items .= '<li><strong>' . $pay . ' + ' . $free . '</strong> — ' . $t['li'][$i] . '</li>';
        }

        return '<div class="gs-offer ' . self::MARK . '" style="border:2px solid #f59e0b;border-radius:10px;padding:14px 16px;margin:0 0 18px">'
            . '<h3>' . $t['h'] . '</h3><ul>' . $items . '</ul><p>' . $t['p'] . '</p><p><small>' . $t['s'] . '</small></p></div>';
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
