<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * /akcii: one style for the promotion cards — «Offer — Sanatorium» titles and short, plain card texts
 * (no emoji, bullets or capitals). The full conditions stay on the promotion page: when a promotion had
 * no separate content, its old description is copied into content first, so nothing is lost there.
 * Karvan: November is over — the card now shows the December gift nights (6+1, 10+2).
 * Old values are saved to storage/app/akcii-texts-backup-2026-12-02.json; down() restores them.
 */
return new class extends Migration
{
    private const BACKUP = 'akcii-texts-backup-2026-12-02.json';

    private function texts(): array
    {
        return [
            'sun-city-osennyaya-kampaniya-skidka-do-10' => [
                'title' => 'Осенняя скидка до 10% — Sun City Naftalan',
                'description' => 'Скидка 5% при размещении одного гостя и 10% — для двоих и более. Проживание, питание и лечение включены.',
            ],
            'gold-naftalan-nochi-v-podarok-do-20-dekabrya' => [
                'title' => 'Ночи в подарок до 20 декабря — Gold Naftalan',
                'description' => 'Платите за 5, 8 или 12 ночей — отдыхаете на 2, 3 или 4 ночи дольше. Есть и акция «1+1».',
                'badge_text' => '5+2',
            ],
            'park-naftalan-skidka-15' => [
                'title' => 'Скидка 10% до 25 декабря — Парк Нафталан',
                'description' => 'Скидка 10% при бронировании до 25 декабря 2026 года. Нафталановое лечение и все процедуры включены.',
            ],
            'akciia-v-sanatorii-karabax-5-skidka-15' => [
                'title' => 'Скидка 15% от 10 ночей — Карабах 5*',
                'description' => 'Номера категории Стандарт и выше. Лечение по назначению врача, 3-разовое питание и трансфер из аэропорта Гянджи включены.',
            ],
            'karvan-noyabr-skidka-10-dekabr-podarki' => [
                'title' => 'Ночи в подарок в декабре: 6+1 и 10+2 — Карван',
                'description' => 'В декабре: 6 ночей + 1 ночь в подарок или 10 ночей + 2 ночи в подарок.',
                'content' => '<p>В декабре в санатории Карван действуют специальные пакеты:</p><ul><li>6 ночей + 1 ночь в подарок</li><li>10 ночей + 2 ночи в подарок</li></ul>',
                'badge_text' => '+1 / +2',
                'discount_percent' => null,
            ],
            'sairme-skidka-do-10-rannee-bronirovanie' => [
                'title' => 'Раннее бронирование: скидка до 10% — Саирме',
                'description' => 'Скидка 5% при бронировании за месяц до заезда и ещё 5% при проживании от 6 ночей.',
            ],
            'borzhomi-skidka-5' => [
                'title' => 'Скидка 5% на все пакеты — Боржоми',
            ],
            'gashalti-skidka-10-medicinskie-pakety' => [
                'title' => 'Скидка 10% на медицинские пакеты — Гашалты',
            ],
            'naftalan-central-pakety-6-1-i-10-2' => [
                'title' => 'Ночи в подарок: 6+1 и 10+2 — Нафталан Централ',
                'description' => '6 ночей + 1 ночь в подарок или 10 ночей + 2 ночи в подарок.',
            ],
            'chinar-skidka-10' => [
                'title' => 'Скидка 10% на все пакеты — Чинар',
            ],
        ];
    }

    public function up(): void
    {
        if (! Schema::hasTable('akcii') || Storage::disk('local')->exists(self::BACKUP)) {
            return;
        }
        $backup = [];
        foreach ($this->texts() as $slug => $new) {
            $row = DB::table('akcii')->where('slug', $slug)->first();
            if (! $row) {
                continue;
            }
            $fields = array_keys($new);
            if (isset($new['description']) && ! in_array('content', $fields, true)) {
                $fields[] = 'content';
                if (trim(strip_tags((string) $row->content)) === '' && trim((string) $row->description) !== '') {
                    // Keep the full old text on the promotion page.
                    $new['content'] = nl2br(e(trim((string) $row->description)), false);
                } else {
                    $new['content'] = $row->content;
                }
            }
            $backup[$slug] = [];
            foreach ($fields as $f) {
                $backup[$slug][$f] = $row->{$f} ?? null;
            }
            DB::table('akcii')->where('id', $row->id)->update($new + ['updated_at' => now()]);
        }
        Storage::disk('local')->put(self::BACKUP, json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $this->forgetBar();
    }

    public function down(): void
    {
        if (! Schema::hasTable('akcii') || ! Storage::disk('local')->exists(self::BACKUP)) {
            return;
        }
        $backup = json_decode(Storage::disk('local')->get(self::BACKUP), true) ?: [];
        foreach ($backup as $slug => $old) {
            DB::table('akcii')->where('slug', $slug)->update($old + ['updated_at' => now()]);
        }
        Storage::disk('local')->delete(self::BACKUP);
        $this->forgetBar();
    }

    private function forgetBar(): void
    {
        \Illuminate\Support\Facades\Cache::forget('announcement_bar_' . now('Asia/Baku')->toDateString());
    }
};
