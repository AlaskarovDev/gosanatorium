<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Referral\ReferralCode;
use App\Models\Referral\ReferralLog;
use App\Models\Referral\ReferralRedemption;
use App\Models\Referral\ReferralReward;
use App\Models\Referral\ReferralSetting;
use App\Services\Referral\ReferralService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use Modules\TourBooking\App\Models\Booking;
use Modules\TourBooking\App\Models\Service;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin of the «Приведи друга» program (section 6). Every action is written to referral_logs. */
class ReferralController extends Controller
{
    public function __construct(private ReferralService $referrals)
    {
    }

    private function notReady(): ?View
    {
        return ReferralService::ready() ? null : view('admin.referral.not_ready');
    }

    /** Fallback when the server cron is not set up: expire old bonuses once a day. */
    private function dailyExpire(): void
    {
        if (Cache::add('referral-expire-ran-' . now('Asia/Baku')->toDateString(), 1, now()->addDay())) {
            try {
                Artisan::call('referral:expire-rewards');
            } catch (\Throwable $e) {
                \Log::error('referral:expire-rewards failed: ' . $e->getMessage());
            }
        }
    }

    private function ok(string $message): RedirectResponse
    {
        return back()->with(['message' => $message, 'alert-type' => 'success']);
    }

    private function fail(string $message): RedirectResponse
    {
        return back()->with(['message' => $message, 'alert-type' => 'error']);
    }

    // ------------------------------------------------------------ settings (1.1)

    public function settings(): View
    {
        if ($v = $this->notReady()) {
            return $v;
        }

        return view('admin.referral.settings', ['s' => $this->referrals->settings()]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'percent_min' => 'required|numeric|min:0.1|max:50',
            'percent_max' => 'required|numeric|min:0.1|max:50|gte:percent_min',
            'default_percent' => 'required|numeric|min:0|max:50',
            'cookie_days' => 'required|integer|min:1|max:730',
            'validity_months' => 'required|integer|min:1|max:120',
            'yearly_limit' => 'required|integer|min:0|max:1000',
            'max_share_percent' => 'required|numeric|min:1|max:100',
        ], [], [
            'percent_min' => 'Мин. процент', 'percent_max' => 'Макс. процент', 'default_percent' => 'Процент по умолчанию',
            'cookie_days' => 'Срок cookie', 'validity_months' => 'Срок действия бонуса', 'yearly_limit' => 'Лимит друзей в год',
            'max_share_percent' => 'Макс. доля брони',
        ]);
        foreach (['percent_min', 'percent_max', 'default_percent'] as $k) {
            $data[$k] = round((float) $data[$k], 1);
        }
        $dp = $data['default_percent'];
        if ($dp != 0.0 && ($dp < $data['percent_min'] || $dp > $data['percent_max'])) {
            return back()->withInput()->withErrors(['default_percent' => 'Процент по умолчанию: 0 или в диапазоне мин.–макс.']);
        }
        foreach (['enabled', 'first_booking_only', 'allow_promotions', 'manual_approval'] as $k) {
            $data[$k] = $request->boolean($k);
        }
        $s = $this->referrals->settings();
        $before = $s->only(array_keys($data));
        $s->update($data);
        ReferralSetting::forget();
        $changes = [];
        foreach ($data as $k => $v) {
            if ((string) ($before[$k] ?? '') !== (string) $v) {
                $changes[] = $k . ': ' . var_export($before[$k] ?? null, true) . ' → ' . var_export($v, true);
            }
        }
        ReferralLog::record('settings_updated', 'settings', 1, implode('; ', $changes) ?: 'без изменений');

