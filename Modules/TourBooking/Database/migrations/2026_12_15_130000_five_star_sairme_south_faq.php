<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Follow-up to 2026_12_15_120000_five_star_sanatoriums: the Sairme South FAQ (tour_itineraries) still said
 * «Sairme Hotels & Resorts 4★». Visible FAQ texts are changed to 5★.
 */
return new class extends Migration
{
    private const PAIRS = [
        ['Sairme Hotels &amp; Resorts 4★', 'Sairme Hotels &amp; Resorts 5★'],
        ['Sairme Hotels & Resorts 4★', 'Sairme Hotels & Resorts 5★'],
    ];

    public function up(): void
    {
        $this->swap(self::PAIRS);
    }

    public function down(): void
    {
        $this->swap(array_map(fn ($p) => [$p[1], $p[0]], self::PAIRS));
    }

    private function swap(array $pairs): void
    {
        if (! Schema::hasTable('tour_itineraries')) {
            return;
        }
        $pdo = DB::getPdo();
        foreach (['title', 'description'] as $col) {
            if (! Schema::hasColumn('tour_itineraries', $col)) {
                continue;
            }
            foreach ($pairs as [$from, $to]) {
                DB::table('tour_itineraries')->where($col, 'like', '%' . addcslashes($from, '%_\\') . '%')
                    ->update([$col => DB::raw('REPLACE(`' . $col . '`, ' . $pdo->quote($from) . ', ' . $pdo->quote($to) . ')')]);
            }
        }
    }
};
