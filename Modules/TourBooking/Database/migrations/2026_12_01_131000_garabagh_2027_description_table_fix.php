<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Garabagh: the old description header is «Низкий сезон&nbsp;ноябрь» (non-breaking space), so the
 * 2027 price migration did not find it. Replace the old «Цены — Garabagh …» block with the 2027 table.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('service_translations') || ! Schema::hasTable('services')) {
            return;
        }
        $serviceId = DB::table('services')->where('slug', 'garabagh-resort-spa-naftalan-2026')->value('id');
        if (! $serviceId) {
            return;
        }
        $prices = require __DIR__ . '/2026_12_01_130000_garabagh_2027_season_prices.php';
        $new = $prices::tableHtml();

        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', 'description']) as $tr) {
            $html = (string) $tr->description;
            if (str_contains($html, 'Цены 2027 — Garabagh')) {
                continue;
            }
            $marker = strpos($html, 'Низкий сезон');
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
            Storage::disk('local')->put('backups/garabagh-description-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
            DB::table('service_translations')->where('id', $tr->id)
                ->update(['description' => substr($html, 0, $start) . $new . substr($html, $end)]);
        }

        FromPrice::flush();
    }

    public function down(): void
    {
    }
};
