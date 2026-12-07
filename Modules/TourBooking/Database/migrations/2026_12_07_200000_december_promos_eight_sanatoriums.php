<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * December promotions from the site owner (Telegram, 07.12.2026), each added as a card on «Акции»
 * and into room prices:
 *  - 10% («Скидки по датам», from today to the deadline): Nur Naftalan (31.12), Nafta (25.12), Gashalti (30.12),
 *    Chinar (30.12), Park Naftalan (25.12), Garabagh (30.12);
 *  - Sun City: «ночи в подарок» 6+1, 8+2, 10+3 from 5 January to the end of February 2027 (rows created only
 *    when an active identical offer is missing — one already exists from the 2027 price list);
 *  - Karvan: 6+1, 10+2 — no end date was given, so until 28.02.2027 (end of winter), editable in the admin panel.
 * Cards hide themselves after valid_until. down() removes everything created here (matched by NOTE / slugs).
 */
return new class extends Migration
{
    private const NOTE = 'Акции декабря 2026 (сообщение владельца 07.12.2026)';
    private const FROM = '2026-12-07';

    /** key => [exact slug, like fallback, display name] */
    private const SERVICES = [
        'nur'      => ['nur-naftalan-sanatoriy-2026', '%nur-naftalan%', 'Nur Naftalan'],
        'nafta'    => ['nafta-sanatoriy-naftalan-2026', 'nafta-sanatoriy%', 'Нафта'],
        'gashalti' => ['gashalti-health-hotel-naftalan-2026', '%gashalti%', 'Gashalti Health Hotel'],
        'sun_city' => ['sun-city-hotel-spa-naftalan-lechenie-2026', '%sun-city%', 'Sun City Hotel & SPA'],
        'chinar'   => ['chinar-hotel-spa-naftalan-2026', '%chinar%', 'Chinar Hotel & SPA'],
        'park'     => ['park-naftalan-sanatoriy-2026', '%park-naftalan%', 'Парк Нафталан'],
        'karvan'   => ['karvan-hotel-naftalan-2026', '%karvan%', 'Karvan Hotel'],
        'garabagh' => ['garabagh-resort-spa-naftalan-2026', '%garabagh-resort%', 'Garabagh Resort & SPA'],
    ];

    /** key => [until, %] */
    private const DATE_DISCOUNTS = [
        'nur'      => ['2026-12-31', 10],
        'nafta'    => ['2026-12-25', 10],
        'gashalti' => ['2026-12-30', 10],
        'chinar'   => ['2026-12-30', 10],
        'park'     => ['2026-12-25', 10],
        'garabagh' => ['2026-12-30', 10],
    ];

    /** key => [from, to, [[pay, free], ...]] */
    private const FREE_NIGHTS = [
        'sun_city' => ['2027-01-05', '2027-02-28', [[6, 1], [8, 2], [10, 3]]],
        'karvan'   => [self::FROM, '2027-02-28', [[6, 1], [10, 2]]],
    ];

    private const PERCENT_SLUGS = [
        'nur'      => 'nur-naftalan-skidka-10-do-31-dekabrya',
        'nafta'    => 'nafta-skidka-10-do-25-dekabrya',
        'gashalti' => 'gashalti-skidka-10-do-30-dekabrya',
        'chinar'   => 'chinar-skidka-10-do-30-dekabrya',
        'park'     => 'park-naftalan-skidka-10-do-25-dekabrya',
        'garabagh' => 'garabagh-skidka-10-do-30-dekabrya',
    ];
    private const SUN_CITY_SLUG = 'sun-city-nochi-v-podarok-yanvar-fevral-2027';
    private const KARVAN_SLUG = 'karvan-nochi-v-podarok-6-1-10-2';

    private const MONTHS = [12 => 'декабря', 1 => 'января', 2 => 'февраля'];

    public function up(): void
    {
        if (! Schema::hasTable('services')) {
            return;
        }
        $ids = [];
        foreach (self::SERVICES as $key => [$slug, $like]) {
            $id = DB::table('services')->where('slug', $slug)->value('id')
                ?: DB::table('services')->where('slug', 'like', $like)->where('slug', 'not like', '%skidka%')->value('id');
            if ($id) {
                $ids[$key] = (int) $id;
            }
        }
        if ($ids === []) {
            return;
        }
        $now = now();

        DB::transaction(function () use ($ids, $now) {
            if (Schema::hasTable('service_date_discounts')) {
                foreach (self::DATE_DISCOUNTS as $key => [$until, $pct]) {
                    if (! isset($ids[$key]) || DB::table('service_date_discounts')->where('service_id', $ids[$key])->where('note', self::NOTE)->exists()) {
                        continue;
                    }
                    DB::table('service_date_discounts')->insert([
                        'service_id' => $ids[$key], 'start_date' => self::FROM, 'end_date' => $until, 'percentage' => $pct,
                        'note' => self::NOTE, 'status' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }

            if (Schema::hasTable('service_free_night_offers')) {
                $hasFlag = Schema::hasColumn('service_free_night_offers', 'with_date_discount');
                foreach (self::FREE_NIGHTS as $key => [$from, $to, $packages]) {
                    if (! isset($ids[$key])) {
                        continue;
                    }
                    foreach ($packages as [$pay, $free]) {
                        $exists = DB::table('service_free_night_offers')->where('service_id', $ids[$key])->where('status', true)
                            ->where('pay_nights', $pay)->where('free_nights', $free)
                            ->where('start_date', '<=', $from)->where('end_date', '>=', $to)->exists();
                        if ($exists) {
                            continue;
                        }
                        $row = [
                            'service_id' => $ids[$key], 'start_date' => $from, 'end_date' => $to,
                            'pay_nights' => $pay, 'free_nights' => $free, 'price_season_id' => null,
                            'note' => self::NOTE, 'status' => true, 'created_at' => $now, 'updated_at' => $now,
                        ];
                        if ($hasFlag) {
                            $row['with_date_discount'] = false;
                        }
                        DB::table('service_free_night_offers')->insert($row);
                    }
                }
            }

            if (! Schema::hasTable('akcii')) {
                return;
            }
            $sort = 111;
            foreach ($this->cards() as $slug => [$key, $card]) {
                $sort++;
                if (! isset($ids[$key]) || DB::table('akcii')->where('slug', $slug)->exists()) {
                    continue;
                }
                DB::table('akcii')->insert($card + [
                    'slug' => $slug, 'sanatorium_name' => self::SERVICES[$key][2], 'service_id' => $ids[$key],
                    'valid_from' => null, 'is_hot' => false, 'is_active' => true, 'sort_order' => $sort, 'lang' => 'ru',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        });

        $this->flush();
    }

    /** @return array<string, array{0: string, 1: array<string, mixed>}> */
    private function cards(): array
    {
        $cards = [];
        foreach (self::PERCENT_SLUGS as $key => $slug) {
            [$until, $pct] = self::DATE_DISCOUNTS[$key];
            $name = self::SERVICES[$key][2];
            $date = $this->ruDate($until);
            $cards[$slug] = [$key, [
                'title' => "{$name} — скидка {$pct}% до {$date}",
                'description' => "{$name}: скидка {$pct}% при проживании до {$date}.",
                'content' => "<p>{$name}: скидка <strong>{$pct}%</strong> при проживании до <strong>{$date} 2026 года</strong>.</p>"
                    . "<p>Скидка уже учтена в цене номеров на сайте для ночей до {$date}.</p>",
                'discount_percent' => $pct, 'badge_text' => "−{$pct}%", 'valid_until' => $until,
            ]];
        }
        $cards[self::SUN_CITY_SLUG] = ['sun_city', [
            'title' => 'Sun City — ночи в подарок: 6+1, 8+2, 10+3',
            'description' => 'С 5 января до конца февраля 2027 года в Sun City Hotel & SPA: 6+1, 8+2 и 10+3 — ночи в подарок.',
            'content' => '<p>С <strong>5 января до конца февраля 2027 года</strong> в Sun City Hotel &amp; SPA действует акция «ночи в подарок»:</p>'
                . '<ul><li><strong>6+1</strong> — 1 ночь в подарок;</li><li><strong>8+2</strong> — 2 ночи в подарок;</li><li><strong>10+3</strong> — 3 ночи в подарок.</li></ul>'
                . '<p>Подарочные ночи уже учтены в цене номеров на сайте при заезде в этот период.</p>',
            'discount_percent' => null, 'badge_text' => '6+1 · 8+2 · 10+3', 'valid_until' => '2027-02-28',
        ]];
        $cards[self::KARVAN_SLUG] = ['karvan', [
            'title' => 'Karvan — ночи в подарок: 6+1, 10+2',
            'description' => 'Акция в Karvan Hotel: оплатите 6 ночей — седьмая в подарок, оплатите 10 — ещё 2 ночи в подарок.',
            'content' => '<p>В Karvan Hotel действует акция «ночи в подарок»:</p>'
                . '<ul><li><strong>6+1</strong> — 1 ночь в подарок;</li><li><strong>10+2</strong> — 2 ночи в подарок.</li></ul>'
                . '<p>Подарочные ночи уже учтены в цене номеров на сайте.</p>',
            'discount_percent' => null, 'badge_text' => '6+1 · 10+2', 'valid_until' => '2027-02-28',
        ]];

        return $cards;
    }

    private function ruDate(string $date): string
    {
        [, $m, $d] = array_map('intval', explode('-', $date));

        return $d . ' ' . self::MONTHS[$m];
    }

    public function down(): void
    {
        foreach (['service_date_discounts', 'service_free_night_offers'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->where('note', self::NOTE)->delete();
            }
        }
        if (Schema::hasTable('akcii')) {
            DB::table('akcii')->whereIn('slug', array_merge(array_values(self::PERCENT_SLUGS), [self::SUN_CITY_SLUG, self::KARVAN_SLUG]))->delete();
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
