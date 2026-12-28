<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Client (2026-12-28): remove the old 2026 price PDFs from sanatorium pages, keep only 2027 ones.
 * Removes the service_price_lists rows whose label is a 2026 price list (Borjomi Palace, Chinar,
 * Garabagh, Lankaran Springs, Legends Tskaltubo). The PDF files stay in public/uploads, and the
 * deleted rows are saved to storage/app/backups, so they can be restored.
 */
return new class extends Migration
{
    private const FILES = [
        'borjomi-palace-sanatoriy-2026-price-2026-06-09-12-38-18-8313.pdf', // Прайс-лист на проживание и лечение 2026
        'borjomi-palace-sanatoriy-2026-price-2026-06-09-12-38-42-6364.pdf', // Прайс-лист на тарифы Завтрак и Полупансион 2026
        'chinar-hotel-spa-naftalan-2026-price-2026-06-09-10-38-05-1726.pdf', // Прайс-лист на проживание с 03.12.2025 по 29.12.2026
        'chinar-hotel-spa-naftalan-2026-price-2026-06-09-10-38-31-5660.pdf', // Пакет ТЕРАПЕВТИЧЕСКИЙ ПРЕМИУМ с 03.12.2025 по 29.12.2026
        'chinar-hotel-spa-naftalan-2026-price-2026-06-09-10-39-01-9102.pdf', // Пакет ОПОРНО-ДВИГАТЕЛЬНЫЙ с 03.12.2025 по 29.12.2026
        'chinar-hotel-spa-naftalan-2026-price-2026-06-09-10-40-33-2255.pdf', // Прайс с 01.07.2026г. по 30.09.2026г
        'chinar-hotel-spa-naftalan-2026-price-2026-06-09-10-40-53-6165.pdf', // Прайс с 06.01.2026г. по 30.06.2026г. и с 01.10.2026г. по 30.12.2026г
        'garabagh-resort-spa-naftalan-2026-price-2026-06-09-11-08-31-2041.pdf', // Прайс-лист на проживание 2025-2026гг.
        'garabagh-resort-spa-naftalan-2026-price-2026-06-09-11-09-01-3661.pdf', // Пакет СТАНДАРТНЫЙ 2025-2026гг.
        'garabagh-resort-spa-naftalan-2026-price-2026-06-09-11-09-26-7677.pdf', // Пакет МЕТАБОЛИЧЕСКИЙ 2025-2026гг.
        'garabagh-resort-spa-naftalan-2026-price-2026-06-09-11-10-10-8074.pdf', // Пакет ТЕРАПЕВТИЧЕСКИЙ ПРЕМИУМ 2025-2026гг.
        'lankaran-springs-wellness-resort-2026-price-2026-06-09-12-51-22-3580.pdf', // Пакет Стандарт с 05.01.2026 по 30.12.2026
        'lankaran-springs-wellness-resort-2026-price-2026-06-09-12-51-42-7629.pdf', // Пакет Премиум с 05.01.2026 по 30.12.2026
        'lankaran-springs-wellness-resort-2026-price-2026-06-09-12-52-02-5507.pdf', // Пакет Лечение артроза с 05.01.2026 по 30.12.2026
        'legends-tskaltubo-spa-resort-price-2026-06-08-09-44-09-7716.pdf', // Прайс-лист на проживание и оздоровительные программы (от 7 ночей) 2026
        'legends-tskaltubo-spa-resort-price-2026-06-08-09-45-28-6595.pdf', // Прайс-лист на проживание и оздоровительные программы (от 3 до 6 ночей) 2026
        'legends-tskaltubo-spa-resort-price-2026-06-08-09-46-10-7276.pdf', // Прайс-лист на проживание с завтраком 2026
    ];

    public function up(): void
    {
        if (! Schema::hasTable('service_price_lists')) {
            return;
        }

        $rows = DB::table('service_price_lists')->get()->filter(function ($row) {
            $label = (string) ($row->label ?? '');
            $byFile = in_array(basename((string) $row->file_path), self::FILES, true);
            $byLabel = str_contains($label, '2026') && ! str_contains($label, '2027');

            return $byFile || $byLabel;
        });

        if ($rows->isEmpty()) {
            return;
        }

        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/price_lists_2026_removed_' . date('Ymd_His') . '.json',
            json_encode($rows->values(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        DB::table('service_price_lists')->whereIn('id', $rows->pluck('id')->all())->delete();
    }

    public function down(): void
    {
        // Rows are in storage/app/backups/price_lists_2026_removed_*.json
    }
};
