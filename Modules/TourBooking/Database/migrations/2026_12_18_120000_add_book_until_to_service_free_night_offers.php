<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «Ночи в подарок»: last day the offer can be booked (e.g. Maricel: bookings until 31 December 2026 for stays
 * until 31 March 2027). Null = no limit (all existing offers keep working as before).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_free_night_offers') && ! Schema::hasColumn('service_free_night_offers', 'book_until')) {
            Schema::table('service_free_night_offers', function (Blueprint $table) {
                $table->date('book_until')->nullable()->after('end_date');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('service_free_night_offers') && Schema::hasColumn('service_free_night_offers', 'book_until')) {
            Schema::table('service_free_night_offers', function (Blueprint $table) {
                $table->dropColumn('book_until');
            });
        }
    }
};
