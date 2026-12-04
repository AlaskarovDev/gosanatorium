<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Borjomi Palace: a permanent 5% discount on every booking (confirmed by the sanatorium owner, 04.12.2026).
 * It is added as a stay discount rule without conditions (adds up with the 60-day early booking 10%),
 * and the «Скидка 5% на все пакеты — Боржоми Палас» promotion card hidden on 02.12 is shown again.
 * Nothing is created if an active unconditional 5% rule already exists. down() removes what up() did.
 */
return new class extends Migration
{
    private const BACKUP = 'backups/borjomi-permanent-5-2026-12-04.json';
    private const SERVICE = 'borjomi-palace-sanatoriy-2026';
    private const PROMO = 'borzhomi-skidka-5';

    public function up(): void
    {
        if (Storage::disk('local')->exists(self::BACKUP) || ! Schema::hasTable('service_stay_discounts')) {
            return;
        }
        $serviceId = DB::table('services')->where('slug', self::SERVICE)->value('id')
            ?: DB::table('services')->where('slug', 'like', '%borjomi-palace%')->where('slug', 'not like', '%skidka%')->value('id');
        if (! $serviceId) {
            return;
        }

        $backup = ['created_stay_id' => null, 'akcii' => []];
        DB::transaction(function () use ($serviceId, &$backup) {
            $exists = DB::table('service_stay_discounts')->where('service_id', $serviceId)->where('status', true)
                ->whereNull('min_nights')->whereNull('max_nights')->whereNull('min_days_before')
                ->where('percentage', 5)->exists();
            if (! $exists) {
                $backup['created_stay_id'] = DB::table('service_stay_discounts')->insertGetId([
                    'service_id'      => $serviceId,
                    'min_nights'      => null,
                    'max_nights'      => null,
                    'min_days_before' => null,
                    'percentage'      => 5,
                    'note'            => 'Постоянная скидка 5% на все пакеты',
                    'status'          => true,
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);
            }
            if (Schema::hasTable('akcii')) {
                $ids = DB::table('akcii')->where('slug', self::PROMO)->where('is_active', false)->pluck('id')->all();
                $backup['akcii'] = $ids;
                if ($ids !== []) {
                    DB::table('akcii')->whereIn('id', $ids)->update(['is_active' => true, 'updated_at' => now()]);
                }
            }
        });

        Storage::disk('local')->put(self::BACKUP, json_encode($backup, JSON_PRETTY_PRINT));
        FromPrice::flush();
        $this->forgetBanner();
    }

    public function down(): void
    {
        if (! Storage::disk('local')->exists(self::BACKUP)) {
            return;
        }
        $b = json_decode((string) Storage::disk('local')->get(self::BACKUP), true) ?: [];
        if (! empty($b['created_stay_id'])) {
            DB::table('service_stay_discounts')->where('id', $b['created_stay_id'])->delete();
        }
        if (! empty($b['akcii'])) {
            DB::table('akcii')->whereIn('id', $b['akcii'])->update(['is_active' => false]);
        }
        Storage::disk('local')->delete(self::BACKUP);
        FromPrice::flush();
        $this->forgetBanner();
    }

    private function forgetBanner(): void
    {
        try {
            Cache::forget('announcement_bar_' . now()->toDateString());
            Cache::forget('announcement_bar_' . now('Asia/Baku')->toDateString());
        } catch (\Throwable) {
        }
    }
};
