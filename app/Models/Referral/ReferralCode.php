<?php

declare(strict_types=1);

namespace App\Models\Referral;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReferralCode extends Model
{
    protected $table = 'referral_codes';

    protected $fillable = ['code', 'name', 'phone', 'email', 'locale', 'source', 'booking_id', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public const SOURCES = ['booking' => 'Бронирование', 'landing' => 'Страница программы', 'admin' => 'Админ'];

    public function redemptions(): HasMany
    {
        return $this->hasMany(ReferralRedemption::class, 'referral_code_id');
    }

    public function rewards(): HasMany
    {
        return $this->hasMany(ReferralReward::class, 'referral_code_id');
    }

    /** https://gosanatorium.com/ru/?ref=CODE */
    public function link(): string
    {
        $root = app()->runningInConsole() ? (string) config('app.url') : request()->getSchemeAndHttpHost();

        return rtrim($root, '/') . '/' . ($this->locale ?: 'ru') . '/?ref=' . $this->code;
    }
}
