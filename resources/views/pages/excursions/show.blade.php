@extends('layout_inner_page')
@include('pages.excursions._style')

@section('title')
<title>{{ $ex['title'] }} — экскурсия | GoSanatorium</title>
@endsection

@section('front-content')
@php
    $gxC = \App\Support\Excursions::COUNTRIES[$ex['country']];
    $gxWa = company_fact('whatsapp_url') . '?text=' . rawurlencode('Здравствуйте! Хочу заказать экскурсию «' . $ex['title'] . '».');
@endphp
<div class="gx">
    <section class="gx-hero">
        <img class="gx-hero__img" src="{{ \App\Support\Excursions::img($ex['image']) }}" alt="{{ $ex['title'] }}" fetchpriority="high">
        <div class="gx-wrap gx-hero__in">
            <ol class="gx-crumbs">
                <li><a href="{{ localize_front_url('/') }}">Главная</a></li>
                <li><a href="{{ localize_front_url('/ekskursii') }}">Экскурсии</a></li>
                <li aria-current="page">{{ $ex['city'] }}</li>
            </ol>
            <p class="gx-eyebrow">{{ $gxC['flag'] }} {{ $gxC['name'] }} · {{ $ex['city'] }}</p>
            <h1>{{ $ex['title'] }}</h1>
            <p class="gx-hero__sub">{{ $ex['tagline'] }}</p>
            <ul class="gx-chips">
                <li>⏱ {{ \App\Support\Excursions::hours($ex['hours']) }}</li>
                <li>📍 Выезд: {{ $ex['start'] }}</li>
                <li>🚐 Однодневная поездка</li>
            </ul>
            <div class="gx-btns">
                <a class="gx-btn gx-btn--main" href="#gx-form">Заказать экскурсию</a>
                <a class="gx-btn gx-btn--glass" href="{{ $gxWa }}" target="_blank" rel="noopener">Спросить в WhatsApp</a>
            </div>
        </div>
    </section>

    <section class="gx-sec">
        <div class="gx-wrap gx-detail">
            <div>
                <p class="gx-lead">{{ $ex['lead'] }}</p>

                <h2 class="gx-h2">Что вы увидите</h2>
                <ul class="gx-hl">
                    @foreach ($ex['highlights'] as $h)<li>{{ $h }}</li>@endforeach
                </ul>

                <h2 class="gx-h2">Программа</h2>
                <ol class="gx-tl">
                    @foreach ($ex['program'] as $step)
                        <li><h3>{{ $step['h'] }}</h3><p>{{ $step['t'] }}</p></li>
                    @endforeach
                </ol>

                @if (! empty($ex['gallery']))
                    <div class="gx-gal">
                        @foreach ($ex['gallery'] as $g)
                            <img src="{{ \App\Support\Excursions::img($g) }}" alt="{{ $ex['city'] }}" loading="lazy">
                        @endforeach
                    </div>
                    <p class="gx-credit">@foreach ($ex['credits'] as $cr){{ $cr }}@if (! $loop->last) · @endif @endforeach</p>
                @endif

                @if (! empty($ex['tips']))
                    <div class="gx-tips">
                        <h3>Полезно знать</h3>
                        <ul>@foreach ($ex['tips'] as $t)<li>{{ $t }}</li>@endforeach</ul>
                    </div>
                @endif
            </div>

            <aside class="gx-side">
                <p class="gx-side__price">{{ $ex['price'] ?? 'Цена по запросу' }}</p>
                <p class="gx-side__note">{{ $ex['price'] ? 'за экскурсию' : 'Рассчитаем под вашу дату и число гостей' }}</p>
                <ul class="gx-facts">
                    <li><span>Длительность</span><b>{{ \App\Support\Excursions::hours($ex['hours']) }}</b></li>
                    <li><span>Выезд</span><b>{{ $ex['start'] }}</b></li>
                    <li><span>Страна</span><b>{{ $gxC['flag'] }} {{ $gxC['name'] }}</b></li>
                    <li><span>Кому подойдёт</span><b>{{ $ex['for'] }}</b></li>
                </ul>
                <a class="gx-btn gx-btn--main" href="#gx-form">Заказать экскурсию</a>
                <a class="gx-btn gx-btn--wa" href="{{ $gxWa }}" target="_blank" rel="noopener">Написать в WhatsApp</a>
                <p class="gx-side__safe">Дату подберём под расписание процедур</p>
            </aside>
        </div>
    </section>

    <section class="gx-sec gx-sec--sand" id="gx-form">
        <div class="gx-wrap gx-form">
            <div class="gx-form__copy">
                <h2>Заказать экскурсию</h2>
                <p>Оставьте заявку — уточним дату, время выезда и стоимость.</p>
                <ul class="gx-ticks">
                    <li>{{ $ex['title'] }}</li>
                    <li>{{ \App\Support\Excursions::hours($ex['hours']) }}, выезд: {{ $ex['start'] }}</li>
                    <li>Стоимость подтвердим до поездки</li>
                </ul>
            </div>
            @include('components.front.lead-form', ['lfType' => 'excursion', 'lfId' => 'excursion-lead', 'lfExcursions' => \App\Support\Excursions::titles(), 'lfExcursion' => $slug, 'lfButton' => 'Отправить заявку'])
        </div>
    </section>

    <section class="gx-sec">
        <div class="gx-wrap">
            <div class="gx-sec__head">
                <div><h2>Другие экскурсии</h2></div>
                <a class="gx-card__more" href="{{ localize_front_url('/ekskursii') }}">Все экскурсии →</a>
            </div>
            <div class="gx-grid">
                @foreach ($others as $eSlug => $e)
                    @include('pages.excursions._card', ['e' => $e, 'eSlug' => $eSlug])
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection
