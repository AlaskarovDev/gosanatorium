<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Borjomi Palace description: the price block said «early booking (2 months) — 10%».
 * The sanatorium owner (04.12.2026) says only a permanent 5% applies, so the sentence is replaced.
 * Old descriptions are saved to the backup; down() restores them.
 */
return new class extends Migration
{
    private const BACKUP = 'backups/borjomi-description-5-2026-12-04.json';
    private const OLD = 'Раннее бронирование (минимум за 2 месяца) — скидка 10%, предоплата 30% в течение месяца.';
    private const NEW = 'Постоянная скидка 5% на все пакеты.';

    public function up(): void
    {
        if (Storage::disk('local')->exists(self::BACKUP) || ! Schema::hasTable('service_translations')) {
            return;
        }
        $rows = DB::table('service_translations')->where('description', 'like', '%' . self::OLD . '%')->get(['id', 'description']);
        $backup = [];
        foreach ($rows as $row) {
            $backup[$row->id] = $row->description;
            DB::table('service_translations')->where('id', $row->id)
                ->update(['description' => str_replace(self::OLD, self::NEW, $row->description)]);
        }
        Storage::disk('local')->put(self::BACKUP, json_encode($backup, JSON_UNESCAPED_UNICODE));
    }

    public function down(): void
    {
        if (! Storage::disk('local')->exists(self::BACKUP)) {
            return;
        }
        $backup = json_decode((string) Storage::disk('local')->get(self::BACKUP), true) ?: [];
        foreach ($backup as $id => $description) {
            DB::table('service_translations')->where('id', $id)->update(['description' => $description]);
        }
        Storage::disk('local')->delete(self::BACKUP);
    }
};
