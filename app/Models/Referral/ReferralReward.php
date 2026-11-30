<?php

declare(strict_types=1);

namespace App\Models\Referral;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bonus of a referrer (USD). Used only by admin as a discount on the referrer's own booking. */
class ReferralReward extends Model
{
    protected $table = 'referral_rewards';

    protected $fillable = [
        'referral_code_id', 'redemption_id', 'base_total_usd', 'percent', 'amount_usd', 'currency', 'amount_currency',
        'status', 'expires_at', 'used_booking_id', 'approved_by', 'approved_at', 'comment',
    ];

    protected $casts = [
        'base_total_usd' => 'float',
        'percent' => 'float',
        'amount_usd' => 'float',
        'amount_currency' => 'float',
        'expires_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public const STATUSES = [
        'pending' => 'Ожидает одобрения',
        'available' => 'Доступен',
        'used' => 'Использован',
        'paid_out' => 'Выплачено',
        'expired' => 'Истёк',
        'revoked' => 'Отозван',
    ];

    public function code(): BelongsTo
    {
        return $this->belongsTo(ReferralCode::class, 'referral_code_id');
    }

    public function redemption(): BelongsTo
    {
        return $this->belongsTo(ReferralRedemption::class, 'redemption_id');
    }

    public function scopeAvailable($query)
    {
        return $query->where('status', 'available')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }
}
