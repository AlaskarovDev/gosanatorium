<?php

declare(strict_types=1);

namespace App\Services\Referral;

use App\Models\Referral\ReferralCode;
use App\Models\Referral\ReferralLog;
use App\Models\Referral\ReferralRedemption;
use App\Models\Referral\ReferralReward;
use App\Models\Referral\ReferralSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;
use Modules\TourBooking\App\Models\Booking;
use Modules\TourBooking\App\Models\Service;

/**
 * «Приведи друга»: codes, attribution, eligibility, bonuses (rules 2.1–2.11 of the task).
 * The friend's price is never changed here.
 */
class ReferralService
{
    public const COOKIE = 'gs_ref';

    /** A–Z and 2–9 without O, I, 0, 1. */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public const COUNTRIES = [
        'RU' => ['Россия', '+7'],
        'KZ' => ['Казахстан', '+7'],
        'UZ' => ['Узбекистан', '+998'],
        'AZ' => ['Азербайджан', '+994'],
        'GE' => ['Грузия', '+995'],
    ];

    /** Booking form «Страна» value → phone region. */
    private const COUNTRY_NAMES = [
        'россия' => 'RU', 'russia' => 'RU', 'казахстан' => 'KZ', 'kazakhstan' => 'KZ', 'узбекистан' => 'UZ',
        'uzbekistan' => 'UZ', 'азербайджан' => 'AZ', 'azerbaijan' => 'AZ', 'грузия' => 'GE', 'georgia' => 'GE',
        'беларусь' => 'BY', 'belarus' => 'BY', 'кыргызстан' => 'KG', 'киргизия' => 'KG', 'украина' => 'UA',
        'турция' => 'TR', 'израиль' => 'IL', 'германия' => 'DE', 'таджикистан' => 'TJ', 'туркменистан' => 'TM',
    ];

    public const REASONS = [
        'program_off' => 'Программа выключена',
        'code_inactive' => 'Код неактивен',
        'self_referral' => 'Свой код: телефон или e-mail совпадает с пригласившим',
        'not_first_booking' => 'Не первое бронирование гостя',
        'percent_zero' => 'Для санатория бонус 0%',
        'promotion' => 'Бронь с акцией (акции исключены в настройках)',
        'yearly_limit' => 'Лимит друзей пригласившего за год исчерпан',
    ];

    private static ?bool $ready = null;

    /** Tables exist (migration applied). Everything is skipped silently until then. */
    public static function ready(): bool
    {
        if (self::$ready === null) {
            try {
                self::$ready = Schema::hasTable('referral_rewards') && Schema::hasColumn('bookings', 'referral_code_id');
            } catch (\Throwable) {
                self::$ready = false;
            }
        }

        return self::$ready;
    }

    public static function resetReady(): void
    {
        self::$ready = null;
    }

    public function settings(): ReferralSetting
    {
        return ReferralSetting::current();
    }

    public function enabled(): bool
    {
        return self::ready() && $this->settings()->enabled;
    }

    // ---------------------------------------------------------------- codes

    public static function normalizeCode(?string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    }

    public static function codeLooksValid(string $code): bool
    {
        return (bool) preg_match('/^GS[' . self::ALPHABET . ']{5}$/', $code);
    }

    public function generateCode(): string
    {
        do {
            $code = 'GS';
            for ($i = 0; $i < 5; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (ReferralCode::where('code', $code)->exists());

        return $code;
    }

    /** Active code by its text (case-insensitive), or null. */
    public function findActiveCode(?string $code): ?ReferralCode
    {
        $code = self::normalizeCode($code);
        if (! self::ready() || ! self::codeLooksValid($code)) {
            return null;
        }

        return ReferralCode::where('code', $code)->where('is_active', true)->first();
    }

    /** E.164 (+79161234567) or null when the number is not valid. */
    public static function normalizePhone(?string $raw, ?string $region = null): ?string
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }
        $region = strtoupper($region ?: 'RU');
        $util = PhoneNumberUtil::getInstance();
        try {
            $candidate = $raw;
            // «00994…» → «+994…»
            if (str_starts_with(preg_replace('/[^\d+]/', '', $raw), '00')) {
                $candidate = '+' . substr(preg_replace('/\D/', '', $raw), 2);
            }
            $number = $util->parse($candidate, $region);
            if ($util->isValidNumber($number)) {
                return $util->format($number, PhoneNumberFormat::E164);
            }
        } catch (\Throwable) {
        }

        return null;
    }

