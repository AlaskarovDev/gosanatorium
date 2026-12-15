<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner request (15.12.2026): these sanatoriums are 5★ on every page —
 * Sairme North, Sairme South (Sairme Hotels & Resorts), Gashalti, Chinar, Lankaran Springs, Garabagh.
 *  1) services.stars = 5 (card stars, catalog «★» filter, comparison table).
 *  2) Sairme South was named «Sairme Hotels & Resorts 4★»: visible texts (title, descriptions, akcii, blogs)
 *     are changed to 5★. SEO fields (seo_title/seo_description/seo_keywords) are NOT touched.
 * down(): restores the previous stars values; text replacement is reverted 5★ → 4★ for the Sairme South name only.
 */
return new class extends Migration
{
    private const SLUG_PATTERNS = [
        '%sairme-north%',
        '%sairme-hotels%',
        '%sairme-south%',
        '%gashalti%',
        '%chinar%',
        '%lankaran-springs%',
        '%garabagh%',
    ];

    private const NAME_PAIRS = [
        ['Sairme Hotels &amp; Resorts 4★', 'Sairme Hotels &amp; Resorts 5★'],
        ['Sairme Hotels & Resorts 4★', 'Sairme Hotels & Resorts 5★'],
        ['Sairme Hotels &amp; Resorts 4*', 'Sairme Hotels &amp; Resorts 5*'],
        ['Sairme Hotels & Resorts 4*', 'Sairme Hotels & Resorts 5*'],
    ];

    private const TEXT_COLUMNS = [
        'service_translations' => ['title', 'description', 'short_description', 'included', 'excluded', 'amenities', 'facilities', 'rules', 'safety', 'cancellation_policy'],
        'blog_translations' => ['title', 'description'],
        'akcii' => ['title', 'description', 'content', 'sanatorium_name'],
    ];

    public function up(): void
    {
        if (Schema::hasTable('services') && Schema::hasColumn('services', 'stars')) {
            $q = DB::table('services')->where(function ($w) {
                foreach (self::SLUG_PATTERNS as $p) {
                    $w->orWhere('slug', 'like', $p);
                }
            });
            if (Schema::hasTable('stars_backup_20261215') === false) {
                Schema::create('stars_backup_20261215', function ($t) {
                    $t->unsignedBigInteger('service_id')->primary();
                    $t->unsignedTinyInteger('stars')->nullable();
                });
                foreach ((clone $q)->get(['id', 'stars']) as $row) {
                    DB::table('stars_backup_20261215')->insert(['service_id' => $row->id, 'stars' => $row->stars]);
                }
            }
            $q->update(['stars' => 5]);
        }

        $this->replaceNames(self::NAME_PAIRS);
    }

    public function down(): void
    {
        if (Schema::hasTable('stars_backup_20261215')) {
            foreach (DB::table('stars_backup_20261215')->get() as $row) {
                DB::table('services')->where('id', $row->service_id)->update(['stars' => $row->stars]);
            }
            Schema::drop('stars_backup_20261215');
        }
        $this->replaceNames(array_map(fn ($p) => [$p[1], $p[0]], self::NAME_PAIRS));
    }

    private function replaceNames(array $pairs): void
    {
        foreach (self::TEXT_COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach ($columns as $col) {
                if (! Schema::hasColumn($table, $col)) {
                    continue;
                }
                foreach ($pairs as [$from, $to]) {
                    DB::table($table)->where($col, 'like', '%' . addcslashes($from, '%_\\') . '%')
                        ->update([$col => DB::raw('REPLACE(`' . $col . '`, ' . DB::getPdo()->quote($from) . ', ' . DB::getPdo()->quote($to) . ')')]);
                }
            }
        }
    }
};