        return $this->ok('Настройки программы сохранены');
    }

    // ------------------------------------------------------ percents (1.2, 6)

    public function percents(): View
    {
        if ($v = $this->notReady()) {
            return $v;
        }
        $services = Service::query()->orderByDesc('status')->orderBy('title')->get(['id', 'title', 'slug', 'status', 'referral_percent']);

        return view('admin.referral.percents', ['services' => $services, 's' => $this->referrals->settings()]);
    }

    public function updatePercents(Request $request): RedirectResponse
    {
        $rule = $this->referrals->percentRule();
        $input = (array) $request->input('percent', []);
        $rules = [];
        $names = [];
        $services = Service::whereIn('id', array_map('intval', array_keys($input)))->get(['id', 'title', 'referral_percent'])->keyBy('id');
        foreach ($input as $id => $value) {
            if (! $services->has((int) $id)) {
                continue;
            }
            $rules['percent.' . $id] = ['required', $rule];
            $names['percent.' . $id] = $services[(int) $id]->title;
        }
        $request->validate($rules, [], $names);

        $changed = [];
        foreach ($input as $id => $value) {
            $svc = $services->get((int) $id);
            if (! $svc) {
                continue;
            }
            $new = round((float) $value, 1);
            if (abs((float) $svc->referral_percent - $new) > 0.001) {
                $changed[] = $svc->title . ': ' . ReferralService::formatPercent((float) $svc->referral_percent) . '% → ' . ReferralService::formatPercent($new) . '%';
                Service::whereKey($svc->id)->update(['referral_percent' => $new]);
            }
        }
        if ($changed) {
            ReferralLog::record('percents_updated', 'service', null, implode('; ', $changed));
        }

        return $this->ok($changed ? 'Сохранено: ' . count($changed) . ' изм.' : 'Изменений нет');
    }

    // --------------------------------------------------------------- referrers

    public function referrers(Request $request): View
    {
        if ($v = $this->notReady()) {
            return $v;
        }
        $this->dailyExpire();
        $q = trim((string) $request->query('q', ''));
        $codes = ReferralCode::query()
            ->when($q !== '', function ($query) use ($q) {
                $digits = preg_replace('/\D/', '', $q);
                $query->where(function ($w) use ($q, $digits) {
                    $w->where('code', 'like', '%' . strtoupper($q) . '%')->orWhere('name', 'like', '%' . $q . '%')->orWhere('email', 'like', '%' . $q . '%');
                    if ($digits !== '') {
                        $w->orWhere('phone', 'like', '%' . $digits . '%');
                    }
                });
            })
            ->withCount([
                'redemptions as friends_eligible' => fn ($r) => $r->where('eligible', true),
                'redemptions as friends_completed' => fn ($r) => $r->where('eligible', true)->where('status', 'completed'),
                'rewards as rewards_available' => fn ($r) => $r->available(),
                'rewards as rewards_used' => fn ($r) => $r->where('status', 'used'),
                'rewards as rewards_paid' => fn ($r) => $r->where('status', 'paid_out'),
                'rewards as rewards_expired' => fn ($r) => $r->where('status', 'expired'),
            ])
            ->withSum(['rewards as available_usd' => fn ($r) => $r->available()], 'amount_usd')
            ->latest('id')->paginate(30)->withQueryString();

        return view('admin.referral.referrers', compact('codes', 'q'));
    }

    public function referrer(ReferralCode $code): View
    {
        $code->load(['redemptions.booking', 'redemptions.sanatorium', 'rewards']);
        $logs = ReferralLog::where(function ($w) use ($code) {
            $w->where(fn ($x) => $x->where('subject_type', 'code')->where('subject_id', $code->id))
                ->orWhere(fn ($x) => $x->where('subject_type', 'reward')->whereIn('subject_id', $code->rewards->pluck('id')));
        })->latest('id')->limit(50)->get();

        return view('admin.referral.referrer', compact('code', 'logs'));
    }

    public function storeCode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'country' => 'required|in:' . implode(',', array_keys(ReferralService::COUNTRIES)),
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:190',
        ]);
        $phone = ReferralService::normalizePhone($data['phone'], $data['country']);
        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => 'Неверный номер телефона']);
        }
        $existing = ReferralCode::where('phone', $phone)->where('is_active', true)->first();
        $code = $this->referrals->createOrGetCode($data['name'], $phone, $data['email'] ?? null, 'admin');
        if (! $existing) {
            ReferralLog::record('code_created', 'code', $code->id, $code->code . ' · ' . $code->name . ' · ' . $phone);
        }

        return redirect()->route('admin.referral.referrer', $code)->with([
            'message' => $existing ? 'У этого телефона уже есть код ' . $code->code : 'Код создан: ' . $code->code,
            'alert-type' => $existing ? 'info' : 'success',
        ]);
    }

    public function toggleCode(ReferralCode $code): RedirectResponse
    {
        if (! $code->is_active && ReferralCode::where('phone', $code->phone)->where('is_active', true)->where('id', '<>', $code->id)->exists()) {
            return $this->fail('У этого телефона уже есть другой активный код.');
        }
        $code->update(['is_active' => ! $code->is_active]);
        ReferralLog::record($code->is_active ? 'code_activated' : 'code_deactivated', 'code', $code->id, $code->code);

        return $this->ok($code->is_active ? 'Код включён' : 'Код деактивирован');
    }

    // --------------------------------------------------- referral bookings (6)

    private function redemptionsQuery(Request $request)
    {
        return ReferralRedemption::query()
            ->with(['code', 'booking', 'sanatorium', 'reward'])
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when(array_key_exists((string) $request->query('status'), ReferralRedemption::STATUSES), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->query('sanatorium'), fn ($q, $v) => $q->where('sanatorium_id', (int) $v))
            ->when(in_array($request->query('eligible'), ['1', '0'], true), fn ($q) => $q->where('eligible', $request->query('eligible') === '1'))
            ->latest('id');
    }

    public function redemptions(Request $request): View
    {
        if ($v = $this->notReady()) {
            return $v;
        }
        $rows = $this->redemptionsQuery($request)->paginate(30)->withQueryString();
        $sanatoriums = Service::orderBy('title')->get(['id', 'title']);

        return view('admin.referral.redemptions', compact('rows', 'sanatoriums'));
    }

    public function exportRedemptions(Request $request): StreamedResponse
    {
        $rows = $this->redemptionsQuery($request)->get();
        ReferralLog::record('redemptions_exported', 'redemption', null, $rows->count() . ' строк');

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Дата', 'Бронь', 'Статус брони', 'Друг', 'Телефон друга', 'Email друга', 'Код', 'Пригласивший', 'Санаторий', 'Процент', 'Сумма брони USD', 'Подходит', 'Причина', 'Статус', 'Бонус USD', 'Статус бонуса'], ';');
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->created_at?->format('Y-m-d H:i'), $r->booking?->booking_code, $r->booking?->booking_status, $r->friend_name, $r->friend_phone, $r->friend_email,
                    $r->code?->code, $r->code?->name, $r->sanatorium?->title, $r->percent_snapshot, $r->booking ? number_format((float) $r->booking->total, 2, '.', '') : '',
                    $r->eligible ? 'да' : 'нет', $r->eligible ? '' : (ReferralService::REASONS[$r->ineligible_reason] ?? $r->ineligible_reason),
                    ReferralRedemption::STATUSES[$r->status] ?? $r->status, $r->reward ? number_format($r->reward->amount_usd, 2, '.', '') : '',
                    $r->reward ? (ReferralReward::STATUSES[$r->reward->status] ?? $r->reward->status) : '',
                ], ';');
            }
            fclose($out);
        }, 'referral-bookings-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ----------------------------------------------------------------- bonuses

    public function rewards(Request $request): View
    {
        if ($v = $this->notReady()) {
            return $v;
        }
        $this->dailyExpire();
        $status = array_key_exists((string) $request->query('status'), ReferralReward::STATUSES) ? (string) $request->query('status') : null;
        $rewards = ReferralReward::with(['code', 'redemption.booking', 'redemption.sanatorium'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(30)->withQueryString();
        $counts = ReferralReward::selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');
        $codes = ReferralCode::where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']);

        return view('admin.referral.rewards', compact('rewards', 'status', 'counts', 'codes'));
    }

    public function approve(ReferralReward $reward): RedirectResponse
    {
        return $this->referrals->approve($reward) ? $this->ok('Бонус одобрен, письмо пригласившему отправлено (если есть e-mail)') : $this->fail('Одобрить можно только бонус «Ожидает одобрения»');
    }

    public function revoke(Request $request, ReferralReward $reward): RedirectResponse
    {
        $data = $request->validate(['comment' => 'required|string|max:500']);

        return $this->referrals->revoke($reward, $data['comment']) ? $this->ok('Бонус отозван') : $this->fail('Отозвать можно только ожидающий или доступный бонус');
    }

    public function paidOut(Request $request, ReferralReward $reward): RedirectResponse
    {
        $data = $request->validate(['comment' => 'required|string|max:500']);

        return $this->referrals->markPaidOut($reward, $data['comment']) ? $this->ok('Бонус отмечен «Выплачено»') : $this->fail('Отметить можно только ожидающий или доступный бонус');
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'referral_code_id' => 'required|exists:referral_codes,id',
            'amount' => 'required|numeric|min:0.01|max:100000',
            'comment' => 'required|string|max:500',
        ]);
        $this->referrals->createManual(ReferralCode::findOrFail($data['referral_code_id']), (float) $data['amount'], $data['comment']);

        return $this->ok('Бонус создан');
    }

    public function log(): View
    {
        if ($v = $this->notReady()) {
            return $v;
        }
        $logs = ReferralLog::latest('id')->paginate(50);

        return view('admin.referral.log', compact('logs'));
    }

    // ------------------------------------------------------ booking page (6)

    public function applyRewards(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['reward_ids' => 'required|array|min:1', 'reward_ids.*' => 'integer']);
        $applied = $this->referrals->applyRewards($booking, $data['reward_ids']);
        if ($applied <= 0) {
            return $this->fail('Бонус не применён: нет доступных бонусов или достигнут лимит доли брони.');
        }

        return $this->ok('Применено ' . \App\Services\Referral\ReferralNotifier::money($applied) . '. Итоговая цена для ваучера: ' . \App\Services\Referral\ReferralNotifier::money(ReferralService::voucherPrice($booking->fresh())));
    }

    public function finalPrice(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['final_price' => 'nullable|numeric|min:0|max:10000000']);
        $old = $booking->final_price;
        $booking->final_price = $data['final_price'] === null || $data['final_price'] === '' ? null : round((float) $data['final_price'], 2);
        $booking->save();
        ReferralLog::record('final_price_set', 'booking', (int) $booking->id, sprintf('Бронь #%s: %s → %s', $booking->booking_code, $old === null ? '—' : $old, $booking->final_price === null ? '— (= сумма брони)' : $booking->final_price));

        return $this->ok('Итоговая цена сохранена');
    }

    public function complete(Booking $booking): RedirectResponse
    {
        if ($booking->booking_status === 'completed') {
            return $this->fail('Бронь уже завершена');
        }
        if ($booking->booking_status === 'cancelled') {
            return $this->fail('Отменённую бронь нельзя завершить');
        }
        $booking->update(['booking_status' => 'completed', 'completed_at' => now()]);
        ReferralLog::record('booking_completed', 'booking', (int) $booking->id, 'Бронь #' . $booking->booking_code . ' → Завершено');

        return $this->ok('Бронь отмечена «Завершено»');
    }
}