    /** Normalized phone, or «+digits» as a last resort (never empty when there are digits). */
    public static function phoneOrDigits(?string $raw, ?string $region = null): ?string
    {
        $e164 = self::normalizePhone($raw, $region);
        if ($e164) {
            return $e164;
        }
        $digits = preg_replace('/\D/', '', (string) $raw);

        return $digits !== '' ? '+' . substr($digits, 0, 18) : null;
    }

    public static function regionFromCountry(?string $country): ?string
    {
        $key = mb_strtolower(trim((string) $country));

        return self::COUNTRY_NAMES[$key] ?? (isset(self::COUNTRIES[strtoupper($key)]) ? strtoupper($key) : null);
    }

    /** Rule 2.1: one active code per phone; returns the existing one or creates a new one. */
    public function createOrGetCode(?string $name, string $phoneE164, ?string $email, string $source, ?int $bookingId = null, string $locale = 'ru'): ReferralCode
    {
        $email = $email ? mb_strtolower(trim($email)) : null;
        $existing = ReferralCode::where('phone', $phoneE164)->where('is_active', true)->orderBy('id')->first();
        if ($existing) {
            $dirty = false;
            if (! $existing->email && $email) {
                $existing->email = $email;
                $dirty = true;
            }
            if (! $existing->name && $name) {
                $existing->name = $name;
                $dirty = true;
            }
            if ($dirty) {
                $existing->save();
            }

            return $existing;
        }

        return ReferralCode::create([
            'code' => $this->generateCode(),
            'name' => $name ? mb_substr(trim($name), 0, 255) : null,
            'phone' => $phoneE164,
            'email' => $email,
            'locale' => $locale ?: 'ru',
            'source' => $source,
            'booking_id' => $bookingId,
            'is_active' => true,
        ]);
    }

    // ---------------------------------------------------------- attribution

    /**
     * Called on booking submit inside the same DB transaction as the booking.
     * Creates the guest's own code (rule 2.1a) and, when a referral code was given, the redemption
     * with the eligibility result (rule 2.4). Never throws to the caller and never changes the price.
     *
     * @return array{own: ?ReferralCode, redemption: ?ReferralRedemption}
     */
    public function onBookingCreated(Booking $booking, ?string $code, bool $hasPromotion, ?string $region = null, ?string $ip = null, ?string $userAgent = null): array
    {
        $result = ['own' => null, 'redemption' => null];
        if (! self::ready()) {
            return $result;
        }

        $phone = self::phoneOrDigits($booking->customer_phone, $region);

        // The guest's own code for the thank-you page (created even when the program is off for a sanatorium)
        if ($phone && $this->settings()->enabled) {
            try {
                $result['own'] = DB::transaction(fn () => $this->createOrGetCode($booking->customer_name, $phone, $booking->customer_email, 'booking', (int) $booking->id));
            } catch (\Throwable $e) {
                Log::warning('Referral own code failed: ' . $e->getMessage());
            }
        }

        $refCode = $this->findActiveCode($code);
        if (! $refCode) {
            return $result;
        }
        // A code owned by the same phone is not an «invitation» but still recorded as not eligible below.

        try {
            $result['redemption'] = DB::transaction(function () use ($booking, $refCode, $phone, $hasPromotion, $ip, $userAgent) {
                $service = Service::find($booking->service_id);
                $percent = (float) ($service->referral_percent ?? 0);
                [$eligible, $reason] = $this->checkEligibility($booking, $refCode, $phone, $hasPromotion, $percent);

                $redemption = ReferralRedemption::create([
                    'referral_code_id' => $refCode->id,
                    'booking_id' => $booking->id,
                    'friend_name' => $booking->customer_name,
                    'friend_phone' => $phone,
                    'friend_email' => $booking->customer_email ? mb_strtolower(trim($booking->customer_email)) : null,
                    'sanatorium_id' => $booking->service_id,
                    'percent_snapshot' => $percent,
                    'eligible' => $eligible,
                    'ineligible_reason' => $reason,
                    'status' => 'pending',
                    'ip' => $ip,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                ]);
                $booking->forceFill(['referral_code_id' => $refCode->id])->saveQuietly();

                return $redemption;
            });
        } catch (\Throwable $e) {
            Log::error('Referral redemption failed: ' . $e->getMessage());
        }

        return $result;
    }

