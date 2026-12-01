@extends('layout_inner_page')

@section('title')
    @php $gsCatH1 = $disease ? $disease->h1 : 'Санатории Азербайджана и Грузии с лечением'; @endphp
    <title>{{ $disease ? $disease->h1 : \Modules\TourBooking\App\Services\SeoText::catalogTitle() }}</title>
    <meta name="title" content="{{ $gsCatH1 }}">
    @if ($services->currentPage() > 1 || ($filtersActive ?? false) || ($sort ?? 'popular') !== 'popular' || ($view ?? 'list') === 'map')
        <meta name="robots" content="noindex, follow">
    @endif
    <meta name="description" content="{{ $disease ? \Illuminate\Support\Str::limit(strip_tags($disease->description ?? $disease->name), 160) : 'Все санатории Нафталана и Грузии на одном сайте. Сравните цены, процедуры и отзывы. ' . \App\Services\CompanyFacts::plural(company_facts()->partnersCount(), 'санаторий', 'санатория', 'санаториев') . ' в каталоге. Бронирование без предоплаты.' }}">
@endsection

@push('style_section')
    <style>
        .sc-hero { position: relative; isolation: isolate; padding: 176px 0 56px; color: #fff; background: #0f2a2a center/cover no-repeat; }
        .sc-hero::before { content: ""; position: absolute; inset: 0; z-index: -1; background: linear-gradient(100deg, rgba(8,24,36,.88) 0%, rgba(8,32,40,.72) 48%, rgba(8,32,40,.35) 100%); }
        .sc-hero .container { position: relative; }
        .sc-crumbs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; font-size: 14px; color: rgba(255,255,255,.65); }
        .sc-crumbs a { color: rgba(255,255,255,.9); }
        .sc-crumbs a:hover { color: #fff; text-decoration: underline; }
        .sc-hero h1 { color: #fff; font-size: 42px; line-height: 1.15; letter-spacing: -.01em; margin: 0 0 14px; max-width: 760px; text-wrap: balance; }
        .sc-hero__lead { color: rgba(255,255,255,.82); font-size: 17px; line-height: 1.6; max-width: 640px; margin: 0 0 24px; text-wrap: pretty; }
        .sc-stats { display: flex; flex-wrap: wrap; gap: 10px; margin: 0 0 26px; padding: 0; list-style: none; }
        .sc-stats li { display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 999px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2); backdrop-filter: blur(6px); font-size: 14px; color: #fff; font-variant-numeric: tabular-nums; }
        .sc-stats i { color: #5eead4; }
        .sc-stats strong { font-weight: 700; }
        .sc-resorts { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .sc-resorts__label { font-size: 13px; font-weight: 600; color: rgba(255,255,255,.7); margin-right: 4px; }
        .sc-resort { display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 8px 0 14px; border-radius: 999px; background: #fff; color: #1a2540; font-size: 14px; font-weight: 600; box-shadow: 0 4px 14px rgba(0,0,0,.18); transition: transform .2s ease, background-color .2s ease, color .2s ease; }
        .sc-resort span { min-width: 24px; height: 24px; padding: 0 7px; border-radius: 999px; background: #e7f6f3; color: #12806d; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; font-variant-numeric: tabular-nums; }
        .sc-resort:hover { color: #12806d; transform: translateY(-1px); }
        .sc-resort.is-on { background: #1a9e87; color: #fff; }
        .sc-resort.is-on span { background: rgba(255,255,255,.22); color: #fff; }
        .gs-disease-credit { text-align: center; font-size: 12px; color: #94a3b8; margin-top: 24px; }
        .gs-reset-link { color: var(--tg-theme-primary, #1a9e87); font-weight: 600; text-decoration: underline; }
        .gs-filter-empty { text-align: center; padding: 56px 16px; background: #fff; border-radius: 18px; box-shadow: 0 0 0 1px rgba(16,24,40,.06); }
        .gs-filter-empty p { font-size: 18px; color: #334155; margin-bottom: 20px; }
        .gs-reset-filters-btn { display: inline-block; padding: 12px 28px; border-radius: 50px; background: var(--tg-theme-primary, #1a9e87); color: #fff; font-weight: 600; }
        .gs-reset-filters-btn:hover { color: #fff; opacity: .9; }
        .tg-page-section { padding: 32px 0 80px; background: #f4f7f9; }
        @media (prefers-reduced-motion: reduce) { .sc-resort { transition: none; } .sc-resort:hover { transform: none; } }
        @media (max-width: 991px) { .sc-hero { padding: 140px 0 44px; } .sc-hero h1 { font-size: 34px; } }
        @media (max-width: 767px) {
            .sc-hero { padding: 116px 0 32px; }
            .sc-hero::before { background: linear-gradient(180deg, rgba(8,24,36,.78) 0%, rgba(8,32,40,.9) 100%); }
            .sc-hero h1 { font-size: 28px; }
            .sc-hero__lead { font-size: 15px; line-height: 1.5; margin-bottom: 16px; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
            .sc-stats li:nth-child(n+3) { display: none; }
            .sc-stats { gap: 8px; margin-bottom: 18px; }
            .sc-stats li { padding: 7px 12px; font-size: 13px; }
            .sc-resorts { flex-wrap: nowrap; overflow-x: auto; margin: 0 -15px; padding: 2px 15px 8px; scrollbar-width: none; }
            .sc-resorts::-webkit-scrollbar { display: none; }
            .sc-resorts__label { display: none; }
            .sc-resort { flex: none; height: 36px; }
            .tg-page-section { padding: 20px 0 60px; }
        }
    </style>
@endpush

@section('front-content')
    @php
        $scLang = request()->attributes->get('display_lang') ?: app()->getLocale();
        $scImg = $disease && $disease->image ? $disease->image_url : asset('frontend/assets/img/hero/hero-sairme-1200.webp');
        $scLead = $disease && $disease->description
            ? \Illuminate\Support\Str::limit(strip_tags($disease->description), 260)
            : (company_fact('catalog_intro') !== '' ? company_fact('catalog_intro') : '');
        $scHero = $hero ?? null;
        $scResortUrl = function (?int $id) {
            $q = http_build_query(array_filter(array_merge(request()->except(['page', 'destination_id', 'country']), ['destination_id' => $id]), fn ($x) => $x !== null && $x !== ''));

            return url()->current() . ($q !== '' ? '?' . $q : '');
        };
    @endphp
    <section class="sc-hero" style="background-image: url('{{ $scImg }}');">
        <div class="container">
            <nav class="sc-crumbs" aria-label="Breadcrumb">
                <a href="{{ route('home') }}">{{ __('translate.Home') }}</a>
                <span aria-hidden="true">/</span>
                @if ($disease)
                    <a href="{{ localize_front_url('/napravleniya-lecheniya') }}">{{ $scLang === 'ru' ? 'Направления лечения' : 'Treatment directions' }}</a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page">{{ $disease->name }}</span>
                @else
                    <span aria-current="page">Все санатории</span>
                @endif
            </nav>
            <h1>{{ $gsCatH1 ?? ($disease ? $disease->h1 : 'Санатории Азербайджана и Грузии с лечением') }}</h1>
            @if ($scLead !== '')
                <p class="sc-hero__lead">{{ $scLead }}</p>
            @endif
            @if ($scHero && $scHero['total'] > 0)
                <ul class="sc-stats">
                    <li><i class="fa-regular fa-hotel" aria-hidden="true"></i><span><strong>{{ $scHero['total'] }}</strong> {{ trans_choice('санаторий|санатория|санаториев', $scHero['total'], [], 'ru') }}</span></li>
                    @if ($scHero['countries'] > 1)
                        <li><i class="fa-regular fa-earth-europe" aria-hidden="true"></i><span>Азербайджан и Грузия</span></li>
                    @endif
                    @if ($scHero['price_min'] > 0)
                        <li><i class="fa-regular fa-tag" aria-hidden="true"></i><span>от <strong>{!! currency_span($scHero['price_min']) !!}</strong> за ночь</span></li>
                    @endif
                    <li><i class="fa-regular fa-circle-check" aria-hidden="true"></i><span>Бронирование без предоплаты</span></li>
                </ul>
            @endif
            @if ($scHero && $scHero['resorts']->count() > 1)
                <div class="sc-resorts" role="group" aria-label="Популярные курорты">
                    <span class="sc-resorts__label">Популярные курорты:</span>
                    @foreach ($scHero['resorts'] as $r)
                        @php $rOn = (int) ($f['destination_id'] ?? 0) === $r['id']; @endphp
                        <a href="{{ $scResortUrl($rOn ? null : $r['id']) }}" @class(['sc-resort', 'is-on' => $rOn]) @if ($rOn) aria-current="true" @endif rel="nofollow">{{ $r['name'] }} <span>{{ $r['count'] }}</span></a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="tg-page-section">
        <div class="container">
            @include('tourbooking::front.diseases._catalog')
            @if ($disease)
                @include('partials.medical_disclaimer')
            @endif
            @if ($disease && $disease->image_credit)
                <div class="gs-disease-credit">{{ $disease->image_credit }}</div>
            @endif
        </div>
    </section>

    {{-- Task 14: ItemList + BreadcrumbList JSON-LD --}}
    @php
        $sdCrumbs = [\App\Support\Breadcrumbs::home()];
        if ($disease) {
            $sdCrumbs[] = ['name' => 'Направления лечения', 'url' => localize_front_url('/napravleniya-lecheniya')];
            $sdCrumbs[] = ['name' => (string) $disease->name, 'url' => null];
        } else {
            $sdCrumbs[] = ['name' => 'Санатории', 'url' => null];
        }
        $sdOffset = method_exists($services, 'firstItem') ? ($services->firstItem() ?? 1) : 1;
    @endphp
    @include('partials.breadcrumb_trail', ['crumbs' => $sdCrumbs])
    {!! \App\Support\StructuredData::script(\App\Support\StructuredData::itemList($disease ? (string) $disease->name : 'Санатории', method_exists($services, 'getCollection') ? $services->getCollection() : $services, $sdOffset)) !!}
@endsection
