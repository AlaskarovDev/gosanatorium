@extends('layout_inner_page')

@php $range = $min . '–' . $max; @endphp

@section('title')
    <title>{{ __('referral.meta_title', ['max' => $max]) }}</title>
    <meta name="title" content="{{ __('referral.meta_title', ['max' => $max]) }}">
    <meta name="description" content="{{ __('referral.meta_description', ['range' => $range]) }}">
@endsection

@push('style_section')
<style>
    .gsref-hero { background: #1e293b; padding: 150px 0 44px; color: #fff; text-align: center; }
    .gsref-hero h1 { color: #fff; font-size: 34px; line-height: 1.25; margin: 0 auto 12px; max-width: 820px; }
    .gsref-hero p { color: rgba(255,255,255,.8); margin: 0 auto; max-width: 680px; font-size: 17px; line-height: 1.55; }
    .gsref-section { padding: 36px 0 80px; background: #f8fafc; }
    .gsref-steps { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin: 0 0 28px; padding: 0; list-style: none; }
    .gsref-step { background: #fff; border: 1px solid #e8eef4; border-radius: 14px; padding: 18px; display: flex; gap: 12px; align-items: center; font-weight: 700; color: #1a2540; }
    .gsref-step__n { flex: 0 0 36px; height: 36px; border-radius: 50%; background: #1a9e87; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 17px; }
    .gsref-grid { display: grid; grid-template-columns: minmax(0, 1fr) 400px; gap: 28px; align-items: start; }
    .gsref-card { background: #fff; border: 1px solid #e8eef4; border-radius: 16px; padding: 22px; margin-bottom: 20px; }
    .gsref-card h2 { font-size: 22px; font-weight: 800; color: #1a2540; margin: 0 0 14px; }
    .gsref-table { width: 100%; border-collapse: collapse; }
    .gsref-table th { text-align: left; font-size: 13px; color: #64748b; font-weight: 600; padding: 0 0 8px; border-bottom: 1px solid #e8eef4; }
    .gsref-table td { padding: 11px 0; border-bottom: 1px solid #f1f5f9; color: #1a2540; vertical-align: middle; }
    .gsref-table td:last-child, .gsref-table th:last-child { text-align: right; white-space: nowrap; padding-left: 12px; }
    .gsref-table a { color: #1a2540; font-weight: 600; text-decoration: none; overflow-wrap: anywhere; }
    .gsref-table a:hover { color: #1a9e87; text-decoration: underline; }
    .gsref-pct { display: inline-block; background: #dcfce7; color: #166534; font-weight: 800; border-radius: 10px; padding: 3px 10px; }
    .gsref-form { position: sticky; top: 100px; }
    .gsref-form label { display: block; font-weight: 600; font-size: 14px; color: #1a2540; margin: 12px 0 4px; }
    .gsref-form input[type=text], .gsref-form input[type=tel], .gsref-form input[type=email], .gsref-form select { width: 100%; min-width: 0; height: 48px; border: 1px solid #d5dee8; border-radius: 10px; padding: 0 12px; font-size: 16px; background: #fff; color: #1a2540; }
    .gsref-phone { display: grid; grid-template-columns: 150px minmax(0, 1fr); gap: 8px; }
    .gsref-check { display: flex; gap: 10px; align-items: flex-start; font-weight: 400 !important; font-size: 14px !important; color: #334155 !important; margin-top: 14px !important; cursor: pointer; }
    .gsref-check input { width: 20px; height: 20px; flex: 0 0 20px; margin-top: 1px; accent-color: #1a9e87; }
    .gsref-check a { color: #0f766e; text-decoration: underline; }
    .gsref-hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
    .gsref-submit { width: 100%; height: 50px; border: 0; border-radius: 10px; background: #1a9e87; color: #fff; font-weight: 700; font-size: 16px; margin-top: 16px; cursor: pointer; }
    .gsref-submit:hover { background: #158573; }
    .gsref-err { color: #b91c1c; font-size: 13px; margin-top: 4px; }
    .gsref-result { border-color: #99f6e4; background: #f0fdfa; scroll-margin-top: 110px; }
    .gsref-result h2 { color: #0f766e; }
    .gsref-acc { border-top: 1px solid #e8eef4; }
    .gsref-acc details { border-bottom: 1px solid #e8eef4; }
    .gsref-acc summary { cursor: pointer; list-style: none; padding: 14px 28px 14px 0; font-weight: 700; color: #1a2540; position: relative; }
    .gsref-acc summary::-webkit-details-marker { display: none; }
    .gsref-acc summary::after { content: '+'; position: absolute; right: 4px; top: 10px; font-size: 22px; color: #1a9e87; }
    .gsref-acc details[open] summary::after { content: '−'; }
    .gsref-acc .gsref-acc__body { padding: 0 0 14px; color: #334155; line-height: 1.6; }
    .gsref-acc ul { margin: 0; padding-left: 20px; }
    .gsref-acc li { margin-bottom: 8px; }
    .gsref-off { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; border-radius: 12px; padding: 14px 16px; }
    @media (max-width: 991px) { .gsref-grid { grid-template-columns: 1fr; } .gsref-form { position: static; } }
    @media (max-width: 767px) {
        .gsref-hero { padding: 118px 0 30px; } .gsref-hero h1 { font-size: 25px; } .gsref-hero p { font-size: 16px; }
        .gsref-steps { grid-template-columns: 1fr; gap: 8px; margin-bottom: 20px; } .gsref-step { padding: 10px 14px; } .gsref-step__n { flex-basis: 30px; height: 30px; font-size: 15px; } .gsref-card { padding: 18px 16px; }
        .gsref-phone { grid-template-columns: 128px minmax(0, 1fr); }
    }
</style>
@endpush

@section('front-content')
    <section class="gsref-hero">
        <div class="container">
            <h1>{{ __('referral.h1', ['max' => $max]) }}</h1>
            <p>{{ __('referral.subtitle', ['range' => $range]) }}</p>
        </div>
    </section>

    <section class="gsref-section">
        <div class="container">
            <ol class="gsref-steps">
                <li class="gsref-step"><span class="gsref-step__n">1</span>{{ __('referral.step1') }}</li>
                <li class="gsref-step"><span class="gsref-step__n">2</span>{{ __('referral.step2') }}</li>
                <li class="gsref-step"><span class="gsref-step__n">3</span>{{ __('referral.step3') }}</li>
            </ol>

            <div class="gsref-grid">
                <div>
                    @if ($code)
                        <div class="gsref-card gsref-result" id="ref-result">
                            <h2>{{ __('referral.result_title') }}</h2>
                            @include('referral._share', ['refCode' => $code])
                        </div>
                    @endif

                    <div class="gsref-card">
                        <h2>{{ __('referral.table_title') }}</h2>
                        @if ($table->isEmpty())
                            <p class="m-0 text-muted">{{ $enabled ? __('referral.table_empty') : __('referral.program_off') }}</p>
                        @else
                            <table class="gsref-table">
                                <thead><tr><th>{{ __('referral.table_sanatorium') }}</th><th>{{ __('referral.table_percent') }}</th></tr></thead>
                                <tbody>
                                @foreach ($table as $svc)
                                    <tr>
                                        <td><a href="{{ route('front.tourbooking.services.show', ['slug' => $svc->slug]) }}">{{ $svc->title }}</a></td>
                                        <td><span class="gsref-pct">{{ \App\Services\Referral\ReferralService::formatPercent((float) $svc->referral_percent) }}%</span></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>

                    <div class="gsref-card gsref-acc">
                        <details>
                            <summary>{{ __('referral.terms_title') }}</summary>
                            <div class="gsref-acc__body"><ul>@foreach ($terms as $t)<li>{{ $t }}</li>@endforeach</ul></div>
                        </details>
                    </div>

                    <div class="gsref-card gsref-acc">
                        <h2 style="margin-top:4px">{{ __('referral.faq_title') }}</h2>
                        @foreach ($faq as [$q, $a])
                            <details>
                                <summary>{{ $q }}</summary>
                                <div class="gsref-acc__body">{{ $a }}</div>
                            </details>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="gsref-card gsref-form" id="ref-form">
                        <h2>{{ __('referral.form_title') }}</h2>
                        @if (! $enabled)
                            <div class="gsref-off">{{ __('referral.program_off') }}</div>
                        @else
                            <form method="POST" action="{{ url('/privedi-druga') }}" novalidate data-ref-form>
                                @csrf
                                <div class="gsref-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                                <label for="refName">{{ __('referral.name') }}</label>
                                <input type="text" id="refName" name="name" value="{{ old('name') }}" required maxlength="80" autocomplete="given-name">
                                @error('name')<div class="gsref-err">{{ $message }}</div>@enderror

                                <label for="refPhone">{{ __('referral.phone') }}</label>
                                <div class="gsref-phone">
                                    <select name="country" aria-label="{{ __('referral.country') }}">
                                        @foreach ($countries as $iso => [$cname, $dial])
                                            <option value="{{ $iso }}" @selected(old('country', 'RU') === $iso)>{{ $cname }} {{ $dial }}</option>
                                        @endforeach
                                    </select>
                                    <input type="tel" id="refPhone" name="phone" value="{{ old('phone') }}" required maxlength="30" inputmode="tel" autocomplete="tel-national" placeholder="900 123-45-67">
                                </div>
                                @error('phone')<div class="gsref-err">{{ $message }}</div>@enderror

                                <label for="refEmail">{{ __('referral.email') }}</label>
                                <input type="email" id="refEmail" name="email" value="{{ old('email') }}" maxlength="190" autocomplete="email">
                                @error('email')<div class="gsref-err">{{ $message }}</div>@enderror

                                <label class="gsref-check">
                                    <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                                    <span>{{ __('referral.consent') }} (<a href="{{ route('privacy-policy') }}" target="_blank" rel="noopener">{{ __('referral.consent_link') }}</a>)</span>
                                </label>
                                @error('consent')<div class="gsref-err">{{ $message }}</div>@enderror

                                <button type="submit" class="gsref-submit">{{ __('referral.submit') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    @php
        $faqLd = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($qa) => ['@type' => 'Question', 'name' => $qa[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]]], $faq),
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($faqLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endsection

@push('js_section')
@if ($code)
<script>
    window.addEventListener('load', function () { if (window.gsRefTrack) { window.gsRefTrack('ref_link_created', { code: @json($code->code) }); } });
</script>
@endif
@endpush
