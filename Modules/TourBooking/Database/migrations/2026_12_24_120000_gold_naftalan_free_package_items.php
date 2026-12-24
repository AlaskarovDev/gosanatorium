<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gold Naftalan: weekly free medical package per the hotel's sheet (24.12.2026).
 * Adds to «Что включено» (included list and description list, all locales):
 *  - «ЭКГ» after the urine test
 *  - «УЗИ» → «УЗИ брюшной полости»
 *  - «Минеральная ванна» after physiotherapy (sheet: «Минеральная ванна или ванна с маслом нафталана»)
 * The paid «ЭКГ — 5 AZN» line is left as is. Idempotent; previous values → storage/app/backups.
 */
return new class extends Migration
{
    private const SLUG = 'gold-naftalan-hotel-spa-2026';

    public function up(): void
    {
        if (! Schema::hasTable('services')) {
            return;
        }
        $s = DB::table('services')->where('slug', self::SLUG)->first();
        if (! $s) {
            return;
        }
        $sCols = array_values(array_filter(['included', 'description'], fn ($c) => Schema::hasColumn('services', $c)));
        $hasTr = Schema::hasTable('service_translations');
        $tCols = $hasTr ? array_values(array_filter(['included', 'description'], fn ($c) => Schema::hasColumn('service_translations', $c))) : [];
        $trs = $hasTr && $tCols ? DB::table('service_translations')->where('service_id', $s->id)->get(array_merge(['id', 'locale'], $tCols)) : collect();

        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/gold_naftalan_free_package_' . date('Ymd_His') . '.json',
            json_encode(['service' => array_intersect_key((array) $s, array_flip(array_merge(['id'], $sCols))), 'translations' => $trs],
                JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $u = [];
        foreach ($sCols as $c) {
            if (is_string($s->$c) && ($new = $this->fix($s->$c)) !== $s->$c) {
                $u[$c] = $new;
            }
        }
        if ($u) {
            DB::table('services')->where('id', $s->id)->update($u);
        }
        foreach ($trs as $t) {
            $u = [];
            foreach ($tCols as $c) {
                if (is_string($t->$c) && ($new = $this->fix($t->$c)) !== $t->$c) {
                    $u[$c] = $new;
                }
            }
            if ($u) {
                DB::table('service_translations')->where('id', $t->id)->update($u);
            }
        }
    }

    private function text($item): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $item), ENT_QUOTES | ENT_HTML5, 'UTF-8')), " \u{00A0}✔");
    }

    private function isUrine(string $t): bool
    {
        return in_array($t, ['Общий анализ мочи', 'Анализ мочи'], true);
    }

    private function isPhysio(string $t): bool
    {
        return in_array($t, ['Физиотерапия (по назначению врача)', 'Физиотерапия (по назначению)'], true);
    }

    /** Same markup as $raw, text swapped. */
    private function clone(string $raw, string $old, string $new): string
    {
        $pos = mb_strrpos($raw, $old);

        return $pos === false ? $new : mb_substr($raw, 0, $pos) . $new . mb_substr($raw, $pos + mb_strlen($old));
    }

    /** @param string[] $items */
    private function fixItems(array $items, callable $text): array
    {
        $texts = array_map($text, $items);
        $hasEkg = in_array('ЭКГ', $texts, true);
        $hasMin = (bool) array_filter($texts, fn ($t) => str_starts_with($t, 'Минеральная ванна'));
        $out = [];
        foreach ($items as $i => $raw) {
            $t = $texts[$i];
            if ($t === 'УЗИ') {
                $raw = $this->clone($raw, 'УЗИ', 'УЗИ брюшной полости');
            }
            $out[] = $raw;
            if (! $hasEkg && $this->isUrine($t)) {
                $out[] = $this->clone($raw, $t, 'ЭКГ');
                $hasEkg = true;
            }
            if (! $hasMin && $this->isPhysio($t)) {
                $out[] = $this->clone($raw, 'Физиотерапия', 'Минеральная ванна');
                $hasMin = true;
            }
        }

        return $out;
    }

    private function fix(string $value): string
    {
        if (trim($value) === '') {
            return $value;
        }
        $arr = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($arr)) {
            if (array_filter($arr, fn ($i) => ! is_string($i))) {
                return $value;
            }
            $new = $this->fixItems(array_values($arr), fn ($i) => $this->text($i));

            return $new === array_values($arr) ? $value : json_encode($new, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        // HTML: only the «Что включено» list items (<li> / <p> holding exactly one item text).
        $parts = preg_split('/(<(li|p)\b[^>]*>.*?<\/\2>)/isu', $value, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $value;
        }
        // [text, item, tag-name, text, item, tag-name, ...]: drop the tag-name groups.
        $chunks = [];
        for ($i = 0, $n = count($parts); $i < $n; $i += 3) {
            $chunks[] = $parts[$i];
            if (isset($parts[$i + 1])) {
                $chunks[] = $parts[$i + 1];
            }
        }
        $new = $this->fixItems($chunks, fn ($c) => preg_match('/^<(li|p)\b/i', $c) ? $this->text($c) : "\0");

        return implode('', $new);
    }

    public function down(): void
    {
        // Content update; previous values are in storage/app/backups/gold_naftalan_free_package_*.json.
    }
};
