<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Referral program «Приведи друга»: the referrer gets 3–5% (per sanatorium) of the friend's final booking total
 * as a bonus for their own booking. The friend always pays the normal price.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('referral_settings')) {
            Schema::create('referral_settings', function (Blueprint $table) {
                $table->id();
                $table->boolean('enabled')->default(true);
                $table->decimal('percent_min', 4, 1)->default(3);
                $table->decimal('percent_max', 4, 1)->default(5);
                $table->decimal('default_percent', 4, 1)->default(3);
                $table->unsignedSmallInteger('cookie_days')->default(90);
                $table->boolean('first_booking_only')->default(true);
                $table->boolean('allow_promotions')->default(true);
                $table->boolean('manual_approval')->default(true);
                $table->unsignedSmallInteger('validity_months')->default(12);
                $table->unsignedSmallInteger('yearly_limit')->default(20);
                $table->decimal('max_share_percent', 5, 2)->default(30);
                $table->timestamps();
            });
            DB::table('referral_settings')->insert(['created_at' => now(), 'updated_at' => now()]);
        }

        if (! Schema::hasColumn('services', 'referral_percent')) {
            Schema::table('services', function (Blueprint $table) {
                $table->decimal('referral_percent', 4, 1)->default(3);
            });
            // Until the owner changes them: 3% for every sanatorium
            DB::table('services')->update(['referral_percent' => 3]);
        }

        if (! Schema::hasTable('referral_codes')) {
            Schema::create('referral_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 16)->unique();
                $table->string('name')->nullable();
                $table->string('phone', 20)->index();
                $table->string('email')->nullable()->index();
                $table->string('locale', 8)->default('ru');
                $table->string('source', 16)->default('landing'); // booking | landing | admin
                $table->unsignedBigInteger('booking_id')->nullable()->index();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('referral_redemptions')) {
            Schema::create('referral_redemptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('referral_code_id')->index();
                $table->unsignedBigInteger('booking_id')->unique();
                $table->string('friend_name')->nullable();
                $table->string('friend_phone', 20)->nullable()->index();
                $table->string('friend_email')->nullable()->index();
                $table->unsignedBigInteger('sanatorium_id')->nullable()->index();
                $table->decimal('percent_snapshot', 4, 1)->default(0);
                $table->boolean('eligible')->default(false);
                $table->string('ineligible_reason')->nullable();
                $table->string('status', 16)->default('pending'); // pending | confirmed | completed | canceled
                $table->string('ip', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('referral_rewards')) {
            Schema::create('referral_rewards', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('referral_code_id')->index();
                $table->unsignedBigInteger('redemption_id')->nullable()->index();
                $table->decimal('base_total_usd', 10, 2)->default(0);
                $table->decimal('percent', 4, 1)->default(0);
                $table->decimal('amount_usd', 10, 2)->default(0);
                $table->string('currency', 3)->default('USD');
                $table->decimal('amount_currency', 12, 2)->default(0);
                $table->string('status', 16)->default('pending'); // pending | available | used | paid_out | expired | revoked
                $table->timestamp('expires_at')->nullable()->index();
                $table->unsignedBigInteger('used_booking_id')->nullable()->index();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->text('comment')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('referral_logs')) {
            Schema::create('referral_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->string('admin_name')->nullable();
                $table->string('action', 64);
                $table->string('subject_type', 32)->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->text('details')->nullable();
                $table->timestamps();
                $table->index(['subject_type', 'subject_id']);
            });
        }

        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'referral_code_id')) {
                $table->unsignedBigInteger('referral_code_id')->nullable()->index();
            }
            if (! Schema::hasColumn('bookings', 'rewards_applied_usd')) {
                $table->decimal('rewards_applied_usd', 10, 2)->default(0);
            }
            if (! Schema::hasColumn('bookings', 'final_price')) {
                $table->decimal('final_price', 10, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            foreach (['referral_code_id', 'rewards_applied_usd', 'final_price'] as $col) {
                if (Schema::hasColumn('bookings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
        if (Schema::hasColumn('services', 'referral_percent')) {
            Schema::table('services', fn (Blueprint $table) => $table->dropColumn('referral_percent'));
        }
        foreach (['referral_logs', 'referral_rewards', 'referral_redemptions', 'referral_codes', 'referral_settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
