<?php

use App\Support\GeorgiaTransfers;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Georgia (20.12.2026):
 *  - two Ensana Sairme North promotions (data from its page: −5% when booking 30 days ahead;
 *    −5% / −10% / −15% from 6 / 13 / 20 nights, discounts add up) — the sanatorium gives no end date;
 *  - the Borjomi Palace «−5%» promotion gets its conditions from its page (permanent 5% on all packages,
 *    free cancellation a month before arrival) and is shown first among the offers;
 *  - GoTrip links in sanatorium texts: the fixed date when=1784764800 (23.07.2026, in the past) is removed,
 *    p=gosanatorium is kept / added. The pages already render the fixed link; this cleans the stored texts.
 * Old values are saved to storage/app/backups/…; down() puts them back and removes the new promotions.
 */
return new class extends Migration
{
    private const BACKUP = 'backups/georgia-promos-gotrip-2026-12-20.json';
    private const ENSANA = 'ensana-sairme-north-5-sanatoriy-sairme-gruziya-2026';
    private const BORJOMI_PROMO = 'borzhomi-skidka-5';

    private function promos(): array
    {
        return [
            [
                'slug' => 'ensana-sairme-north-skidka-5-za-30-dney',
                'title' => 'Ensana Sairme North — −5% при бронировании за 30 дней',
                'badge_text' => '−5%',
                'discount_percent' => 5,
                'description' => 'Забронируйте Ensana Sairme North 5★ за 30 дней до заезда — скидка 5%. Суммируется со скидкой за длительное проживание.',
                'content' => '<p><strong>−5% при бронировании за 30 дней</strong> до заезда в Ensana Sairme North 5★ (Саирме, Грузия).</p>'
                    . '<p>Скидка суммируется со скидкой за длительное проживание: 6–12 ночей — 5%, 13–19 ночей — 10%, от 20 ночей — 15%.</p>'
                    . '<p>Условия санатория без даты окончания. Свободные номера и итоговую цену проверит менеджер.</p>',
                'sort_order' => 1,
            ],
            [
                'slug' => 'ensana-sairme-north-skidka-za-dlitelnoe-prozhivanie',
                'title' => 'Ensana Sairme North — −5% / −10% / −15% от 6 / 13 / 20 ночей',
                'badge_text' => '−5% / −10% / −15%',
                'discount_percent' => 15,
                'description' => 'Скидка за длительное проживание в Ensana Sairme North 5★: 6–12 ночей — 5%, 13–19 ночей — 10%, от 20 ночей — 15%. Скидки суммируются.',
                'content' => '<p>Скидка за длительное проживание в Ensana Sairme North 5★ (Саирме, Грузия):</p>'
                    . '<ul><li>6–12 ночей — 5%</li><li>13–19 ночей — 10%</li><li>20 ночей и больше — 15%</li></ul>'
                    . '<p><strong>Скидки суммируются:</strong> при бронировании за 30 дней до заезда — ещё 5%.</p>'
                    . '<p>Условия санатория без даты окончания. Свободные номера и итоговую цену проверит менеджер.</p>',
                'sort_order' => 2,
            ],
        ];
    }

    public function up(): void
    {
        if (Storage::disk('local')->exists(self::BACKUP) || ! Schema::hasTable('akcii') || ! Schema::hasTable('services')) {
            return;
        }
        $backup = ['created' => [], 'borjomi' => null, 'texts' => []];

        DB::transaction(function () use (&$backup) {
            // 1. Ensana Sairme North promotions
            $ensanaId = DB::table('services')->where('slug', self::ENSANA)->value('id');
            if ($ensanaId) {
                foreach ($this->promos() as $p) {
                    if (DB::table('akcii')->where('slug', $p['slug'])->exists()) {
                        continue;
                    }
                    $backup['created'][] = DB::table('akcii')->insertGetId($p + [
                        'sanatorium_name' => 'Ensana Sairme North',
                        'service_id' => $ensanaId,
                        'valid_from' => null,
                        'valid_until' => null,
                        'is_hot' => false,
                        'is_active' => true,
                        'lang' => 'ru',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // 2. Borjomi Palace −5%: conditions from its page
            $row = DB::table('akcii')->where('slug', self::BORJOMI_PROMO)->first();
            if ($row) {
                $backup['borjomi'] = (array) $row;
                DB::table('akcii')->where('id', $row->id)->update([
                    'title' => 'Боржоми Палас — постоянная скидка 5% на все пакеты',
                    'badge_text' => '−5%',
                    'discount_percent' => 5,
                    'description' => 'Постоянная скидка 5% на все пакеты в санатории Боржоми Палас. Бесплатная отмена — за месяц до заезда.',
                    'content' => '<p><strong>Постоянная скидка 5% на все пакеты</strong> в санатории Боржоми Палас (Borjomi Palace 4★, Боржоми, Грузия).</p>'
                        . '<p>Бесплатная отмена — за месяц до заезда. Минимальный срок — 7 ночей.</p>'
                        . '<p>Условия санатория без даты окончания. Свободные номера и итоговую цену проверит менеджер.</p>',
                    'is_active' => true,
                    'sort_order' => 0,
                    'updated_at' => now(),
                ]);
            }

            // 3. GoTrip links in sanatorium texts
            if (Schema::hasTable('service_translations')) {
                DB::table('service_translations')
                    ->where(function ($q) {
                        $q->where('description', 'like', '%gotrip%')->orWhere('short_description', 'like', '%gotrip%');
                    })
                    ->get(['id', 'description', 'short_description'])
                    ->each(function ($t) use (&$backup) {
                        $update = [];
                        foreach (['description', 'short_description'] as $col) {
                            $old = (string) $t->{$col};
                            $new = GeorgiaTransfers::fixHtml($old);
                            if ($new !== $old) {
                                $update[$col] = $new;
                                $backup['texts'][] = ['id' => $t->id, 'col' => $col, 'old' => $old];
                            }
                        }
                        if ($update) {
                            DB::table('service_translations')->where('id', $t->id)->update($update);
                        }
                    });
            }
        });

        Storage::disk('local')->put(self::BACKUP, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->forgetCaches();
    }

    public function down(): void
    {
        if (! Storage::disk('local')->exists(self::BACKUP)) {
            return;
        }
        $b = json_decode((string) Storage::disk('local')->get(self::BACKUP), true) ?: [];
        if (! empty($b['created'])) {
            DB::table('akcii')->whereIn('id', $b['created'])->delete();
        }
        if (! empty($b['borjomi']['id'])) {
            $old = array_intersect_key($b['borjomi'], array_flip(['title', 'badge_text', 'discount_percent', 'description', 'content', 'is_active', 'sort_order']));
            DB::table('akcii')->where('id', $b['borjomi']['id'])->update($old + ['updated_at' => now()]);
        }
        foreach ($b['texts'] ?? [] as $t) {
            DB::table('service_translations')->where('id', $t['id'])->update([$t['col'] => $t['old']]);
        }
        Storage::disk('local')->delete(self::BACKUP);
        $this->forgetCaches();
    }

    private function forgetCaches(): void
    {
        try {
            $day = now('Asia/Baku')->toDateString();
            foreach (['', '_ge', '_az', '_home'] as $suffix) {
                Cache::forget('announcement_bar_' . $day . $suffix);
            }
        } catch (\Throwable) {
        }
    }
};
