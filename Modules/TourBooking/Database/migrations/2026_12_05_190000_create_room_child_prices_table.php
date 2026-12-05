<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Child prices by age (room × season × age range × nights range), see RoomPricing::quote().
 * price 0 = free without a bed, null = price on request.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('room_child_prices')) {
            Schema::create('room_child_prices', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->index();
                $table->unsignedBigInteger('season_id')->nullable()->index();
                $table->unsignedTinyInteger('age_from');
                $table->unsignedTinyInteger('age_to');
                $table->unsignedSmallInteger('min_nights')->default(1);
                $table->unsignedSmallInteger('max_nights')->nullable();
                $table->decimal('price', 10, 2)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('room_child_prices');
    }
};
