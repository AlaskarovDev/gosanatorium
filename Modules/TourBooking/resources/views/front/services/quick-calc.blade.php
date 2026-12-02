{{--
    Price calculator on the sanatorium page: check-in date, nights, adults, children → total of the stay
    for each room (JSON from front.tourbooking.services.quick-quote, same prices as the rooms page).
    Params: $service, $qcNights (default nights).
--}}
@php
    $qcMin = max(1, (int) ($service->min_stay_nights ?? 1));
    $qcDefault = max($qcMin, (int) ($qcNights ?? 7));
    $qcToday = \Carbon\Carbon::now('Asia/Baku')->startOfDay();
    $qcIn = $qcToday->copy()->addDays(14)->toDateString();
    $qcNightOptions = array_values(array_unique(array_filter(
        array_merge(range($qcMin, max($qcMin, 21)), [24, 28, 30]),
        fn ($n) => $n >= $qcMin && $n <= 90
    )));
    sort($qcNightOptions);
@endphp
<div class="gs-qc" id="section-calc" data-url="{{ route('front.tourbooking.services.quick-quote', $service->slug) }}">
    <h2 class="gs-qc__title">Рассчитать стоимость</h2>
    <p class="gs-qc__sub">Выберите даты и гостей — покажем итоговую цену проживания с лечением по каждому номеру.</p>
    <form class="gs-qc__form" onsubmit="return false" novalidate>
        <label class="gs-qc__field">
            <span>Дата заезда</span>
            <input type="date" name="checkin" value="{{ $qcIn }}" min="{{ $qcToday->toDateString() }}" required>
        </label>
        <label class="gs-qc__field">
            <span>Ночей</span>
            <select name="nights">
                @foreach ($qcNightOptions as $n)
                    <option value="{{ $n }}" @selected($n === $qcDefault)>{{ $n }}</option>
                @endforeach
            </select>
        </label>
        <label class="gs-qc__field">
            <span>Взрослых</span>
            <select name="adults">
                @foreach ([1, 2, 3, 4] as $n)
                    <option value="{{ $n }}" @selected($n === 2)>{{ $n }}</option>
                @endforeach
            </select>
        </label>
        <label class="gs-qc__field">
            <span>Детей</span>
            <select name="children">
                @foreach ([0, 1, 2, 3] as $n)
                    <option value="{{ $n }}">{{ $n }}</option>
                @endforeach
            </select>
        </label>
    </form>
    <div class="gs-qc__out" aria-live="polite">
        <p class="gs-qc__status">Считаем…</p>
    </div>
