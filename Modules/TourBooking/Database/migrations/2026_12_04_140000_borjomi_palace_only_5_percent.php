<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Borjomi Palace: only the permanent 5% discount (sanatorium owner, 04.12.2026: "only 5%, no 10%").
 * Switches off every other active stay discount rule (the 60-day early booking 10%) and any active
 * date discount of Borjomi Palace. Switched-off ids are saved to the backup; down() switches them on again.
 */
return new class extends Migration
{
    private const BACKUP = 'backups/borjomi-only-5-2026-12-04.json';
    private const SERVICE = 'borjomi-palace-sanatoriy-2026';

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

        $backup = ['stay_discounts' => [], 'date_discounts' => []];
        DB::transaction(function () use ($serviceId, &$backup) {
            $ids = DB::table('service_stay_discounts')->where('service_id', $serviceId)->where('status', true)
                ->where(function ($q) {
                    $q->whereNotNull('min_nights')->orWhereNotNull('max_nights')->orWhereNotNull('min_days_before')
                        ->orWhere('percentage', '!=', 5);
                })
                ->pluck('id')->all();
            $backup['stay_discounts'] = $ids;
            if ($ids !== []) {
                DB::table('service_stay_discounts')->whereIn('id', $ids)->update(['status' => false, 'updated_at' => now()]);
            }
            if (Schema::hasTable('service_date_discounts')) {
                $ids = DB::table('service_date_discounts')->where('service_id', $serviceId)->where('status', true)->pluck('id')->all();
                $backup['date_discounts'] = $ids;
                if ($ids !== []) {
                    DB::table('service_date_discounts')->whereIn('id', $ids)->update(['status' => false]);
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
        if (! empty($b['stay_discounts'])) {
            DB::table('service_stay_discounts')->whereIn('id', $b['stay_discounts'])->update(['status' => true]);
        }
        if (! empty($b['date_discounts'])) {
            DB::table('service_date_discounts')->whereIn('id', $b['date_discounts'])->update(['status' => true]);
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
