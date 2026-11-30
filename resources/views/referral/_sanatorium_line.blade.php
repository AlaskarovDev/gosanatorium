{{-- «Приведи друга» line under the booking block of a sanatorium page (5.3). Hidden for 0% or when the program is off. --}}
@php $refPct = app(\App\Services\Referral\ReferralService::class)->percentFor($service ?? null); @endphp
@if ($refPct > 0)
    <a class="gs-refline" href="{{ url('/privedi-druga') }}">
        <span class="gs-refline__icon" aria-hidden="true">🤝</span>
        <span>{{ __('referral.sanatorium_line', ['percent' => \App\Services\Referral\ReferralService::formatPercent($refPct)]) }}</span>
    </a>
    @once
    <style>
        .gs-refline{grid-column:1/-1;display:flex;align-items:flex-start;gap:8px;margin-top:8px;padding:10px 12px;border-radius:10px;background:#f0fdfa;border:1px solid #ccfbf1;color:#0f766e;font-size:14px;line-height:1.4;font-weight:600;text-decoration:none}
        .gs-refline:hover{background:#ccfbf1;color:#0f766e;text-decoration:none}
        .gs-refline span:last-child{text-decoration:underline;text-underline-offset:3px;overflow-wrap:anywhere}
        .gs-refline__icon{flex:0 0 auto}
    </style>
    @endonce
@endif
