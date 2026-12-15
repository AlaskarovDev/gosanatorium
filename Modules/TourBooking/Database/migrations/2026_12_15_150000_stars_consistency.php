<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner request (15.12.2026): every page must show the same hotel category for each sanatorium.
 * services.stars (card stars, «★» filter, «5 звёзд» destination page, compare table) is aligned with
 * the category written in each sanatorium's own title/description:
 *  - Naftalan Central: 5 → 4 (all texts say 4★; it was wrongly listed on «Нафталан 5 звёзд»).
 *  - Gold Naftalan, Borjomi Likani: empty → 5 (texts say 5★).
 *  - Sanatoriums whose texts say 4★ but had no stars value: empty → 4.
 * The six 5★ sanatoriums from 2026_12_15_120000 are untouched. Maricel (no category anywhere) stays empty.
 * down(): restores previous values from stars_backup_20261215b.
 */
return new class extends Migration
{
    private const STARS = [
        'naftalan-central-wellness-resort-2026' => 4,
        'gold-naftalan-hotel-spa-2026' => 5,
        'borjomi-likani-health-spa-centre' => 5,
        'karvan-hotel-naftalan-2026' => 4,
        'nafta-sanatoriy-naftalan-2026' => 4,
        'nur-naftalan-sanatoriy-2026' => 4,
        'park-naftalan-sanatoriy-2026' => 4,
        'sun-city-hotel-spa-naftalan-lechenie-2026' => 4,
        'sanatoriy-absheron-baku-lechenie-2026' => 4,
        'sanatoriy-bilgya-baku-lechenie-2026' => 4,
        'sanatoriy-guneshli-baku-lechenie-2026' => 4,
        'sanatoriy-miras-baku-lechenie-2026' => 4,
        'shikhovo-sanatoriy-baku-lechenie-2026' => 4,
        'borjomi-palace-sanatoriy-2026' => 4,
        'legends-tskaltubo-spa-resort' => 4,
        'prometheus-tskaltubo-sanatoriy-2026' => 4,
    ];

    public function up(): void
    {
        if (! Schema::hasTable('services') || ! Schema::hasColumn('services', 'stars')) {
            return;
        }
        if (! Schema::hasTable('stars_backup_20261215b')) {
            Schema::create('stars_backup_20261215b', function ($t) {
                $t->unsignedBigInteger('service_id')->primary();
                $t->unsignedTinyInteger('stars')->nullable();
            });
            foreach (DB::table('services')->whereIn('slug', array_keys(self::STARS))->get(['id', 'stars']) as $row) {
                DB::table('stars_backup_20261215b')->insert(['service_id' => $row->id, 'stars' => $row->stars]);
            }
        }
        foreach (self::STARS as $slug => $stars) {
            DB::table('services')->where('slug', $slug)->update(['stars' => $stars]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('stars_backup_20261215b')) {
            foreach (DB::table('stars_backup_20261215b')->get() as $row) {
                DB::table('services')->where('id', $row->service_id)->update(['stars' => $row->stars]);
            }
            Schema::drop('stars_backup_20261215b');
        }
    }
};
