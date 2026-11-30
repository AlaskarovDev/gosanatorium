<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Referral\ReferralService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/** Public page «Приведи друга» (/ru/privedi-druga) and the code check used by the booking form. */
class ReferralController extends Controller
{
    public function __construct(private ReferralService $referrals)
    {
    }

    public function show(): View
    {
        $ready = ReferralService::ready();
        $s = $ready ? $this->referrals->settings() : null;
        $min = $s ? ReferralService::formatPercent($s->percent_min) : '3';
        $max = $s ? ReferralService::formatPercent($s->percent_max) : '5';

        $terms = [];
        if ($s) {
            $terms[] = __('referral.term_link');
            $terms[] = __($s->first_booking_only ? 'referral.term_conditions_first' : 'referral.term_conditions');
            if (! $s->allow_promotions) {
                $terms[] = __('referral.term_promo_excluded');
            }
            $terms[] = __('referral.term_amount', ['range' => $min . '–' . $max]);
            $terms[] = __('referral.term_when');
            $terms[] = __('referral.term_use', ['share' => ReferralService::formatPercent($s->max_share_percent)]);
            $terms[] = __('referral.term_validity', ['months' => $s->validity_months]);
            if ($s->yearly_limit > 0) {
                $terms[] = __('referral.term_limit', ['limit' => $s->yearly_limit]);
            }
        }

        $faq = array_map(fn ($qa) => [str_replace([':min', ':max'], [$min, $max], $qa[0]), str_replace([':min', ':max'], [$min, $max], $qa[1])], (array) __('referral.faq'));

        $created = session('ref_created');
        $code = null;
        if ($ready && is_string($created)) {
            $code = \App\Models\Referral\ReferralCode::where('code', $created)->first();
        }

        return view('referral.page', [
            'enabled' => $ready && $s->enabled,
            'min' => $min,
            'max' => $max,
            'table' => $ready ? $this->referrals->percentTable() : collect(),
            'terms' => $terms,
            'faq' => $faq,
            'countries' => ReferralService::COUNTRIES,
            'code' => $code,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $this->referrals->enabled()) {
            return redirect()->to(url('/privedi-druga'));
        }
        // Honeypot: bots fill the hidden field → pretend nothing happened
        if (trim((string) $request->input('website', '')) !== '') {
            Log::info('Referral form honeypot hit from ' . $request->ip());

            return redirect()->to(url('/privedi-druga'));
        }

        // 5 submissions per hour per IP
        $key = 'referral-form:' . $request->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($key, 5)) {
            return redirect()->to(url('/privedi-druga') . '#ref-form')->withInput()->withErrors(['phone' => __('referral.too_many')]);
        }
        \Illuminate\Support\Facades\RateLimiter::hit($key, 3600);

        $data = $request->validate([
            'name' => 'required|string|min:2|max:80',
            'country' => 'required|in:' . implode(',', array_keys(ReferralService::COUNTRIES)),
            'phone' => 'required|string|max:30',
            'email' => 'nullable|email|max:190',
            'consent' => 'accepted',
        ], [
            'name.*' => __('referral.name_required'),
            'phone.*' => __('referral.phone_invalid'),
            'consent.*' => __('referral.consent_required'),
        ]);

        $phone = ReferralService::normalizePhone($data['phone'], $data['country']);
        if (! $phone) {
            return redirect()->to(url('/privedi-druga') . '#ref-form')->withInput()->withErrors(['phone' => __('referral.phone_invalid')]);
        }

        $code = $this->referrals->createOrGetCode($data['name'], $phone, $data['email'] ?? null, 'landing', null, 'ru');

        return redirect()->to(url('/privedi-druga') . '#ref-result')->with('ref_created', $code->code);
    }

    /** GET /referral/check?code=GS… → {"valid": bool}. Only existence/active, never eligibility reasons. */
    public function check(Request $request): JsonResponse
    {
        $code = $this->referrals->enabled() ? $this->referrals->findActiveCode((string) $request->query('code', '')) : null;

        return response()->json(['valid' => (bool) $code, 'code' => $code?->code])
            ->header('X-Robots-Tag', 'noindex')->header('Cache-Control', 'no-store');
    }
}
