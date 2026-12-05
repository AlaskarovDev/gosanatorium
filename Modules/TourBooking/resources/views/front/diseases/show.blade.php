@extends('layout_inner_page')

@section('title')
    <title>{{ $disease->h1 }}</title>
    <meta name="title" content="{{ $disease->h1 }}">
    <meta name="description" content="{{ $disease->meta_description }}">
@endsection

@push('style_section')
    <style>
        .tg-page-hero {
            position: relative;
            background-color: #1e293b;
            background-size: cover;
            background-position: center;
            padding: 180px 0 60px;
            color: #fff;
            text-align: center;
        }
        .tg-page-hero .container { position: relative; z-index: 1; }
        .tg-page-hero h1 { text-shadow: 0 2px 8px rgba(0,0,0,.5); }
        .tg-page-hero p { text-shadow: 0 1px 6px rgba(0,0,0,.6); color: rgba(255,255,255,.9); }
        .gs-disease-note { max-width: 860px; margin: 32px auto 0; padding: 20px 24px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; }
        .gs-disease-note__title { font-weight: 700; font-size: 17px; color: #0f172a; margin-bottom: 10px; }
        .gs-disease-note ul { margin: 0; padding-left: 20px; list-style: disc; }
        .gs-disease-note li { margin: 6px 0; color: #334155; font-size: 15px; line-height: 1.55; }
        .gs-disease-note a { text-decoration: underline; }
        .gs-disease-credit { text-align: center; font-size: 12px; color: #94a3b8; margin-top: 24px; }
        .tg-page-hero h1 { color: #fff; font-size: 38px; margin-bottom: 12px; }
        .tg-page-hero p { color: rgba(255,255,255,.7); max-width: 720px; margin: 0 auto; }
        .tg-page-hero .tg-breadcrumb { margin-bottom: 18px; font-size: 14px; color: rgba(255,255,255,.6); }
        .tg-page-hero .tg-breadcrumb a { color: rgba(255,255,255,.85); }
        .tg-page-section { padding: 60px 0 80px; background: #f8fafc; }
        @media (max-width: 767px) { .tg-page-hero { padding: 130px 0 40px; } .tg-page-hero h1 { font-size: 28px; } }
    </style>
@endpush

@section('front-content')
    <section class="tg-page-hero" style="background-image: linear-gradient(rgba(15,23,42,.62), rgba(15,23,42,.72)), url('{{ $disease->image ? $disease->image_url : asset('images/og-default.jpg') }}');">
        <div class="container">
            <div class="tg-breadcrumb">
                <a href="{{ route('home') }}">{{ __('translate.Home') }}</a>
                <span> / </span>
                <a href="{{ route('diseases.index') }}">{{ \Modules\TourBooking\App\Models\Disease::t('Sanatoriums by Treatment Profile') }}</a>
                <span> / {{ $disease->name }}</span>
            </div>
            <h1>{{ $disease->h1 }}</h1>
            @php
                $gsIntro = trim(strip_tags($disease->public_description));
                // placeholder texts from the admin panel («aaaa», one word) → the generated meta description
                if ($gsIntro === '') {
                    $gsIntro = (string) $disease->meta_description;
                }
            @endphp
            @if ($gsIntro !== '')
                <p>{{ \Illuminate\Support\Str::limit($gsIntro, 400) }}</p>
            @endif
        </div>
    </section>

    <section class="tg-page-section">
        <div class="container">
            @if ($services->count() > 0)
                @include('tourbooking::front.services.services-item', [
                    'allServices' => $services,
                    'isListView' => 'false',
                ])
            @else
                <div class="gs-disease-empty">{{ \Modules\TourBooking\App\Models\Disease::t('Coming soon') }}</div>
            @endif
            {{-- Audit 06.12.2026 (item 4): what sanatorium treatment is and is not, for every disease page --}}
            <div class="gs-disease-note">
                <div class="gs-disease-note__title">Важно знать перед поездкой</div>
                <ul>
                    <li>Санаторное лечение проводится вне обострения и дополняет лечение у вашего врача, но не заменяет его.</li>
                    <li>Программу процедур назначает врач санатория после осмотра при заезде, с учётом ваших анализов и диагноза.</li>
                    <li>Есть противопоказания (острые состояния, онкология, беременность и др.): <a href="{{ localize_front_url('/naftalan-protivopokazaniya') }}">полный список</a>.</li>
                    <li>При обострении, сильной боли или новых симптомах сначала обратитесь к врачу по месту жительства.</li>
                </ul>
            </div>
            @include('partials.medical_disclaimer')
            @if ($disease->image_credit)
                <div class="gs-disease-credit">{{ $disease->image_credit }}</div>
            @endif
        </div>
    </section>
    @php
        $gsCrumbs = [
            \App\Support\Breadcrumbs::home(),
            ['name' => \Modules\TourBooking\App\Models\Disease::t('Sanatoriums by Treatment Profile'), 'url' => route('diseases.index')],
            ['name' => (string) $disease->name, 'url' => null],
        ];
    @endphp
    @include('partials.breadcrumb_trail', ['crumbs' => $gsCrumbs])
    {!! \App\Support\StructuredData::script(array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'MedicalWebPage',
        'name' => (string) $disease->h1,
        'url' => url()->current(),
        'inLanguage' => app()->getLocale(),
        'about' => ['@type' => 'MedicalCondition', 'name' => (string) $disease->name],
        'lastReviewed' => optional($disease->updated_at)->toDateString(),
        'publisher' => ['@id' => \App\Support\StructuredData::ORG_ID],
    ])) !!}
@endsection
