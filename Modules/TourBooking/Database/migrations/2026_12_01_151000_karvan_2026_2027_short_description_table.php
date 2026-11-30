<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Karvan: the old price table («Низкий сезон ноя – май») is in short_description («О санатории»), not in description,
 * so 2026_12_01_150000 did not replace it. Same replacement here for short_description (old HTML saved to storage/app/backups/).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('service_translations') || ! Schema::hasColumn('service_translations', 'short_description')) {
            return;
        }
        $serviceId = DB::table('services')->where('slug', 'karvan-hotel-naftalan-2026')->value('id');
        if (! $serviceId) {
            return;
        }
        $previous = require __DIR__ . '/2026_12_01_150000_karvan_2026_2027_prices.php';

        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', 'short_description']) as $tr) {
            $html = (string) $tr->short_description;
            if (str_contains($html, 'Цены 2026–2027 — Karvan')) {
                continue;
            }
            $marker = strpos($html, 'Низкий');
            if ($marker === false) {
                continue;
            }
            $table = strrpos(substr($html, 0, $marker), '<table');
            $end = strpos($html, '</table>', $marker);
            if ($table === false || $end === false) {
                continue;
            }
            $start = $table;
            $heading = strrpos(substr($html, 0, $table), '<h');
            if ($heading !== false && $table - $heading < 400) {
                $start = $heading;
            }
            $h3 = strrpos(substr($html, 0, $start), '<h3');
            if ($h3 !== false && $start - $h3 < 400 && str_contains(substr($html, $h3, $start - $h3), 'Цены')) {
                $start = $h3;
            }
            $end += strlen('</table>');
            Storage::disk('local')->put('backups/karvan-short-description-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
            DB::table('service_translations')->where('id', $tr->id)
                ->update(['short_description' => substr($html, 0, $start) . $previous::tableHtml() . substr($html, $end)]);
        }
    }

    public function down(): void
    {
        // The old HTML is in storage/app/backups/.
    }
};
