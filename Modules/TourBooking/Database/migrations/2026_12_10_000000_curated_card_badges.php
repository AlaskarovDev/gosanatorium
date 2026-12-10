<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Sanatorium card badges written per sanatorium (facts from each sanatorium's own description).
 * Cards show the first 2 badges on every page, so these 2 go first.
 * Generic badges that were on almost every card («Рекомендуем», «Новый санаторий», «Нафталан»,
 * «Лучшая цена», old «Скидка N%») are removed. Factual feature badges (pool, transfer, pine park …)
 * stay after the 2 new ones: the catalog pool/transfer filters read them.
 * The old values are saved to storage/app/badge-backups/ and down() puts them back.
 */
return new class extends Migration
{
    private const BACKUP = 'badge-backups/2026_12_10_curated_card_badges.json';

    /** slug => the 2 card badges */
    private const CARD = [
        'borjomi-likani-health-spa-centre' => ['🏰 Дворец Романовых', '🌲 Парк 43 га'],
        'borjomi-palace-sanatoriy-2026' => ['🏛 С 1876 года', '💧 Вода «Боржоми»'],
        'chinar-hotel-spa-naftalan-2026' => ['🏅 Europe SPA', '🏊 Бассейн 25 м'],
        'ensana-sairme-north-5-sanatoriy-sairme-gruziya-2026' => ['✨ Открыт в 2026', '♨️ Термальные бассейны'],
        'garabagh-resort-spa-naftalan-2026' => ['🏊 Открытый бассейн', '🌲 Парк 13 га'],
        'gashalti-health-hotel-naftalan-2026' => ['🏅 Europe SPA', '🩺 УФБ и уколы CO₂'],
        'gold-naftalan-hotel-spa-2026' => ['🛁 19 нафталановых ванн', '🧖 SPA 400 м²'],
        'karvan-hotel-naftalan-2026' => ['💰 Выгодная цена', '🏡 Есть коттеджи'],
        'lankaran-springs-wellness-resort-2026' => ['♨️ Источники «Истису»', '🌴 Субтропики'],
        'legends-tskaltubo-spa-resort' => ['🍽 All Inclusive', '♨️ Радоновые воды'],
        'maricel-naftalan-center-baku-lechenie-2026' => ['🛁 Нафталан в Баку', '🧂 Дуздаг-терапия'],
        'nafta-sanatoriy-naftalan-2026' => ['✨ Открыт в 2024', '🛁 4-камерная ванна'],
        'naftalan-central-wellness-resort-2026' => ['✨ Открыт в 2023', '🧘 Йога и пилатес'],
        'nur-naftalan-sanatoriy-2026' => ['🌲 В сосновом парке', '🥗 Свой диетолог'],
        'park-naftalan-sanatoriy-2026' => ['✨ Открыт в 2022', '🍽 Всё включено'],
        'prometheus-tskaltubo-sanatoriy-2026' => ['♨️ Радоновые ванны', '⭐ Оценка гостей 9.1'],
        'sairme-hotels-and-resorts-2026' => ['🏅 ESPA курорт', '⛰ Высота 950 м'],
        'sanatoriy-absheron-baku-lechenie-2026' => ['✈️ 14 км от аэропорта', '🌿 Грязелечение'],
        'sanatoriy-bilgya-baku-lechenie-2026' => ['❤️ Кардиология', '🏖 Свой пляж'],
        'sanatoriy-guneshli-baku-lechenie-2026' => ['🧠 Неврология', '💧 Йодобромные ванны'],
        'sanatoriy-miras-baku-lechenie-2026' => ['🏡 Бутик, 24 номера', '🛁 Турецкий хаммам'],
        'shikhovo-sanatoriy-baku-lechenie-2026' => ['🌊 Берег Каспия', '♨️ Вода с 2000 м'],
        'sun-city-hotel-spa-naftalan-lechenie-2026' => ['✨ Открыт в 2023', '🧖 Три вида саун'],
    ];

    /** Generic badges that are removed. */
    private const DROP = '/рекоменду|recommend|новый санаторий|лучшая цена|скидка|^\W*нафталан\W*$/iu';

    private function text($b): string
    {
        return trim(is_array($b) ? (string) ($b['text'] ?? '') : (string) $b);
    }

    /** Text without emoji/punctuation, for duplicate checks. */
    private function key(string $t): string
    {
        return mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $t)));
    }

    public function up(): void
    {
        if (!Schema::hasColumn('services', 'badges')) {
            return;
        }
        $rows = DB::table('services')->whereIn('slug', array_keys(self::CARD))->get(['id', 'slug', 'badges']);

        if (!Storage::exists(self::BACKUP)) {
            Storage::put(self::BACKUP, json_encode($rows->mapWithKeys(fn ($r) => [$r->id => $r->badges])->all(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        }

        foreach ($rows as $r) {
            $card = self::CARD[$r->slug];
            $keys = array_map(fn ($t) => $this->key($t), $card);
            $new = array_map(fn ($t) => ['text' => $t, 'color' => ''], $card);

            $old = json_decode($r->badges ?? '[]', true);
            foreach (is_array($old) ? $old : [] as $b) {
                $t = $this->text($b);
                $k = $this->key($t);
                if ($t === '' || preg_match(self::DROP, $t) || in_array($k, $keys, true)) {
                    continue;
                }
                $keys[] = $k;
                $new[] = ['text' => $t, 'color' => is_array($b) ? (string) ($b['color'] ?? '') : ''];
            }

            DB::table('services')->where('id', $r->id)->update(['badges' => json_encode($new, JSON_UNESCAPED_UNICODE)]);
        }
    }

    public function down(): void
    {
        if (!Storage::exists(self::BACKUP)) {
            return;
        }
        foreach ((array) json_decode(Storage::get(self::BACKUP), true) as $id => $badges) {
            DB::table('services')->where('id', (int) $id)->update(['badges' => $badges]);
        }
    }
};
