@extends('layout_inner_page')
@include('pages.excursions._style')

@section('title')
<title>Экскурсии в Азербайджане и Грузии | GoSanatorium</title>
@endsection

@section('front-content')
@php
    $gxWa = company_fact('whatsapp_url') . '?text=' . rawurlencode('Здравствуйте! Хочу заказать экскурсию.');
    $gxCount = array_count_values(array_column($excursions, 'country'));
@endphp
<div class="gx">
    <section class="gx-hero">
        <img class="gx-hero__img" src="{{ \App\Support\Excursions::img('baku-4') }}" alt="Вечерний Баку и Приморский бульвар" fetchpriority="high">
        <div class="gx-wrap gx-hero__in">
            <ol class="gx-crumbs">
                <li><a href="{{ localize_front_url('/') }}">Главная</a></li>
                <li aria-current="page">Экскурсии</li>
            </ol>
            <p class="gx-eyebrow">Новое · для гостей санаториев</p>
            <h1>Экскурсии в Азербайджане и Грузии</h1>
            <p class="gx-hero__sub">Лечение — утром, открытия — днём. Баку, Гянджа, Шеки, Тбилиси, Кутаиси, Боржоми и Батуми в однодневных поездках на 4, 6 или 8 часов.</p>
            <ul class="gx-chips">
                <li>⏱ 4, 6 и 8 часов</li>
                <li>🇦🇿 {{ \App\Support\Excursions::plural($gxCount['az'] ?? 0, 'маршрут', 'маршрута', 'маршрутов') }} по Азербайджану</li>
                <li>🇬🇪 {{ \App\Support\Excursions::plural($gxCount['ge'] ?? 0, 'маршрут', 'маршрута', 'маршрутов') }} по Грузии</li>
            </ul>
            <div class="gx-btns">
                <a class="gx-btn gx-btn--main" href="#gx-list">Выбрать экскурсию</a>
                <a class="gx-btn gx-btn--glass" href="{{ $gxWa }}" target="_blank" rel="noopener">Спросить в WhatsApp</a>
            </div>
        </div>
    </section>

    <section class="gx-sec" id="gx-list">
        <div class="gx-wrap">
            <div class="gx-sec__head">
                <div>
                    <h2>Куда поехать</h2>
                    <p>Маршруты рассчитаны так, чтобы поездка не мешала лечению: выезд из санатория и возвращение в тот же день.</p>
                </div>
                <div class="gx-tabs" role="group" aria-label="Страна">
                    <button type="button" class="gx-tab" data-gx-filter="all" aria-pressed="true">Все</button>
                    @foreach (\App\Support\Excursions::COUNTRIES as $cKey => $c)
                        <button type="button" class="gx-tab" data-gx-filter="{{ $cKey }}" aria-pressed="false">{{ $c['flag'] }} {{ $c['name'] }}</button>
                    @endforeach
                </div>
            </div>
            <div class="gx-grid">
                @foreach ($excursions as $eSlug => $e)
                    @include('pages.excursions._card', ['e' => $e, 'eSlug' => $eSlug])
                @endforeach
            </div>
        </div>
    </section>

    <section class="gx-sec gx-sec--sand">
        <div class="gx-wrap">
            <div class="gx-sec__head">
                <div>
                    <h2>Санаторий + экскурсия</h2>
                    <p>Подскажем, что посмотреть рядом с вашим санаторием.</p>
                </div>
            </div>
            <div class="gx-combo">
                <div class="gx-combo__item">
                    <img src="{{ \App\Support\Excursions::img('sheki-1', true) }}" alt="Дворец шекинских ханов" loading="lazy">
                    <div class="gx-combo__in">
                        <h3>Лечитесь в Нафталане?</h3>
                        <p>Гянджа рядом, а за день можно доехать до Гёйгёля или Шеки.</p>
                        <ul class="gx-combo__links">
                            @foreach (['gyandzha', 'gyandzha-geygel', 'sheki'] as $k)
                                <li><a href="{{ localize_front_url('/ekskursii/' . $k) }}">{{ $excursions[$k]['city'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <div class="gx-combo__item">
                    <img src="{{ \App\Support\Excursions::img('kutaisi-1', true) }}" alt="Монастырь Гелати" loading="lazy">
                    <div class="gx-combo__in">
                        <h3>Отдыхаете в Грузии?</h3>
                        <p>Из Боржоми, Саирме и Цхалтубо — в Тбилиси, Кутаиси или к морю в Батуми.</p>
                        <ul class="gx-combo__links">
                            @foreach (['tbilisi', 'kutaisi', 'borjomi', 'batumi'] as $k)
                                <li><a href="{{ localize_front_url('/ekskursii/' . $k) }}">{{ $excursions[$k]['city'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="gx-sec">
        <div class="gx-wrap">
            <div class="gx-sec__head"><div><h2>Как заказать</h2></div></div>
            <div class="gx-steps">
                <div class="gx-step"><h3>Выберите маршрут</h3><p>Или напишите, где вы отдыхаете, — предложим подходящий.</p></div>
                <div class="gx-step"><h3>Оставьте заявку</h3><p>Укажите дату и сколько вас человек.</p></div>
                <div class="gx-step"><h3>Согласуем детали</h3><p>Время выезда, место встречи и стоимость подтвердим в мессенджере.</p></div>
                <div class="gx-step"><h3>Отправляйтесь</h3><p>Выезд утром, возвращение в санаторий в тот же день.</p></div>
            </div>
        </div>
    </section>

    <section class="gx-sec gx-sec--sand" id="gx-form">
        <div class="gx-wrap gx-form">
            <div class="gx-form__copy">
                <h2>Заявка на экскурсию</h2>
                <p>Ответим в рабочее время, подберём дату под ваше расписание процедур.</p>
                <ul class="gx-ticks">
                    <li>Стоимость подтвердим до поездки</li>
                    <li>Дату подстроим под расписание лечения</li>
                    <li>Можно заказать для всей семьи или группы</li>
                </ul>
            </div>
            @include('components.front.lead-form', ['lfType' => 'excursion', 'lfId' => 'excursion-lead', 'lfExcursions' => \App\Support\Excursions::titles(), 'lfButton' => 'Отправить заявку'])
        </div>
    </section>
</div>
@endsection

@push('js_section')
<script>
(function () {
    var tabs = document.querySelectorAll('[data-gx-filter]');
    tabs.forEach(function (t) {
        t.addEventListener('click', function () {
            var f = t.getAttribute('data-gx-filter');
            tabs.forEach(function (x) { x.setAttribute('aria-pressed', x === t ? 'true' : 'false'); });
            document.querySelectorAll('.gx-card[data-country]').forEach(function (c) { c.hidden = f !== 'all' && c.getAttribute('data-country') !== f; });
        });
    });
})();
</script>
@endpush
