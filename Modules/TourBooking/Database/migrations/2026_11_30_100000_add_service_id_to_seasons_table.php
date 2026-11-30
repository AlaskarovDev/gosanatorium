<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Own seasons of a sanatorium: seasons.service_id (null = common season for all sanatoriums).
 * A sanatorium with at least one own active season uses only its own seasons.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('seasons') && ! Schema::hasColumn('seasons', 'service_id')) {
            Schema::table('seasons', function (Blueprint $table) {
                $table->unsignedBigInteger('service_id')->nullable()->after('id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('seasons') && Schema::hasColumn('seasons', 'service_id')) {
            Schema::table('seasons', function (Blueprint $table) {
                $table->dropIndex(['service_id']);
                $table->dropColumn('service_id');
            });
        }
    }
};
