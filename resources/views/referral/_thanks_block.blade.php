{{-- Thank-you page (5.4): the guest's auto-created code + share buttons. Expects $booking. --}}
@php
    $refSvc = app(\App\Services\Referral\ReferralService::class);
    $refCode = $refSvc->enabled() ? $refSvc->guestCodes($booking)->firstWhere('is_active', true) : null;
@endphp
@if ($refCode)
    <div class="gsref-thanks mt-4 mx-auto">
        <p class="gsref-thanks__title">🤝 {{ __('referral.thanks_title', ['max' => \App\Services\Referral\ReferralService::formatPercent($refSvc->settings()->percent_max)]) }}</p>
        @include('referral._share', ['refCode' => $refCode])
        <p class="gsref-thanks__more"><a href="{{ url('/privedi-druga') }}">{{ __('referral.terms_title') }} →</a></p>
    </div>
    @once
    @push('style_section')
    <style>
        .gsref-thanks { max-width: 560px; text-align: left; background: #f0fdfa; border: 1px solid #ccfbf1; border-radius: 16px; padding: 18px; }
        .gsref-thanks__title { font-weight: 800; color: #0f766e; font-size: 17px; line-height: 1.35; margin: 0 0 12px; }
        .gsref-thanks .gsref-share { border-color: #e2e8f0; }
        .gsref-thanks__more { margin: 10px 0 0; font-size: 14px; }
        .gsref-thanks__more a { color: #0f766e; text-decoration: underline; }
        @media (max-width: 575px) { .gsref-thanks { padding: 14px; } .confirmation-wrapper { padding: 24px 16px !important; } }
    </style>
    @endpush
    @endonce
@endif
@if (session('ref_booking_submitted'))
    @push('js_section')
    <script>window.addEventListener('load', function () { if (window.gsRefTrack) { window.gsRefTrack('ref_booking_submitted', { eligible: @json(session('ref_booking_submitted')) }); } });</script>
    @endpush
@endif
