@extends('layout_inner_page')

{{-- Georgia page /hotels/gruziya («Санатории Грузии»). Data: App\Support\GeorgiaHub; texts: Admin → «🇬🇪 Страница Грузии». --}}

@section('title')
    <title>{{ $hub['h1'] }}</title>
@endsection

@php
    $ghHero = collect($regions)->pluck('image')->filter()->first();
    $ghCount = $services->count();
    $ghPlural = fn ($n) => \Modules\TourBooking\App\Services\DestinationListing::plural((int) $n, 'санаторий', 'санатория', 'санаториев');
    $ghRows = $services->map(fn ($s) => [
        'name' => gs_display_title($s->translation?->title ?: $s->title),
        'url' => route('front.tourbooking.services.show', ['slug' => $s->slug]),
        'resort' => $s->gs_resort,
        'resort_url' => $s->gs_resort_url,
        'profile' => \App\Support\GeorgiaHub::serviceProfile($s),
        'price' => ($s->gs_from_price !== null && $s->gs_from_price > 0) ? (float) $s->gs_from_price : null,
        'basis' => \Modules\TourBooking\App\Services\FromPrice::shortLabel($s),
        'airport' => $s->gs_airport,
        'rating' => (float) ($s->active_reviews_avg_rating ?? 0),
        'reviews' => (int) ($s->active_reviews_count ?? 0),
        'rank' => sanatoriumPriorityRank($s),
        'segment' => \App\Support\PriceSegment::of($s),
    ])->sortBy(fn ($r) => [$r['rank'], $r['price'] ?? PHP_FLOAT_MAX])->values();
    $hasHtml = fn ($html) => filled(trim(strip_tags((string) $html)));
@endphp

