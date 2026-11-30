{{-- «Приведи друга» on the booking form (5.2): chip for the code from the gs_ref cookie, or a field to type a code.
     Never changes the price and never shows eligibility reasons. --}}
@php
    $refSvc = app(\App\Services\Referral\ReferralService::class);
    $refOn = $refSvc->enabled();
    $refTyped = old('referral_code');
    $refCookie = $refOn ? $refSvc->findActiveCode(request()->cookie(\App\Services\Referral\ReferralService::COOKIE)) : null;
    $refValue = $refTyped !== null ? $refTyped : ($refCookie?->code ?? '');
    $refChip = $refTyped === null && $refCookie;
@endphp
@if ($refOn)
<div class="gb-full gb-ref" data-ref-box data-check-url="{{ url('/referral/check') }}" data-not-found="{{ __('referral.code_not_found') }}" data-accepted="{{ __('referral.code_accepted', ['code' => '__CODE__']) }}">
    <input type="hidden" name="referral_source" value="{{ $refChip ? 'cookie' : 'typed' }}" data-ref-source>
    <div class="gb-ref-chip" data-ref-chip @unless ($refChip) hidden @endunless>
        <span data-ref-chip-text>{{ $refChip ? __('referral.code_accepted', ['code' => $refCookie->code]) : '' }}</span>
        <button type="button" class="gb-ref-x" data-ref-remove aria-label="{{ __('referral.code_remove') }}">×</button>
    </div>
    <button type="button" class="gb-ref-toggle" data-ref-toggle @if ($refChip || $refTyped) hidden @endif>{{ __('referral.invited_link') }}</button>
    <div class="gb-ref-field" data-ref-field @if ($refChip || ! $refTyped) hidden @endif>
        <label class="gb-label" for="gbRefCode">{{ __('referral.code_label') }}</label>
        <input type="text" id="gbRefCode" name="referral_code" class="gb-input @error('referral_code') is-invalid @enderror" value="{{ $refValue }}" maxlength="12" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="{{ __('referral.code_placeholder') }}" data-ref-input @if (! $refChip && ! $refTyped) disabled @endif>
        <div class="gb-error" data-ref-error @unless ($errors->has('referral_code')) hidden @endunless>{{ $errors->first('referral_code') ?: __('referral.code_not_found') }}</div>
    </div>
</div>
<style>
    .gb-ref-toggle{background:none;border:0;padding:0;color:var(--gb-accent,#1a9e87);font-weight:600;font-size:14px;text-decoration:underline;text-underline-offset:3px;cursor:pointer;text-align:left}
    .gb-ref-chip{display:inline-flex;align-items:center;gap:8px;max-width:100%;background:#f1f5f9;border:1px solid #e2e8f0;color:#334155;border-radius:999px;padding:6px 6px 6px 14px;font-size:14px;font-weight:600}
    .gb-ref-chip span{overflow-wrap:anywhere}
    .gb-ref-x{flex:0 0 28px;width:28px;height:28px;border-radius:50%;border:0;background:#e2e8f0;color:#334155;font-size:18px;line-height:1;cursor:pointer}
    .gb-ref-x:hover{background:#cbd5e1}
    .gb-ref-field .gb-input{text-transform:uppercase;letter-spacing:1px;max-width:260px}
    .gb-ref [hidden]{display:none!important}
</style>
<script>
(function () {
    var box = document.currentScript.previousElementSibling.previousElementSibling;
    if (!box || !box.hasAttribute('data-ref-box')) { box = document.querySelector('[data-ref-box]'); }
    var chip = box.querySelector('[data-ref-chip]'), chipText = box.querySelector('[data-ref-chip-text]');
    var toggle = box.querySelector('[data-ref-toggle]'), field = box.querySelector('[data-ref-field]');
    var input = box.querySelector('[data-ref-input]'), err = box.querySelector('[data-ref-error]'), source = box.querySelector('[data-ref-source]');
    var track = function (n, p) { if (window.gsRefTrack) { window.gsRefTrack(n, p || {}); } };
    var lastChecked = '';
    function openField() {
        toggle.hidden = true; field.hidden = false; input.disabled = false; source.value = 'typed'; input.focus();
    }
    toggle.addEventListener('click', openField);
    box.querySelector('[data-ref-remove]').addEventListener('click', function () {
        document.cookie = 'gs_ref=; Max-Age=0; path=/';
        chip.hidden = true; input.value = ''; input.disabled = true; field.hidden = true; toggle.hidden = false; source.value = 'typed';
    });
    function check() {
        var v = (input.value || '').toUpperCase().replace(/[^A-Z0-9]/g, '');
        input.value = v;
        err.hidden = true; input.classList.remove('is-invalid');
        if (!v || v === lastChecked) { return; }
        lastChecked = v;
        track('ref_code_entered', { code: v });
        fetch(box.getAttribute('data-check-url') + '?code=' + encodeURIComponent(v), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : { valid: null }; })
            .then(function (d) {
                if (d.valid === false) {
                    err.textContent = box.getAttribute('data-not-found'); err.hidden = false; input.classList.add('is-invalid');
                    track('ref_code_not_found', { code: v });
                } else if (d.valid) {
                    chipText.textContent = box.getAttribute('data-accepted').replace('__CODE__', d.code);
                    chip.hidden = false; field.hidden = true; input.value = d.code;
                }
            }).catch(function () {});
    }
    input.addEventListener('change', check);
    input.addEventListener('blur', check);
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); check(); } });
})();
</script>
@endif
