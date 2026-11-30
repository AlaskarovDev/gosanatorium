{{-- «Приведи друга» on the admin booking page: referrer of this booking, final/voucher price, apply the guest's own bonuses. --}}
@php
    $refReady = \App\Services\Referral\ReferralService::ready();
@endphp
@if ($refReady)
@php
    $refSvc = app(\App\Services\Referral\ReferralService::class);
    $money = fn ($v) => \App\Services\Referral\ReferralNotifier::money((float) $v);
    $refRedemption = \App\Models\Referral\ReferralRedemption::with(['code', 'reward'])->where('booking_id', $booking->id)->first();
    $refAvailable = $refSvc->availableRewardsFor($booking);
    $refCap = $refSvc->remainingCap($booking);
    $refUsed = \App\Models\Referral\ReferralReward::where('used_booking_id', $booking->id)->get();
    $refBase = \App\Services\Referral\ReferralService::basePrice($booking);
    $refVoucher = \App\Services\Referral\ReferralService::voucherPrice($booking);
    $aznRate = (float) (\App\Http\Controllers\CurrencyController::current()['AZN'] ?? 1.7);
    $refGuestCodes = $refSvc->guestCodes($booking);
@endphp
<style>
    #referral .gsr-kv { border: 1px solid #e8eef4; border-radius: 8px; }
    #referral .gsr-kv__row { display: grid; grid-template-columns: 170px minmax(0, 1fr); gap: 10px; padding: 8px 12px; border-top: 1px solid #f1f5f9; font-size: 14px; line-height: 1.45; }
    #referral .gsr-kv__row:first-child { border-top: 0; }
    #referral .gsr-kv__k { color: #64748b; }
    #referral .gsr-kv__v { color: #1a2540; overflow-wrap: anywhere; }
    #referral .gsr-kv__row--big { background: #f0fdfa; font-size: 16px; }
    #referral .gsr-kv__row--big .gsr-kv__k { color: #0f766e; font-weight: 700; }
</style>
<div class="row mt-4">
    <div class="col-md-12">
        <div class="card" id="referral" style="border-color:#99f6e4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2" style="background:#f0fdfa">
                <h5 class="mb-0">🤝 Приведи друга · итоговая цена</h5>
                @if (! in_array($booking->booking_status, ['completed', 'cancelled'], true))
                    <form method="POST" action="{{ route('admin.referral.booking.complete', $booking) }}" onsubmit="return confirm('Гость отдохнул? Бронь получит статус «Завершено»{{ $refRedemption && $refRedemption->eligible ? ', пригласившему начислится бонус' : '' }}.')">
                        @csrf
                        <button class="crancy-btn" type="submit" style="padding:6px 14px">Отметить «Завершено»</button>
                    </form>
                @endif
            </div>
            <div class="card-body">
                <div class="row g-4">
                    <div class="col-lg-6">
                        <h6 class="mb-2">Рекомендация</h6>
                        @if ($refRedemption && $refRedemption->code)
                            <div class="gsr-kv">
                                <div class="gsr-kv__row"><div class="gsr-kv__k">Код рекомендации</div><div class="gsr-kv__v"><a href="{{ route('admin.referral.referrer', $refRedemption->code) }}"><b>{{ $refRedemption->code->code }}</b></a></div></div>
                                <div class="gsr-kv__row"><div class="gsr-kv__k">Пригласивший</div><div class="gsr-kv__v">{{ $refRedemption->code->name ?: '—' }} · {{ $refRedemption->code->phone }}</div></div>
                                <div class="gsr-kv__row"><div class="gsr-kv__k">Бонус положен</div><div class="gsr-kv__v">@if ($refRedemption->eligible)<span class="badge bg-success">да</span>@else<span class="badge bg-danger">нет</span> {{ \App\Services\Referral\ReferralService::REASONS[$refRedemption->ineligible_reason] ?? $refRedemption->ineligible_reason }}@endif</div></div>
                                <div class="gsr-kv__row"><div class="gsr-kv__k">Процент (зафиксирован)</div><div class="gsr-kv__v">{{ \App\Services\Referral\ReferralService::formatPercent($refRedemption->percent_snapshot) }}%</div></div>
                                <div class="gsr-kv__row"><div class="gsr-kv__k">Бонус пригласившему</div><div class="gsr-kv__v">
                                    @if ($refRedemption->reward)
                                        <b>{{ $money($refRedemption->reward->amount_usd) }}</b> · {{ \App\Models\Referral\ReferralReward::STATUSES[$refRedemption->reward->status] ?? $refRedemption->reward->status }}
                                        <a href="{{ route('admin.referral.rewards') }}">→ бонусы</a>
                                    @elseif ($refRedemption->eligible)
                                        ≈ {{ $money($refVoucher * $refRedemption->percent_snapshot / 100) }} после статуса «Завершено»
                                    @else — @endif
                                </div></div>
                            </div>
                        @else
                            <p class="text-muted mb-0">Бронь без кода рекомендации.</p>
                        @endif
                        @if ($refGuestCodes->isNotEmpty())
                            <p class="text-muted small mt-2 mb-0">Свой код гостя: @foreach ($refGuestCodes as $gc)<a href="{{ route('admin.referral.referrer', $gc) }}">{{ $gc->code }}</a>@if (! $gc->is_active) (неактивен)@endif{{ $loop->last ? '' : ', ' }}@endforeach</p>
                        @endif
                    </div>
                    <div class="col-lg-6">
                        <h6 class="mb-2">Цена</h6>
                        <form method="POST" action="{{ route('admin.referral.booking.final-price', $booking) }}" class="d-flex flex-wrap gap-2 align-items-end mb-2">
                            @csrf
                            <div>
                                <label class="small text-muted d-block">Итоговая цена после изменений, USD (пусто = сумма брони {{ $money($booking->total) }})</label>
                                <input type="number" step="0.01" min="0" name="final_price" value="{{ $booking->final_price !== null ? number_format((float) $booking->final_price, 2, '.', '') : '' }}" class="form-control" style="max-width:200px">
                            </div>
                            <button class="crancy-btn" type="submit" style="padding:6px 14px">Сохранить</button>
                        </form>
                        <div class="gsr-kv">
                            <div class="gsr-kv__row"><div class="gsr-kv__k">Цена до бонусов</div><div class="gsr-kv__v">{{ $money($refBase) }}</div></div>
                            @if ((float) $booking->rewards_applied_usd > 0)
                                <div class="gsr-kv__row"><div class="gsr-kv__k">Применено бонусов</div><div class="gsr-kv__v">− {{ $money($booking->rewards_applied_usd) }} <span class="text-muted small">(#{{ $refUsed->pluck('id')->implode(', #') }})</span></div></div>
                            @endif
                            <div class="gsr-kv__row gsr-kv__row--big"><div class="gsr-kv__k"><b>Итоговая цена для ваучера</b></div><div class="gsr-kv__v"><b>{{ $money($refVoucher) }}</b> · <b>{{ number_format($refVoucher * $aznRate, 2, '.', ' ') }} AZN</b> <span class="text-muted small">(курс {{ $aznRate }})</span></div></div>
                        </div>
                    </div>
                </div>

                @if ($refAvailable->isNotEmpty())
                    <hr>
                    <h6 class="mb-1">Доступный бонус: {{ $money($refAvailable->sum('amount_usd')) }}</h6>
                    <p class="text-muted small mb-2">Гость сам рекомендовал нас. Бонусы покрывают не больше {{ \App\Services\Referral\ReferralService::formatPercent($refSvc->settings()->max_share_percent) }}% цены брони: сейчас можно применить до <b>{{ $money($refCap) }}</b>, остаток останется доступным.</p>
                    <form method="POST" action="{{ route('admin.referral.booking.apply', $booking) }}" onsubmit="return confirm('Применить выбранные бонусы к этой брони?')">
                        @csrf
                        <div class="d-flex flex-column gap-1 mb-2">
                            @foreach ($refAvailable as $ar)
                                <label class="d-flex gap-2 align-items-center" style="cursor:pointer">
                                    <input type="checkbox" name="reward_ids[]" value="{{ $ar->id }}" checked style="width:18px;height:18px">
                                    <span><b>{{ $money($ar->amount_usd) }}</b> <span class="text-muted small">#{{ $ar->id }} · до {{ $ar->expires_at?->format('d.m.Y') }}{{ $ar->comment ? ' · ' . $ar->comment : '' }}</span></span>
                                </label>
                            @endforeach
                        </div>
                        <button class="crancy-btn" type="submit" @disabled($refCap <= 0)>Применить бонус</button>
                        @if ($refCap <= 0)<span class="text-muted small ms-2">Лимит доли брони уже использован.</span>@endif
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endif
