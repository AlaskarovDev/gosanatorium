<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «Ночи в подарок» offers per sanatorium (6+1, 8+2, 10+3): see ServiceFreeNightOffer.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_free_night_offers')) {
            return;
        }

        Schema::create('service_free_night_offers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_id')->index();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('pay_nights');
            $table->unsignedSmallInteger('free_nights');
            $table->unsignedBigInteger('price_season_id')->nullable();
            $table->string('note')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_free_night_offers');
    }
};
