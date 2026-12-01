<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The 5% Borjomi promotion belongs to Borjomi Palace, not Borjomi Likani: the old seeder matched the
 * first service with "borjomi" in its slug. Re-link it to Borjomi Palace and name it so on the card.
 * down() puts the old Likani link and texts back.
 */
return new class extends Migration
{
    private const PROMO = 'borzhomi-skidka-5';
    private const SERVICE = 'borjomi-palace-sanatoriy-2026';
    private const LIKANI = 'borjomi-likani-health-spa-centre';

    public function up(): void
    {
        if (! Schema::hasTable('akcii') || ! Schema::hasTable('services')) {
            return;
        }
        $serviceId = DB::table('services')->where('slug', self::SERVICE)->value('id');
        if (! $serviceId) {
            return;
        }
        $row = DB::table('akcii')->where('slug', self::PROMO)->first();
        if (! $row) {
            return;
        }
        $update = [
            'service_id' => $serviceId,
            'sanatorium_name' => 'Боржоми Палас',
            'title' => 'Скидка 5% на все пакеты — Боржоми Палас',
            'description' => 'Скидка 5% на все пакеты в санатории Боржоми Палас.',
            'content' => '<p>Скидка 5% на все пакеты в санатории Боржоми Палас (Borjomi Palace).</p>',
            'updated_at' => now(),
        ];
        // A Likani photo set by hand on the promotion would still show the wrong hotel.
        if (is_string($row->image ?? null) && str_contains($row->image, 'likani')) {
            $update['image'] = null;
        }
        DB::table('akcii')->where('id', $row->id)->update($update);
        Cache::forget('announcement_bar_' . now('Asia/Baku')->toDateString());
    }

    public function down(): void
    {
        if (! Schema::hasTable('akcii') || ! Schema::hasTable('services')) {
            return;
        }
        $likaniId = DB::table('services')->where('slug', self::LIKANI)->value('id');
        DB::table('akcii')->where('slug', self::PROMO)->update([
            'service_id' => $likaniId,
            'sanatorium_name' => 'Боржоми',
            'title' => 'Скидка 5% на все пакеты — Боржоми',
            'description' => 'Специальное предложение — скидка 5% на все пакеты в санатории Боржоми.',
            'updated_at' => now(),
        ]);
        Cache::forget('announcement_bar_' . now('Asia/Baku')->toDateString());
    }
};