@push('style_section')
    @if ($ghHero)
        <link rel="preload" as="image" href="{{ asset($ghHero) }}" fetchpriority="high">
    @endif
    <style>
        .gsd-hero { position: relative; background-color: #1e293b; background-size: cover; background-position: center; padding: 180px 0 56px; color: #fff; }
        .gsd-crumbs { font-size: 14px; color: rgba(255,255,255,.7); margin: 0 0 16px; padding: 0; list-style: none; display: flex; flex-wrap: wrap; gap: 6px; }
        .gsd-crumbs li + li::before { content: "/"; margin-right: 6px; color: rgba(255,255,255,.5); }
        .gsd-crumbs a { color: rgba(255,255,255,.9); }
        .gsd-hero h1 { color: #fff; font-size: 40px; line-height: 1.2; margin: 0 0 10px; text-shadow: 0 2px 8px rgba(0,0,0,.45); text-transform: none; }
        .gsd-hero-sub { color: rgba(255,255,255,.9); font-size: 17px; margin: 0; max-width: 720px; }
        .gsd-hero-meta { display: flex; flex-wrap: wrap; gap: 8px; margin: 18px 0 0; padding: 0; list-style: none; }
        .gsd-hero-meta li { background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25); border-radius: 999px; padding: 6px 14px; font-size: 14px; color: #fff; }
        .gsd-section { padding: 40px 0 70px; background: #f8fafc; }
        .gsd-intro { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 22px 26px; margin-bottom: 26px; color: #334155; font-size: 16px; line-height: 1.7; }
        .gsd-seo { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 26px 28px; margin-top: 34px; color: #334155; font-size: 16px; line-height: 1.75; }
        .gsd-intro > :last-child, .gsd-seo > :last-child { margin-bottom: 0; }
        .gsd-seo h2, .gsd-faq h2, .gh-h2 { font-size: 26px; margin: 0 0 14px; color: #0f172a; text-transform: none; }
        .gsd-seo h3 { font-size: 20px; margin: 18px 0 10px; color: #0f172a; text-transform: none; }
        .gh-block { margin-top: 40px; }
        .gh-block:first-child { margin-top: 0; }
        .gh-lead { color: #64748b; font-size: 15px; margin: -6px 0 18px; }

        /* Region tiles */
        .gh-regions { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }
        .gh-region { display: flex; flex-direction: column; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; color: #0f172a; text-decoration: none; transition: box-shadow .2s, transform .2s; }
        .gh-region:hover { box-shadow: 0 12px 30px rgba(15,23,42,.1); transform: translateY(-2px); color: #0f172a; }
        .gh-region__img { aspect-ratio: 16 / 10; background: #e2e8f0 center / cover no-repeat; }
        .gh-region__body { display: flex; flex-direction: column; gap: 6px; padding: 16px 18px 18px; flex: 1; }
        .gh-region__name { font-size: 22px; font-weight: 800; margin: 0; color: #0f172a; text-transform: none; }
        .gh-region__profile { font-size: 14px; color: #475569; line-height: 1.5; margin: 0; }
        .gh-region__meta { font-size: 14px; color: #64748b; margin: 0; }
        .gh-region__foot { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: auto; padding-top: 10px; }
        .gh-region__price { font-weight: 800; color: #0f766e; font-size: 17px; }
        .gh-region__price small { font-weight: 500; color: #64748b; font-size: 13px; }
        .gh-region__more { color: #1a9e87; font-weight: 700; font-size: 14px; white-space: nowrap; }

        /* Comparison table */
        .gh-cmp__wrap { position: relative; overflow-x: auto; -webkit-overflow-scrolling: touch; border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; }
        .gh-cmp { width: 100%; min-width: 920px; border-collapse: collapse; font-size: 15px; }
        .gh-cmp th { background: #f1f5f9; color: #475569; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; text-align: left; padding: 10px 12px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; }
        .gh-cmp td { padding: 12px; border-bottom: 1px solid #e2e8f0; vertical-align: middle; }
        .gh-cmp tbody tr:last-child td { border-bottom: 0; }
        .gh-cmp__name a { color: #0f172a; font-weight: 700; text-decoration: none; }
        .gh-cmp__name a:hover { color: #1a9e87; text-decoration: underline; }
        .gh-cmp__resort a { color: #334155; }
        .gh-cmp__profile { color: #475569; font-size: 14px; max-width: 240px; }
        .gh-cmp__price { white-space: nowrap; }
        .gh-cmp__price strong { color: #0f766e; }
        .gh-cmp__muted { color: #94a3b8; font-size: 13px; }
        .gh-cmp__sub { display: block; color: #64748b; font-size: 13px; }
        .gh-cmp__star { color: #f59e0b; }
        .gh-cmp__btn { display: inline-flex; align-items: center; height: 38px; padding: 0 16px; border-radius: 10px; background: #1a9e87; color: #fff; font-weight: 700; font-size: 14px; text-decoration: none; white-space: nowrap; }
        .gh-cmp__btn:hover { background: #158573; color: #fff; }
        .gh-sort { display: inline-flex; align-items: center; gap: 4px; border: 0; background: none; padding: 0; font: inherit; color: inherit; text-transform: inherit; letter-spacing: inherit; cursor: pointer; }
        .gh-sort::after { content: "↕"; opacity: .45; }
        .gh-segf { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 0 0 14px; }
        .gh-segf__label { font-size: 13px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .4px; margin-right: 4px; }
        .gh-segf__btn { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 14px; border-radius: 999px; border: 1px solid #cbd5e1; background: #fff; color: #0f172a; font-size: 14px; font-weight: 600; cursor: pointer; transition: background-color .15s ease, border-color .15s ease, color .15s ease; }
        .gh-segf__btn span { color: #94a3b8; font-weight: 500; }
        .gh-segf__btn:hover { border-color: #1a9e87; }
        .gh-segf__btn.is-on { background: #1a9e87; border-color: #1a9e87; color: #fff; }
        .gh-segf__btn.is-on span { color: rgba(255,255,255,.8); }
        @media (prefers-reduced-motion: reduce) { .gh-segf__btn { transition: none; } }
        .gh-sort[data-dir="asc"]::after { content: "↑"; opacity: 1; color: #1a9e87; }
        .gh-sort[data-dir="desc"]::after { content: "↓"; opacity: 1; color: #1a9e87; }
        .gh-cmp__hint { display: none; font-size: 13px; color: #64748b; margin: 8px 0 0; }
        .gh-note { font-size: 13px; line-height: 1.5; color: #64748b; margin: 10px 0 0; }

        /* FAQ */
        .gsd-faq details { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 10px; }
        .gsd-faq summary { cursor: pointer; list-style: none; padding: 16px 48px 16px 20px; font-weight: 700; font-size: 16px; color: #0f172a; position: relative; }
        .gsd-faq summary::-webkit-details-marker { display: none; }
        .gsd-faq summary::after { content: "+"; position: absolute; right: 20px; top: 50%; transform: translateY(-50%); font-size: 22px; color: #1a9e87; font-weight: 400; }
        .gsd-faq details[open] summary::after { content: "−"; }
        .gsd-faq .gsd-faq-a { padding: 0 20px 16px; color: #334155; line-height: 1.7; }

        /* Reviews */
        .gh-reviews { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
        .gh-review { display: flex; flex-direction: column; gap: 10px; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px; }
        .gh-review__head { display: flex; align-items: center; gap: 12px; }
        .gh-review__ava { flex: 0 0 42px; width: 42px; height: 42px; border-radius: 50%; background: linear-gradient(135deg, #1a9e87, #2ec4a9); color: #fff; font-weight: 700; display: flex; align-items: center; justify-content: center; overflow: hidden; }
        .gh-review__ava img { width: 42px; height: 42px; object-fit: cover; }
        .gh-review__name { font-weight: 700; color: #0f172a; line-height: 1.3; }
        .gh-review__place { font-size: 13px; color: #94a3b8; }
        .gh-review__stars { color: #f59e0b; letter-spacing: 1px; }
        .gh-review__stars .off { color: #e2e8f0; }
        .gh-review__text { color: #334155; font-size: 15px; line-height: 1.65; margin: 0; display: -webkit-box; -webkit-line-clamp: 6; -webkit-box-orient: vertical; overflow: hidden; }
        .gh-review__svc { margin-top: auto; font-size: 14px; }
        .gh-review__svc a { color: #1a9e87; font-weight: 600; }

        .gh-leadbox { margin-top: 40px; }
        .gh-leadbox .gs-lf { max-width: 760px; margin: 0 auto; }

        @media (max-width: 991px) {
            .gh-regions, .gh-reviews { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 767px) {
            .gsd-hero { padding: 130px 0 36px; }
            .gsd-hero h1 { font-size: 28px; }
            .gsd-hero-sub { font-size: 15px; }
            .gh-regions, .gh-reviews { grid-template-columns: 1fr; }
            .gsd-intro, .gsd-seo { padding: 18px; }
            .gsd-seo h2, .gsd-faq h2, .gh-h2 { font-size: 22px; }
            .gh-cmp__hint { display: block; }
        }
    </style>
@endpush

@section('front-content')
    <section class="gsd-hero" @if ($ghHero) style="background-image: linear-gradient(rgba(15,23,42,.6), rgba(15,23,42,.72)), url('{{ asset($ghHero) }}');" @endif>
        <div class="container">
            <ol class="gsd-crumbs">
                <li><a href="{{ localize_front_url('/') }}">Главная</a></li>
                <li><a href="{{ localize_front_url('/sanatoriyi') }}">Санатории</a></li>
                <li aria-current="page">Грузия</li>
            </ol>
            <h1>{{ $hub['h1'] }}</h1>
            <p class="gsd-hero-sub">{{ $hub['subtitle'] }}</p>
            @if ($ghCount)
                <ul class="gsd-hero-meta">
                    <li>{{ $ghCount }} {{ $ghPlural($ghCount) }}</li>
                    <li>{{ count($regions) }} {{ \Modules\TourBooking\App\Services\DestinationListing::plural(count($regions), 'курорт', 'курорта', 'курортов') }}</li>
                    <li>Без предоплаты</li>
                </ul>
            @endif
        </div>
    </section>

    <section class="gsd-section">
        <div class="container">
            @if ($hasHtml($hub['intro']))
                <div class="gsd-intro">{!! clean($hub['intro']) !!}</div>
            @endif

            {{-- 1. Resorts --}}
            @if (count($regions))
                <div class="gh-block" aria-labelledby="gh-regions-title">
                    <h2 class="gh-h2" id="gh-regions-title">Курорты Грузии</h2>
                    <div class="gh-regions">
                        @foreach ($regions as $r)
                            <a class="gh-region" href="{{ $r['url'] }}">
                                <span class="gh-region__img" role="img" aria-label="{{ $r['name'] }}" @if ($r['image']) style="background-image:url('{{ asset($r['image']) }}')" @endif></span>
                                <span class="gh-region__body">
                                    <span class="gh-region__name">{{ $r['name'] }}</span>
                                    @if ($r['profile'] !== '')
                                        <span class="gh-region__profile">{{ $r['profile'] }}</span>
                                    @endif
                                    <span class="gh-region__meta">@if ($r['count'] > 0){{ $r['count'] }} {{ $ghPlural($r['count']) }}@else подбор санатория по запросу @endif@if ($r['airport']) · аэропорт {{ $r['airport']['airport'] }} ~{{ $r['airport']['km'] }} км @endif</span>
                                    <span class="gh-region__foot">
                                        <span class="gh-region__price">@if ($r['price'])от {{ currency($r['price']) }} <small>{{ $r['basis'] }}</small>@else<small>цена по запросу</small>@endif</span>
                                        <span class="gh-region__more">Смотреть →</span>
                                    </span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- 2. Comparison of every Georgian sanatorium --}}
            @if ($ghRows->isNotEmpty())
                <div class="gh-block" aria-labelledby="gh-cmp-title">
                    <h2 class="gh-h2" id="gh-cmp-title">Сравнение санаториев Грузии</h2>
                    <p class="gh-lead">Все {{ $ghCount }} {{ $ghPlural($ghCount) }} в одной таблице. Нажмите «Цена», «Сегмент» или «Рейтинг», чтобы отсортировать.</p>
                    @php $ghSegs = $ghRows->pluck('segment')->filter()->countBy(); @endphp
                    @if ($ghSegs->count() > 1)
                        <div class="gh-segf" role="group" aria-label="Сегмент">
                            <span class="gh-segf__label">Сегмент:</span>
                            <button type="button" class="gh-segf__btn is-on" data-seg="" aria-pressed="true">Все <span>{{ $ghCount }}</span></button>
                            @foreach (\App\Support\PriceSegment::labels() as $segKey => $segLabel)
                                @if ($ghSegs->has($segKey))
                                    <button type="button" class="gh-segf__btn" data-seg="{{ $segKey }}" aria-pressed="false" title="{{ \App\Support\PriceSegment::rangeText($segKey) }} с человека за ночь">{{ $segLabel }} <span>{{ $ghSegs[$segKey] }}</span></button>
                                @endif
                            @endforeach
                        </div>
                    @endif
                    <div class="gh-cmp__wrap">
                        <table class="gh-cmp" data-gh-cmp>
                            <thead>
                                <tr>
                                    <th scope="col">Санаторий</th>
                                    <th scope="col">Курорт</th>
                                    <th scope="col">Профиль лечения</th>
                                    <th scope="col" aria-sort="none"><button type="button" class="gh-sort" data-key="price">Цена</button></th>
                                    <th scope="col" aria-sort="none"><button type="button" class="gh-sort" data-key="segment">Сегмент</button></th>
                                    <th scope="col">До аэропорта</th>
                                    <th scope="col" aria-sort="none"><button type="button" class="gh-sort" data-key="rating">Рейтинг</button></th>
                                    <th scope="col"><span class="visually-hidden">Ссылка</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($ghRows as $row)
                                    <tr data-price="{{ $row['price'] ?? '' }}" data-rating="{{ $row['reviews'] > 0 ? $row['rating'] : '' }}" data-segment="{{ $row['segment'] ? \App\Support\PriceSegment::rank($row['segment']) : '' }}" data-seg="{{ $row['segment'] ?? '' }}">
                                        <td class="gh-cmp__name"><a href="{{ $row['url'] }}">{{ $row['name'] }}</a></td>
                                        <td class="gh-cmp__resort"><a href="{{ $row['resort_url'] }}">{{ $row['resort'] }}</a></td>
                                        <td class="gh-cmp__profile">{{ $row['profile'] ?: '—' }}</td>
                                        <td class="gh-cmp__price">@if ($row['price'])<strong>от {{ currency($row['price']) }}</strong><span class="gh-cmp__sub">{{ $row['basis'] }}</span>@else<span class="gh-cmp__muted">по запросу</span>@endif</td>
                                        <td>@if ($row['segment'])<span class="gs-seg gs-seg--{{ $row['segment'] }}">{{ \App\Support\PriceSegment::label($row['segment']) }}</span>@else<span class="gh-cmp__muted">—</span>@endif</td>
                                        <td>@if ($row['airport']){{ $row['airport']['airport'] }}<span class="gh-cmp__sub">~{{ $row['airport']['km'] }} км, {{ $row['airport']['time'] }}</span>@else<span class="gh-cmp__muted">—</span>@endif</td>
                                        <td>@if ($row['reviews'] > 0)<span class="gh-cmp__star" aria-hidden="true">★</span> {{ number_format($row['rating'], 1, ',', '') }} <span class="gh-cmp__muted">({{ $row['reviews'] }})</span>@else<span class="gh-cmp__muted">нет отзывов</span>@endif</td>
                                        <td><a class="gh-cmp__btn" href="{{ $row['url'] }}">Подробнее</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="gh-cmp__hint">← Таблицу можно прокрутить вбок →</p>
                    <p class="gh-note">Цена «от» — минимальная цена в ближайшие месяцы, ориентировочно. Расстояние — по дороге до курорта. Точную стоимость на ваши даты покажет страница санатория.</p>
                </div>

                @include('partials.resort-map', ['rmServices' => $services, 'rmCity' => 'Грузии'])
            @endif

            {{-- 3. Georgian promotions --}}
            @if ($promos->isNotEmpty())
                <div class="gh-block" aria-labelledby="gh-promo-title">
                    <h2 class="gh-h2" id="gh-promo-title">Акции санаториев Грузии</h2>
                    <div class="gsp-track gsp-track--grid gsp-track--page">
                        @foreach ($promos as $item)
                            @include('partials.akcii-card', ['item' => $item])
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- 4. «Поездка в Грузию: важно знать» --}}
            @include('partials.georgia-info-block')

            {{-- 5. «Как добраться» + transfers --}}
            @if ($hasHtml($hub['travel']))
                <div class="gsd-seo"><h2>Как добраться</h2>{!! clean(\App\Support\GeorgiaTransfers::fixHtml($hub['travel'])) !!}</div>
            @endif
            @include('partials.georgia-transfers', [
                'gtResort' => null,
                'gtTitle' => $hasHtml($hub['travel']) ? 'Трансфер из аэропорта' : 'Как добраться: трансфер из аэропорта',
            ])

            {{-- 6. Text + FAQ (Admin → «🇬🇪 Страница Грузии») --}}
            @if ($hasHtml($hub['text']))
                <div class="gsd-seo"><h2>{{ $hub['text_title'] }}</h2>{!! clean($hub['text']) !!}</div>
            @endif
            @if (count($hub['faq']))
                <div class="gsd-faq gh-block">
                    <h2>Частые вопросы о санаториях Грузии</h2>
                    @foreach ($hub['faq'] as $i => $item)
                        <details @if ($i === 0) open @endif>
                            <summary>{{ $item['q'] }}</summary>
                            <div class="gsd-faq-a">{!! nl2br(e($item['a'])) !!}</div>
                        </details>
                    @endforeach
                </div>
            @endif

            {{-- 7. Lead form → Admin «Заявки» + Telegram --}}
            <div class="gh-leadbox" id="podbor">
                @include('components.front.lead-form', [
                    'lfType' => 'consult',
                    'lfId' => 'gh-lead',
                    'lfTitle' => $hub['lead_title'],
                    'lfSub' => $hub['lead_sub'],
                    'lfButton' => 'Подобрать санаторий',
                    'lfGeorgia' => true,
                ])
            </div>

            {{-- 8. Reviews of the Georgian sanatoriums --}}
            @if ($reviews->isNotEmpty())
                <div class="gh-block" aria-labelledby="gh-rv-title">
                    <h2 class="gh-h2" id="gh-rv-title">Отзывы гостей о санаториях Грузии</h2>
                    <div class="gh-reviews">
                        @foreach ($reviews as $rv)
                            @php
                                $rvAvatar = $rv->avatarUrl();
                                $rvPlace = $rv->displayPlace();
                                $rvSvc = $rv->service;
                            @endphp
                            <article class="gh-review">
                                <div class="gh-review__head">
                                    <span class="gh-review__ava">@if ($rvAvatar)<img src="{{ $rvAvatar }}" alt="" loading="lazy">@else{{ $rv->initials() }}@endif</span>
                                    <span>
                                        <span class="gh-review__name">{{ $rv->displayName() }}</span>
                                        @if ($rvPlace)<span class="gh-review__place d-block">{{ $rvPlace }}</span>@endif
                                    </span>
                                </div>
                                <div class="gh-review__stars" aria-label="Оценка {{ (float) $rv->rating }} из 5">
                                    @foreach (range(1, 5) as $star)<span class="{{ round((float) $rv->rating) >= $star ? '' : 'off' }}">★</span>@endforeach
                                </div>
                                <p class="gh-review__text">{{ $rv->hasTranslation() ? $rv->review_ru : $rv->review }}</p>
                                @if ($rvSvc)
                                    <div class="gh-review__svc"><a href="{{ route('front.tourbooking.services.show', ['slug' => $rvSvc->slug]) }}">{{ gs_display_title($rvSvc->translation?->title ?: $rvSvc->title) }}</a></div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    @if ($promos->isNotEmpty())
        @include('partials.akcii-script')
    @endif

    <script>
        (function () {
            var table = document.querySelector('[data-gh-cmp]');
            if (!table) return;
            var body = table.tBodies[0];
            table.querySelectorAll('.gh-sort').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var key = btn.dataset.key;
                    var dir = btn.dataset.dir === 'asc' ? 'desc' : (btn.dataset.dir === 'desc' ? 'asc' : (key === 'rating' ? 'desc' : 'asc'));
                    table.querySelectorAll('.gh-sort').forEach(function (b) { delete b.dataset.dir; b.closest('th').setAttribute('aria-sort', 'none'); });
                    btn.dataset.dir = dir;
                    btn.closest('th').setAttribute('aria-sort', dir === 'asc' ? 'ascending' : 'descending');
                    var rows = Array.prototype.slice.call(body.rows);
                    rows.sort(function (a, b) {
                        var x = a.dataset[key], y = b.dataset[key];
                        if (x === '' && y === '') return 0;
                        if (x === '') return 1;   // no price / no rating — always at the end
                        if (y === '') return -1;
                        return dir === 'asc' ? x - y : y - x;
                    });
                    rows.forEach(function (r) { body.appendChild(r); });
                });
            });
            document.querySelectorAll('.gh-segf__btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var seg = btn.dataset.seg;
                    document.querySelectorAll('.gh-segf__btn').forEach(function (b) { b.classList.toggle('is-on', b === btn); b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
                    Array.prototype.forEach.call(body.rows, function (r) { r.hidden = seg !== '' && r.dataset.seg !== seg; });
                });
            });
        })();
    </script>
@endsection
