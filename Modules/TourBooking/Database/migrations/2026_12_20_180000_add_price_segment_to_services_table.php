<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Price segment «Эконом / Комфорт / Премиум»: manual override per sanatorium.
 * NULL = automatic by the «от» price (App\Support\PriceSegment).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('services') || Schema::hasColumn('services', 'price_segment')) {
            return;
        }
        Schema::table('services', function (Blueprint $table) {
            $table->string('price_segment', 16)->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('services', 'price_segment')) {
            Schema::table('services', function (Blueprint $table) {
                $table->dropColumn('price_segment');
            });
        }
    }
};
