<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner request (20.12.2026): the same Georgia entry rules on every Georgian sanatorium page as in the
 * «Поездка в Грузию: важно знать» block (App\Support\GeorgiaInfo).
 *  - «до 90 дней» (visa-free stay for Russians) → «до 365 дней»
 *  - old insurance minimum «$5 000 — амбулаторное, $30 000 — стационарное» → «не менее 30 000 лари (рекомендуем полис от $30 000)»
 *  - «штраф от 300 лари» → «штраф — 300 лари»
 * Only texts of sanatoriums in Georgia: service_translations.description / short_description and FAQ answers (tour_itineraries).
 * Previous values are saved to storage/app/backups before the update; down() restores them from that file.
 */
return new class extends Migration
{
    private const BACKUP_PREFIX = 'georgia_entry_texts_';

    public function up(): void
    {
        if (! Schema::hasTable('services') || ! Schema::hasTable('destinations')) {
            return;
        }
        $destIds = DB::table('destinations')->get()
            ->filter(fn ($d) => preg_match('/груз|georgia|gürcüstan/iu', trim(($d->country ?? '') . ' ' . ($d->name ?? ''))))
            ->pluck('id')->all();
        if (! $destIds) {
            return;
        }
        $ids = DB::table('services')->whereIn('destination_id', $destIds)->pluck('id')->all();
        if (! $ids) {
            return;
        }

        $tr = Schema::hasTable('service_translations')
            ? DB::table('service_translations')->whereIn('service_id', $ids)->get(['id', 'description', 'short_description'])
            : collect();
        $it = Schema::hasTable('tour_itineraries')
            ? DB::table('tour_itineraries')->whereIn('service_id', $ids)->get(['id', 'title', 'description'])
            : collect();

        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/' . self::BACKUP_PREFIX . date('Ymd_His') . '.json', json_encode([
            'service_translations' => $tr,
            'tour_itineraries' => $it,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        foreach ($tr as $row) {
            $upd = [];
            foreach (['description', 'short_description'] as $col) {
                $new = self::fix($row->{$col});
                if ($new !== $row->{$col}) {
                    $upd[$col] = $new;
                }
            }
            if ($upd) {
                DB::table('service_translations')->where('id', $row->id)->update($upd);
            }
        }
        foreach ($it as $row) {
            $new = self::fix($row->description);
            if ($new !== $row->description) {
                DB::table('tour_itineraries')->where('id', $row->id)->update(['description' => $new]);
            }
        }
    }

    public function down(): void
    {
        $files = glob(storage_path('app/backups/' . self::BACKUP_PREFIX . '*.json')) ?: [];
        sort($files);
        $file = end($files);
        if (! $file) {
            return;
        }
        $data = json_decode((string) file_get_contents($file), true) ?: [];
        foreach ($data['service_translations'] ?? [] as $row) {
            DB::table('service_translations')->where('id', $row['id'])
                ->update(['description' => $row['description'], 'short_description' => $row['short_description']]);
        }
        foreach ($data['tour_itineraries'] ?? [] as $row) {
            DB::table('tour_itineraries')->where('id', $row['id'])->update(['description' => $row['description']]);
        }
    }

    public static function fix(?string $html): ?string
    {
        if ($html === null || $html === '') {
            return $html;
        }
        $sp = '(?:\s|&nbsp;|&#160;|\x{00A0}|\x{202F})';
        // sentence with both old minimums ($5 000 … $30 000) → one sentence with the current rule
        $html = preg_replace(
            '/(?<=^|[.!?:>])(\s*)[^.!?<>]*?5' . $sp . '?000[^.<>]*?30' . $sp . '?000[^.<>]*\./u',
            '$1Покрытие — не менее 30 000 лари на весь срок поездки (рекомендуем полис от \$30 000).',
            $html
        ) ?? $html;
        $html = preg_replace('/штраф' . $sp . '+от' . $sp . '+300' . $sp . '+лари/u', 'штраф — 300 лари', $html) ?? $html;
        $html = preg_replace('/до' . $sp . '+90' . $sp . '+дней/u', 'до 365 дней', $html) ?? $html;

        return $html;
    }
};