</div>
@once
@push('style_section')
<style>
    .gs-qc { background: #fff; border: 1px solid #e8eef4; border-radius: 16px; padding: 22px; margin: 0 0 24px; }
    .gs-qc__title { font-size: 22px; font-weight: 800; color: #1a2540; margin: 0 0 4px; }
    .gs-qc__sub { font-size: 14px; color: #64748b; margin: 0 0 16px; }
    .gs-qc__form { display: grid; grid-template-columns: minmax(0, 1.6fr) repeat(3, minmax(0, 1fr)); gap: 12px; margin: 0 0 16px; }
    .gs-qc__field { display: flex; flex-direction: column; gap: 4px; margin: 0; min-width: 0; }
    .gs-qc__field span { font-size: 13px; font-weight: 600; color: #475569; }
    .gs-qc__field input, .gs-qc__field select { width: 100%; min-width: 0; height: 46px; border: 1px solid #d5dee8; border-radius: 10px; padding: 0 12px; font-size: 16px; background: #fff; color: #1a2540; }
    .gs-qc__field input:focus, .gs-qc__field select:focus { outline: 2px solid #1a9e87; outline-offset: 1px; border-color: #1a9e87; }
    .gs-qc__out { min-height: 60px; transition: opacity .15s; }
    .gs-qc__out.is-loading { opacity: .55; }
    .gs-qc__status { font-size: 14px; color: #64748b; margin: 0; }
    .gs-qc__status.is-error { color: #b91c1c; }
    .gs-qc__head { font-size: 13px; color: #64748b; margin: 0 0 8px; }
    .gs-qc__list { list-style: none; margin: 0; padding: 0; border-top: 1px solid #f1f5f9; }
    .gs-qc__row { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
    .gs-qc__name { font-weight: 700; color: #1a2540; font-size: 15px; overflow-wrap: anywhere; min-width: 0; }
    .gs-qc__note { display: block; font-weight: 500; font-size: 12px; color: #64748b; margin-top: 2px; }
    .gs-qc__offer { display: inline-block; background: #dcfce7; color: #166534; font-size: 12px; font-weight: 700; border-radius: 8px; padding: 1px 8px; margin-top: 4px; }
    .gs-qc__price { text-align: right; white-space: nowrap; flex: 0 0 auto; }
    .gs-qc__total { font-size: 18px; font-weight: 800; color: #1a2540; }
    .gs-qc__row:first-child .gs-qc__total { color: #1a9e87; }
    .gs-qc__old { font-size: 13px; color: #94a3b8; text-decoration: line-through; margin-right: 6px; font-weight: 500; }
    .gs-qc__pn { display: block; font-size: 12px; color: #64748b; }
    .gs-qc__muted { font-size: 14px; color: #64748b; font-weight: 600; }
    .gs-qc__row.is-closed { opacity: .6; }
    .gs-qc__more { display: flex; align-items: center; justify-content: center; margin-top: 14px; height: 48px; border-radius: 10px; background: #1a9e87; color: #fff !important; font-weight: 700; font-size: 16px; text-decoration: none; }
    .gs-qc__more:hover { background: #158573; }
    .gs-qc__fine { font-size: 12px; color: #94a3b8; margin: 8px 0 0; }
    @media (max-width: 767px) {
        .gs-qc { padding: 18px 16px; }
        .gs-qc__title { font-size: 20px; }
        .gs-qc__form { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .gs-qc__form .gs-qc__field:first-child { grid-column: 1 / -1; }
    }
</style>
@endpush
@push('js_section')
<script>
(function () {
    var box = document.getElementById('section-calc');
    if (!box) { return; }
    var form = box.querySelector('form'), out = box.querySelector('.gs-qc__out');
    var seq = 0, timer = null;
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function status(text, isError) { out.classList.remove('is-loading'); out.innerHTML = '<p class="gs-qc__status' + (isError ? ' is-error' : '') + '">' + esc(text) + '</p>'; }
    function render(d) {
        out.classList.remove('is-loading');
        var rows = d.rooms || [];
        if (!rows.length) { status('Нет номеров для такого количества гостей. Напишите нам — подберём вариант.'); return; }
        var h = '<p class="gs-qc__head">' + esc(d.checkin) + ' — ' + esc(d.checkout) + ', ' + esc(d.nights) + ' ' + esc(nightsWord(d.nights)) + '</p><ul class="gs-qc__list">';
        rows.slice(0, 6).forEach(function (r) {
            var note = '';
            if (r.closed) { note = 'Нет мест на эти даты'; }
            else if (r.children_unpriced) { note = 'Цену за детей уточнит менеджер'; }
            h += '<li class="gs-qc__row' + (r.closed ? ' is-closed' : '') + '"><div class="gs-qc__name">' + esc(r.name)
                + (note ? '<span class="gs-qc__note">' + esc(note) + '</span>' : '')
                + (r.offer && !r.closed ? '<span class="gs-qc__offer">' + esc(r.offer) + '</span>' : '')
                + '</div><div class="gs-qc__price">';
            if (r.total_text && !r.closed) {
                h += '<div class="gs-qc__total">' + (r.list_text ? '<span class="gs-qc__old">' + esc(r.list_text) + '</span>' : '') + esc(r.total_text) + '</div>'
                    + '<span class="gs-qc__pn">' + esc(r.per_night_text) + ' за ночь' + (r.discount ? ' · −' + esc(r.discount) + '%' : '') + '</span>';
            } else if (!r.closed) {
                h += '<span class="gs-qc__muted">Цена по запросу</span>';
            }
            h += '</div></li>';
        });
        h += '</ul><a class="gs-qc__more" href="' + esc(d.more_url) + '" rel="nofollow">Выбрать номер и забронировать</a>'
            + '<p class="gs-qc__fine">Итог за весь период для всех гостей, по ценам санатория. Без предоплаты.</p>';
        out.innerHTML = h;
    }
    function nightsWord(n) { n = Math.abs(n); var a = n % 10, b = n % 100; return (a === 1 && b !== 11) ? 'ночь' : (a >= 2 && a <= 4 && (b < 12 || b > 14)) ? 'ночи' : 'ночей'; }
    function calc() {
        var fd = new FormData(form), qs = [];
        fd.forEach(function (v, k) { qs.push(encodeURIComponent(k) + '=' + encodeURIComponent(v)); });
        if (!fd.get('checkin')) { status('Укажите дату заезда.', true); return; }
        var my = ++seq;
        out.classList.add('is-loading');
        fetch(box.getAttribute('data-url') + '?' + qs.join('&'), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
            .then(function (d) {
                if (my !== seq) { return; } // an older answer must not overwrite the current one
                if (d && d.ok) { render(d); } else { status((d && d.error) || 'Не удалось рассчитать. Попробуйте ещё раз.', true); }
            })
            .catch(function () { if (my === seq) { status('Нет связи. Попробуйте ещё раз.', true); } });
    }
    form.addEventListener('change', function () { clearTimeout(timer); timer = setTimeout(calc, 150); });
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (e) { if (e[0].isIntersecting) { io.disconnect(); calc(); } }, { rootMargin: '300px' });
        io.observe(box);
    } else { calc(); }
})();
</script>
@endpush
@endonce
