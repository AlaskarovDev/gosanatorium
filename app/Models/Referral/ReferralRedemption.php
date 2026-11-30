<?php

declare(strict_types=1);

namespace App\Models\Referral;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\TourBooking\App\Models\Booking;
use Modules\TourBooking\App\Models\Service;

/** A friend's booking made with a referral code. */
class ReferralRedemption extends Model
{
    protected $table = 'referral_redemptions';

    protected $fillable = [
        'referral_code_id', 'booking_id', 'friend_name', 'friend_phone', 'friend_email', 'sanatorium_id',
        'percent_snapshot', 'eligible', 'ineligible_reason', 'status', 'ip', 'user_agent',
    ];

    protected $casts = ['eligible' => 'boolean', 'percent_snapshot' => 'float'];

    public const STATUSES = ['pending' => 'Ожидает', 'confirmed' => 'Подтверждена', 'completed' => 'Завершена', 'canceled' => 'Отменена'];

    public function code(): BelongsTo
    {
        return $this->belongsTo(ReferralCode::class, 'referral_code_id');
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function sanatorium(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'sanatorium_id');
    }

    public function reward(): HasOne
    {
        return $this->hasOne(ReferralReward::class, 'redemption_id')->oldestOfMany();
    }
}
