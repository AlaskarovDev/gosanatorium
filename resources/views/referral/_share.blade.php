{{-- Code + link + share buttons. Expects $refCode (ReferralCode). --}}
@php
    $refLink = $refCode->link();
    $refShare = __('referral.share_text', ['link' => $refLink]);
@endphp
<div class="gsref-share" data-ref-share>
    <div class="gsref-share__row"><span class="gsref-share__label">{{ __('referral.your_code') }}</span> <b class="gsref-share__code">{{ $refCode->code }}</b></div>
    <div class="gsref-share__row gsref-share__row--link"><span class="gsref-share__label">{{ __('referral.your_link') }}</span>
        <input class="gsref-share__link" type="text" value="{{ $refLink }}" readonly aria-label="{{ __('referral.your_link') }}" data-ref-link>
    </div>
    <div class="gsref-share__btns">
        <button type="button" class="gsref-btn gsref-btn--copy" data-ref-copy data-done="{{ __('referral.copied') }}">{{ __('referral.copy') }}</button>
        <a class="gsref-btn gsref-btn--wa" href="https://wa.me/?text={{ rawurlencode($refShare) }}" target="_blank" rel="noopener" data-ref-channel="whatsapp">{{ __('referral.send_whatsapp') }}</a>
        <a class="gsref-btn gsref-btn--tg" href="https://t.me/share/url?url={{ rawurlencode($refLink) }}&text={{ rawurlencode(str_replace($refLink, '', $refShare)) }}" target="_blank" rel="noopener" data-ref-channel="telegram">{{ __('referral.send_telegram') }}</a>
    </div>
</div>
@once
@push('style_section')
<style>
    .gsref-share { background: #fff; border: 1px solid #d1fae5; border-radius: 14px; padding: 16px; text-align: left; max-width: 560px; margin: 0 auto; }
    .gsref-share__row { margin-bottom: 10px; color: #334155; }
    .gsref-share__label { font-size: 14px; color: #64748b; margin-right: 4px; }
    .gsref-share__code { font-size: 22px; letter-spacing: 2px; color: #0f766e; }
    .gsref-share__row--link { display: flex; flex-direction: column; gap: 4px; }
    .gsref-share__link { width: 100%; min-width: 0; border: 1px solid #d5dee8; border-radius: 10px; padding: 10px 12px; font-size: 15px; background: #f8fafc; color: #1a2540; }
    .gsref-share__btns { display: flex; flex-wrap: wrap; gap: 8px; }
    .gsref-btn { flex: 1 1 160px; display: inline-flex; align-items: center; justify-content: center; min-height: 46px; padding: 10px 14px; border-radius: 10px; border: 0; font-weight: 700; font-size: 15px; text-decoration: none; cursor: pointer; color: #fff; text-align: center; }
    .gsref-btn--copy { background: #1a9e87; } .gsref-btn--copy:hover { background: #158573; color: #fff; }
    .gsref-btn--wa { background: #25d366; } .gsref-btn--wa:hover { background: #1ebe5a; color: #fff; }
    .gsref-btn--tg { background: #229ed9; } .gsref-btn--tg:hover { background: #1b8bc0; color: #fff; }
</style>
@endpush
@push('js_section')
<script>
(function () {
    document.querySelectorAll('[data-ref-share]').forEach(function (box) {
        var input = box.querySelector('[data-ref-link]');
        var copy = box.querySelector('[data-ref-copy]');
        var label = copy.textContent;
        var track = function (ch) { if (window.gsRefTrack) { window.gsRefTrack('ref_share_click', { channel: ch }); } };
        copy.addEventListener('click', function () {
            var done = function () { copy.textContent = copy.getAttribute('data-done'); setTimeout(function () { copy.textContent = label; }, 2000); };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(input.value).then(done, function () { input.select(); document.execCommand('copy'); done(); });
            } else { input.select(); document.execCommand('copy'); done(); }
            track('copy');
        });
        input.addEventListener('focus', function () { input.select(); });
        box.querySelectorAll('[data-ref-channel]').forEach(function (a) {
            a.addEventListener('click', function () { track(a.getAttribute('data-ref-channel')); });
        });
    });
})();
</script>
@endpush
@endonce
