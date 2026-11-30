<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Gashalti: replace the old «Цены — Gashalti …» heading + table in the description with the 2027 table.
 * The previous migration looked for the plain text «Сезон 1 (янв–апр, ноя–дек)»; the stored HTML uses
 * entities / other spacing, so this one matches the heading and the first table after it with a regex.
 * Old HTML is saved to storage/app/backups/.
 */
return new class extends Migration
{
    private const SLUG = 'gashalti-health-hotel-naftalan-2026';

    public function up(): void
    {
        $serviceId = DB::table('services')->where('slug', self::SLUG)->value('id');
        if (! $serviceId || ! Schema::hasTable('service_translations')) {
            return;
        }
        $prev = require __DIR__ . '/2026_11_30_100100_gashalti_2027_season_prices.php';
        $table = $prev::tableHtml();

        // <h3 …>Цены … Gashalti …</h3> (anything up to) the first </table>
        $re = '~<h3\b[^>]*>(?:(?!</h3>).)*?Цены(?:(?!</h3>).)*?</h3>\s*(?:<p\b(?:(?!</p>).)*</p>\s*)?<table\b.*?</table>~su';

        foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', 'locale', 'description']) as $tr) {
            $html = (string) $tr->description;
            if ($html === '' || str_contains($html, 'Цены 2027 — Gashalti')) {
                continue;
            }
            $new = preg_replace($re, $table, $html, 1, $count);
            if (! $count || $new === null) {
                continue;
            }
            Storage::disk('local')->put('backups/gashalti-description-' . $tr->locale . '-' . date('Ymd-His') . '.html', $html);
            DB::table('service_translations')->where('id', $tr->id)->update(['description' => $new]);
        }
    }

    public function down(): void
    {
    }
};
