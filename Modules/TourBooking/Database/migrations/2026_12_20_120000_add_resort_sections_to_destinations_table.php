<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Resort pages (/hotels/{slug}): three editable text sections under the cards —
 * «Чем лечат в …», «Как добраться», «Когда ехать».
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('destinations')) {
            return;
        }
        Schema::table('destinations', function (Blueprint $table) {
            foreach (['text_treatment', 'text_travel', 'text_season'] as $c) {
                if (!Schema::hasColumn('destinations', $c)) {
                    $table->longText($c)->nullable();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('destinations', function (Blueprint $table) {
            foreach (['text_treatment', 'text_travel', 'text_season'] as $c) {
                if (Schema::hasColumn('destinations', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
