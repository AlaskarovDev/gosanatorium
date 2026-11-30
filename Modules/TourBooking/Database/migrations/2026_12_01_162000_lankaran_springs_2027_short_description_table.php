<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Lankaran Springs: the old price table («Цены &mdash; Lankaran …») is in short_description («О санатории»),
 * not in description. Replaces that heading(s) … </table> block with the 2027 table (old HTML saved to storage/app/backups/).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('service_translations') || ! Schema::hasColumn('service_translations', 'short_description')) {
            return;
        }
        $serviceId = DB::table('services')->where('slug', 'lankaran-springs-wellness-resort-2026')->value('id');
        if (! $serviceId) {
            return;
        }
        $prices = require __DIR__ . '/2026_12_01_160000_lankaran_springs_2027_season_prices.php';
        $table = $prices::tableHtml();

        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', 'short_description']) as $tr) {
            $html = (string) $tr->short_description;
            if (str_contains($html, 'Цены 2027 — Lankaran')) {
                continue;
            }
            $marker = false;
            foreach (['Цены &mdash; Lankaran', 'Цены — Lankaran', 'Цены&nbsp;&mdash; Lankaran'] as $needle) {
                if (($marker = strpos($html, $needle)) !== false) {
                    break;
                }
            }
            if ($marker === false) {
                continue;
            }
            $start = strrpos(substr($html, 0, $marker), '<h');
            $end = strpos($html, '</table>', $marker);
            if ($start === false || $end === false || $marker - $start > 400) {
                continue;
            }
            $end += strlen('</table>');
            Storage::disk('local')->put('backups/lankaran-short-description-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
            DB::table('service_translations')->where('id', $tr->id)
                ->update(['short_description' => substr($html, 0, $start) . $table . substr($html, $end)]);
        }
    }

    public function down(): void
    {
        // The old HTML is in storage/app/backups/.
    }
};
