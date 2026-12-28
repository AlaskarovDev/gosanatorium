{{-- Active promotions of this sanatorium, shown at the top of the «Обзор» (about) panel --}}
@php
    $sanAkcii = \App\Models\Akcii::visible()->where('service_id', $service->id)->get();
@endphp
@if ($sanAkcii->isNotEmpty())
<style>
.san-akcii{display:flex;flex-direction:column;gap:12px;margin:0 0 24px}
.san-akcii__item{display:flex;align-items:center;gap:16px;background:linear-gradient(135deg,#fff7ed,#fff);border:1.5px solid #fdba74;border-radius:16px;padding:16px 18px;box-shadow:0 2px 10px rgba(234,88,12,.08)}
.san-akcii__pct{flex-shrink:0;min-width:64px;height:64px;padding:0 8px;border-radius:14px;background:linear-gradient(135deg,#f97316,#e8340c);color:#fff;font-size:20px;font-weight:900;display:flex;align-items:center;justify-content:center;text-align:center;line-height:1.1}
.san-akcii__body{flex:1;min-width:0}
.san-akcii__label{font-size:11px;font-weight:800;letter-spacing:.8px;text-transform:uppercase;color:#ea580c;margin-bottom:3px}
.san-akcii__title{font-size:16px;font-weight:800;color:#1a1a2e;line-height:1.35;text-transform:none;overflow-wrap:anywhere}
.san-akcii__desc{font-size:13px;color:#4b5563;line-height:1.55;margin:4px 0 0;overflow-wrap:anywhere}
.san-akcii__meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px 12px;margin-top:8px;font-size:12px;color:#6b7280}
.san-akcii__timer{background:#fee2e2;color:#b91c1c;font-weight:700;padding:2px 10px;border-radius:50px}
.san-akcii__prices{font-weight:700;color:#1a9e87}
.san-akcii__prices s{color:#9ca3af;font-weight:500;margin-right:4px}
.san-akcii__btn{flex-shrink:0;padding:10px 18px;border-radius:50px;background:linear-gradient(135deg,#1a9e87,#2ec4a9);color:#fff;font-size:13px;font-weight:700;text-decoration:none;white-space:nowrap;transition:box-shadow .2s}
.san-akcii__btn:hover{color:#fff;text-decoration:none;box-shadow:0 6px 18px rgba(26,158,135,.35)}
@media(max-width:640px){.san-akcii__item{flex-wrap:wrap;gap:12px;padding:14px}.san-akcii__pct{min-width:52px;height:52px;font-size:17px}.san-akcii__body{flex-basis:calc(100% - 64px)}.san-akcii__btn{width:100%;text-align:center}}
</style>
<div class="san-akcii">
    @foreach ($sanAkcii as $akcia)
        @php
            $saBadge = !empty($akcia->badge_text) ? preg_replace('/^-(?=\d)/u', '−', trim($akcia->badge_text)) : null;
            $saPct = $akcia->discount_label;
            $saFmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
        @endphp
        <div class="san-akcii__item">
            <div class="san-akcii__pct">{{ $saBadge ?: ($saPct ? '−' . $saPct . '%' : '%') }}</div>
            <div class="san-akcii__body">
                <div class="san-akcii__label">{{ $akcia->is_hot ? 'Горящая акция 🔥' : 'Акция' }}</div>
                <div class="san-akcii__title">{{ $akcia->title }}</div>
                @if ($akcia->description)
                    <p class="san-akcii__desc">{{ $akcia->shortText(160) }}</p>
                @endif
                <div class="san-akcii__meta">
                    @if ($akcia->valid_until)
                        <span>Действует до {{ $akcia->valid_until_label }}</span>
                        @if ($akcia->countdown_label)
                            <span class="san-akcii__timer">{{ $akcia->countdown_label }}</span>
                        @endif
                    @else
                        <span>Постоянное предложение санатория</span>
                    @endif
                    @if ($akcia->original_price || $akcia->discounted_price)
                        <span class="san-akcii__prices">
                            @if ($akcia->original_price && $akcia->discounted_price)<s>${{ $saFmt($akcia->original_price) }}</s>@endif
                            ${{ $saFmt($akcia->discounted_price ?: $akcia->original_price) }}/ночь
                        </span>
                    @endif
                </div>
            </div>
            <a class="san-akcii__btn" href="{{ $akcia->slug ? $akcia->detail_url : url('/akcii') }}">Условия акции →</a>
        </div>
    @endforeach
</div>
@endif