    /** Promotion on the booking (1+1 / sanatorium or date discount / stay discount / coupon), recalculated by the booking calculator. */
    public function bookingHasPromotion(Booking $booking, $room = null): bool
    {
        if ((float) $booking->discount_amount > 0 || trim((string) $booking->coupon_code) !== '') {
            return true;
        }
        try {
            $room ??= $booking->room;
            if (! $room || ! $booking->check_in_date || ! $booking->check_out_date) {
                return false;
            }
            $room->loadMissing(\Modules\TourBooking\App\Services\RoomPricing::eagerLoads());
            $quote = (new \Modules\TourBooking\App\Services\RoomPricing())->quote(
                $room, $booking->check_in_date, $booking->check_out_date, min(4, max(1, (int) $booking->adults)), (int) $booking->children
            );

            return (bool) ($quote['has_discount'] ?? false);
        } catch (\Throwable $e) {
            Log::warning('Referral promotion check: ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Rule 2.4. Returns [eligible, reason-key|null].
     *
     * @return array{0: bool, 1: ?string}
     */
    public function checkEligibility(Booking $booking, ReferralCode $code, ?string $friendPhone, bool $hasPromotion, float $percent): array
    {
        $s = $this->settings();
        if (! $s->enabled) {
            return [false, 'program_off'];
        }
        if (! $code->is_active) {
            return [false, 'code_inactive'];
        }
        $friendEmail = mb_strtolower(trim((string) $booking->customer_email));
        if (($friendPhone && self::samePhone($friendPhone, $code->phone)) || ($friendEmail !== '' && $code->email && $friendEmail === mb_strtolower($code->email))) {
            return [false, 'self_referral'];
        }
        if ($s->first_booking_only && $this->hasEarlierBooking($booking, $friendPhone, $friendEmail)) {
            return [false, 'not_first_booking'];
        }
        if ($percent <= 0) {
            return [false, 'percent_zero'];
        }
        if (! $s->allow_promotions && $hasPromotion) {
            return [false, 'promotion'];
        }
        if ($s->yearly_limit > 0 && $this->friendsThisYear($code) >= $s->yearly_limit) {
            return [false, 'yearly_limit'];
        }

        return [true, null];
    }

    public static function samePhone(?string $a, ?string $b): bool
    {
        $a = preg_replace('/\D/', '', (string) $a);
        $b = preg_replace('/\D/', '', (string) $b);

        return $a !== '' && $a === $b;
    }

    /** Any other booking (except cancelled) with the same phone or e-mail. */
    public function hasEarlierBooking(Booking $booking, ?string $phone, string $email): bool
    {
        $q = Booking::query()->where('id', '<>', $booking->id)->where('booking_status', '<>', 'cancelled');
        if ($email !== '' && (clone $q)->whereRaw('LOWER(customer_email) = ?', [$email])->exists()) {
            return true;
        }
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (strlen($digits) >= 7) {
            $tail = substr($digits, -7);
            $stripped = "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(customer_phone, ' ', ''), '-', ''), '(', ''), ')', ''), '+', ''), '.', '')";
            $candidates = (clone $q)->whereNotNull('customer_phone')->whereRaw($stripped . ' LIKE ?', ['%' . $tail])->pluck('customer_phone');
            foreach ($candidates as $p) {
                $pd = preg_replace('/\D/', '', (string) $p);
                // Same number with or without the country code / trunk prefix (8…, 0…)
                $local = ltrim($pd, '0');
                if (strlen($local) === 11 && $local[0] === '8') {
                    $local = substr($local, 1); // Russian trunk prefix 8…
                }
                if ($pd === $digits || (strlen($local) >= 9 && str_ends_with($digits, $local)) || (strlen($digits) >= 9 && str_ends_with($pd, $digits))) {
                    return true;
                }
                $norm = self::normalizePhone($p, null);
                if ($norm && self::samePhone($norm, $phone)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function friendsThisYear(ReferralCode $code): int
    {
        return ReferralRedemption::where('referral_code_id', $code->id)
            ->where('eligible', true)
            ->where('status', '<>', 'canceled')
            ->whereYear('created_at', now()->year)
            ->count();
    }

    // ------------------------------------------------------- status changes

    /** Listener for booking status / price changes (observer). */
    public function onBookingUpdated(Booking $booking, ?string $oldStatus): void
    {
        if (! self::ready()) {
            return;
        }
        $redemption = ReferralRedemption::where('booking_id', $booking->id)->first();
        if (! $redemption) {
            return;
        }

        $status = (string) $booking->booking_status;
        if ($oldStatus !== null && $oldStatus !== $status) {
            $map = ['pending' => 'pending', 'confirmed' => 'confirmed', 'completed' => 'completed', 'cancelled' => 'canceled'];
            if (isset($map[$status])) {
                $redemption->status = $map[$status];
                $redemption->save();
            }
            if ($status === 'completed') {
                $this->createRewardOnCompletion($booking, $redemption);
            } elseif ($status === 'cancelled') {
                $reward = $redemption->reward;
                if ($reward && in_array($reward->status, ['pending', 'available'], true)) {
                    $reward->update(['status' => 'revoked', 'comment' => trim(($reward->comment ? $reward->comment . "\n" : '') . 'Бронь друга отменена')]);
                }
            }
        } elseif ($status === 'completed') {
            // Final price changed after the bonus was created, before approval → recalculate
            $this->recalculatePending($booking, $redemption);
        }
    }

    /** Price the friend actually pays (voucher): final price set by admin (or total) minus bonuses applied to it. */
    public static function voucherPrice(Booking $booking): float
    {
        $base = $booking->final_price !== null ? (float) $booking->final_price : (float) $booking->total;

        return round(max(0, $base - (float) ($booking->rewards_applied_usd ?? 0)), 2);
    }

    /** Price before bonuses (cap base). */
    public static function basePrice(Booking $booking): float
    {
        return round($booking->final_price !== null ? (float) $booking->final_price : (float) $booking->total, 2);
    }

    /** Rule 2.6. */
    public function createRewardOnCompletion(Booking $booking, ?ReferralRedemption $redemption = null): ?ReferralReward
    {
        $redemption ??= ReferralRedemption::where('booking_id', $booking->id)->first();
        if (! $redemption || ! $redemption->eligible || $redemption->reward) {
            return null;
        }
        $s = $this->settings();
        $base = self::voucherPrice($booking);
        $amount = round($base * $redemption->percent_snapshot / 100, 2);
        $reward = ReferralReward::create([
            'referral_code_id' => $redemption->referral_code_id,
            'redemption_id' => $redemption->id,
            'base_total_usd' => $base,
            'percent' => $redemption->percent_snapshot,
            'amount_usd' => $amount,
            'currency' => 'USD',
            'amount_currency' => $amount,
            'status' => $s->manual_approval ? 'pending' : 'available',
            'expires_at' => now()->addMonths(max(1, $s->validity_months)),
        ]);
        ReferralLog::record('reward_created', 'reward', $reward->id, sprintf('Бронь #%s: $%s × %s%% = $%s', $booking->booking_code, number_format($base, 2, '.', ''), $redemption->percent_snapshot, number_format($amount, 2, '.', '')));
        if ($reward->status === 'available') {
            ReferralNotifier::bonusAvailable($reward);
        }

        return $reward;
    }

    public function recalculatePending(Booking $booking, ReferralRedemption $redemption): void
    {
        $reward = $redemption->reward;
        if (! $reward || $reward->status !== 'pending') {
            return;
        }
        $base = self::voucherPrice($booking);
        $amount = round($base * $reward->percent / 100, 2);
        if (abs($amount - $reward->amount_usd) >= 0.005 || abs($base - $reward->base_total_usd) >= 0.005) {
            $reward->update(['base_total_usd' => $base, 'amount_usd' => $amount, 'amount_currency' => $amount]);
            ReferralLog::record('reward_recalculated', 'reward', $reward->id, sprintf('Новая итоговая цена $%s → бонус $%s', number_format($base, 2, '.', ''), number_format($amount, 2, '.', '')));
        }
    }

    // -------------------------------------------------------------- admin

    public function approve(ReferralReward $reward): bool
    {
        if ($reward->status !== 'pending') {
            return false;
        }
        $reward->update(['status' => 'available', 'approved_by' => auth('admin')->id(), 'approved_at' => now()]);
        ReferralLog::record('reward_approved', 'reward', $reward->id, '$' . number_format($reward->amount_usd, 2, '.', ''));
        ReferralNotifier::bonusAvailable($reward);

        return true;
    }

    public function revoke(ReferralReward $reward, string $comment): bool
    {
        if (! in_array($reward->status, ['pending', 'available'], true)) {
            return false;
        }
        $reward->update(['status' => 'revoked', 'comment' => $comment]);
        ReferralLog::record('reward_revoked', 'reward', $reward->id, $comment);

        return true;
    }

    /** Rule 2.8: paid outside the site. */
    public function markPaidOut(ReferralReward $reward, string $comment): bool
    {
        if (! in_array($reward->status, ['pending', 'available'], true)) {
            return false;
        }
        $reward->update(['status' => 'paid_out', 'comment' => $comment]);
        ReferralLog::record('reward_paid_out', 'reward', $reward->id, $comment);

        return true;
    }

    public function createManual(ReferralCode $code, float $amount, string $comment): ReferralReward
    {
        $reward = ReferralReward::create([
            'referral_code_id' => $code->id,
            'base_total_usd' => 0,
            'percent' => 0,
            'amount_usd' => round($amount, 2),
            'currency' => 'USD',
            'amount_currency' => round($amount, 2),
            'status' => 'available',
            'expires_at' => now()->addMonths(max(1, $this->settings()->validity_months)),
            'approved_by' => auth('admin')->id(),
            'approved_at' => now(),
            'comment' => $comment,
        ]);
        ReferralLog::record('reward_manual', 'reward', $reward->id, $code->code . ': $' . number_format($amount, 2, '.', '') . ' — ' . $comment);

        return $reward;
    }

    /** Referral codes of the booking's guest (as a referrer), matched by phone or e-mail. */
    public function guestCodes(Booking $booking): Collection
    {
        if (! self::ready()) {
            return collect();
        }
        $phone = self::phoneOrDigits($booking->customer_phone);
        $email = mb_strtolower(trim((string) $booking->customer_email));

        return ReferralCode::query()
            ->where(function ($q) use ($phone, $email) {
                $q->whereRaw('1 = 0');
                if ($phone) {
                    $q->orWhere('phone', $phone);
                }
                if ($email !== '') {
                    $q->orWhere('email', $email);
                }
            })->get();
    }

    public function availableRewardsFor(Booking $booking): Collection
    {
        $ids = $this->guestCodes($booking)->pluck('id');
        if ($ids->isEmpty()) {
            return collect();
        }

        return ReferralReward::whereIn('referral_code_id', $ids)->available()->orderBy('expires_at')->orderBy('id')->get();
    }

    /** Max USD that can still be covered by bonuses on this booking. */
    public function remainingCap(Booking $booking): float
    {
        $cap = round(self::basePrice($booking) * $this->settings()->max_share_percent / 100, 2);

        return round(max(0, $cap - (float) ($booking->rewards_applied_usd ?? 0)), 2);
    }

    /**
     * Rule 2.7: apply available bonuses to the referrer's own booking, up to the cap. A bonus larger than the
     * remaining cap is split: the used part becomes «used», the rest stays available as a new bonus row.
     *
     * @return float applied amount (USD)
     */
    public function applyRewards(Booking $booking, array $rewardIds): float
    {
        return DB::transaction(function () use ($booking, $rewardIds) {
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);
            $allowed = $this->availableRewardsFor($booking)->pluck('id')->all();
            $ids = array_values(array_intersect(array_map('intval', $rewardIds), $allowed));
            $rewards = ReferralReward::whereIn('id', $ids)->lockForUpdate()->orderBy('expires_at')->orderBy('id')->get();
            $left = $this->remainingCap($booking);
            $applied = 0.0;
            foreach ($rewards as $reward) {
                if ($left <= 0) {
                    break;
                }
                $use = round(min($left, $reward->amount_usd), 2);
                if ($use <= 0) {
                    continue;
                }
                if ($use + 0.004 < $reward->amount_usd) {
                    $rest = round($reward->amount_usd - $use, 2);
                    $remainder = $reward->replicate(['used_booking_id']);
                    $remainder->fill(['amount_usd' => $rest, 'amount_currency' => $rest, 'status' => 'available',
                        'comment' => trim('Остаток бонуса #' . $reward->id . ($reward->comment ? ' · ' . $reward->comment : ''))]);
                    $remainder->save();
                    $reward->amount_usd = $use;
                    $reward->amount_currency = $use;
                }
                $reward->status = 'used';
                $reward->used_booking_id = $booking->id;
                $reward->save();
                $applied = round($applied + $use, 2);
                $left = round($left - $use, 2);
            }
            if ($applied > 0) {
                $booking->rewards_applied_usd = round((float) $booking->rewards_applied_usd + $applied, 2);
                $booking->save();
                ReferralLog::record('rewards_applied', 'booking', (int) $booking->id, sprintf('Бронь #%s: применено $%s (бонусы: %s). Цена для ваучера $%s', $booking->booking_code, number_format($applied, 2, '.', ''), $rewards->pluck('id')->implode(', '), number_format(self::voucherPrice($booking), 2, '.', '')));
            }

            return $applied;
        });
    }

    /** Rule 2.9: daily job. */
    public function expireRewards(): int
    {
        if (! self::ready()) {
            return 0;
        }
        $ids = ReferralReward::whereIn('status', ['pending', 'available'])->whereNotNull('expires_at')->where('expires_at', '<', now())->pluck('id');
        if ($ids->isNotEmpty()) {
            ReferralReward::whereIn('id', $ids)->update(['status' => 'expired', 'updated_at' => now()]);
            ReferralLog::record('rewards_expired', 'reward', null, 'Истекли: ' . $ids->implode(', '));
        }

        return $ids->count();
    }

    /** Sanatoriums with percent > 0 for the public table, high to low. */
    public function percentTable(): Collection
    {
        if (! $this->enabled()) {
            return collect();
        }

        return Service::query()->where('status', 1)->where('referral_percent', '>', 0)
            ->orderByDesc('referral_percent')->orderBy('title')->get(['id', 'title', 'slug', 'referral_percent']);
    }

    /** Percent shown on a sanatorium page (0 = hide). */
    public function percentFor(?Service $service): float
    {
        if (! $service || ! $this->enabled()) {
            return 0.0;
        }

        return (float) ($service->referral_percent ?? 0);
    }

    public static function formatPercent(float $p): string
    {
        return rtrim(rtrim(number_format($p, 1, ',', ''), '0'), ',');
    }

    /** Validation rule for a sanatorium percent: 0 or between min and max, 1 decimal. */
    public function percentRule(): \Closure
    {
        $s = $this->settings();

        return function (string $attribute, $value, \Closure $fail) use ($s) {
            if (! is_numeric($value)) {
                $fail('Процент должен быть числом.');

                return;
            }
            $v = (float) $value;
            if (abs($v * 10 - round($v * 10)) > 1e-6) {
                $fail('Не больше одного знака после запятой (например 3.5).');

                return;
            }
            if ($v != 0.0 && ($v < $s->percent_min || $v > $s->percent_max)) {
                $fail(sprintf('Процент: 0 (выключено) или от %s до %s.', self::formatPercent($s->percent_min), self::formatPercent($s->percent_max)));
            }
        };
    }
}
