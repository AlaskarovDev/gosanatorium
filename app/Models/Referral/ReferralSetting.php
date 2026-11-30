<?php

declare(strict_types=1);

namespace App\Models\Referral;

use Illuminate\Database\Eloquent\Model;

/** Global settings of the «Приведи друга» program (one row). */
class ReferralSetting extends Model
{
    protected $table = 'referral_settings';

    protected $guarded = ['id'];

    protected $casts = [
        'enabled' => 'boolean',
        'percent_min' => 'float',
        'percent_max' => 'float',
        'default_percent' => 'float',
        'cookie_days' => 'integer',
        'first_booking_only' => 'boolean',
        'allow_promotions' => 'boolean',
        'manual_approval' => 'boolean',
        'validity_months' => 'integer',
        'yearly_limit' => 'integer',
        'max_share_percent' => 'float',
    ];

    public const DEFAULTS = [
        'enabled' => true,
        'percent_min' => 3,
        'percent_max' => 5,
        'default_percent' => 3,
        'cookie_days' => 90,
        'first_booking_only' => true,
        'allow_promotions' => true,
        'manual_approval' => true,
        'validity_months' => 12,
        'yearly_limit' => 20,
        'max_share_percent' => 30,
    ];

    private static ?self $current = null;

    public static function current(): self
    {
        if (self::$current === null) {
            self::$current = self::query()->first() ?? self::query()->create(self::DEFAULTS);
        }

        return self::$current;
    }

    public static function forget(): void
    {
        self::$current = null;
    }
}
