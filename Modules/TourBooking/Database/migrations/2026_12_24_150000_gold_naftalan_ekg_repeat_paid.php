<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gold Naftalan (24.12.2026, from the office): one ECG is in the package, a second one is paid.
 *  - free list «ЭКГ» → «ЭКГ (1 раз)»
 *  - paid line «ЭКГ — 5 AZN …» → «Повторное ЭКГ — 5 AZN …»
 * Columns: included, excluded, description (service + translations). Idempotent;
 * previous values → storage/app/backups.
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
        $sCols = array_values(array_filter(['included', 'excluded', 'description'], fn ($c) => Schema::hasColumn('services', $c)));
        $hasTr = Schema::hasTable('service_translations');
        $tCols = $hasTr ? array_values(array_filter(['included', 'excluded', 'description'], fn ($c) => Schema::hasColumn('service_translations', $c))) : [];
        $trs = $hasTr && $tCols ? DB::table('service_translations')->where('service_id', $s->id)->get(array_merge(['id', 'locale'], $tCols)) : collect();

        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/gold_naftalan_ekg_repeat_' . date('Ymd_His') . '.json',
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

    /** Same markup as $raw, text swapped. */
    private function clone(string $raw, string $old, string $new): string
    {
        $pos = mb_strrpos($raw, $old);

        return $pos === false ? $new : mb_substr($raw, 0, $pos) . $new . mb_substr($raw, $pos + mb_strlen($old));
    }

    /** @param string[] $items */
    private function fixItems(array $items, callable $text): array
    {
        $out = [];
        foreach ($items as $i => $raw) {
            $t = $text($raw);
            if ($t === 'ЭКГ') {
                $raw = $this->clone($raw, 'ЭКГ', 'ЭКГ (1 раз)');
            } elseif (preg_match('/^ЭКГ\s*(—|-|–)\s*\d/u', $t) && str_contains($t, 'AZN')) {
                $pos = mb_strpos($raw, 'ЭКГ');
                $raw = mb_substr($raw, 0, $pos) . 'Повторное ' . mb_substr($raw, $pos);
            }
            $out[] = $raw;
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
        // Content update; previous values are in storage/app/backups/gold_naftalan_ekg_repeat_*.json.
    }
};
