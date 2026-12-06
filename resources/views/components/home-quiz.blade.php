{{--
    Home: 5-step "pick a sanatorium" questionnaire (idea from sanatoriy.com).
    Sends one lead (type=quiz) to lead.store; answers go into payload, so they show up in the admin and in the Telegram notice.
--}}
@php
    $qRu = app()->getLocale() !== 'en';
    $qT = fn ($ru, $en) => $qRu ? $ru : $en;
    $qComplaints = [
        $qT('Суставы и позвоночник', 'Joints and spine'),
        $qT('Кожа: псориаз, экзема', 'Skin: psoriasis, eczema'),
        $qT('Неврология', 'Neurology'),
        $qT('Гинекология', 'Gynecology'),
        $qT('Урология, мужское здоровье', 'Urology, men\'s health'),
        $qT('Желудок и кишечник', 'Stomach and digestion'),
        $qT('Сердце и сосуды', 'Heart and vessels'),
        $qT('Дыхание и ЛОР', 'Breathing and ENT'),
        $qT('Диабет, обмен веществ', 'Diabetes, metabolism'),
        $qT('Отдых и профилактика', 'Rest and prevention'),
    ];
    $qKinds = [
        [$qT('Лечебный курс', 'Treatment course'), $qT('Процедуры под наблюдением врача', 'Procedures supervised by a doctor')],
        [$qT('Реабилитация', 'Rehabilitation'), $qT('После операции, травмы или болезни', 'After surgery, injury or illness')],
        [$qT('Профилактика', 'Prevention'), $qT('Обследование и поддержка здоровья', 'Check-up and health support')],
        [$qT('СПА и отдых', 'Spa and rest'), $qT('Восстановиться без лечебной программы', 'Recover without a treatment programme')],
    ];
    $qPlaces = [
        [$qT('Нафталан', 'Naftalan'), $qT('Азербайджан', 'Azerbaijan')],
        [$qT('Баку', 'Baku'), $qT('Азербайджан', 'Azerbaijan')],
        [$qT('Боржоми', 'Borjomi'), $qT('Грузия', 'Georgia')],
        [$qT('Саирме', 'Sairme'), $qT('Грузия', 'Georgia')],
        [$qT('Цхалтубо', 'Tskaltubo'), $qT('Грузия', 'Georgia')],
        [$qT('Без предпочтений', 'No preference'), $qT('Подберите лучший вариант', 'Pick the best option')],
    ];
    $qDays = [
        [$qT('7–9 дней', '7–9 days'), $qT('Короткий курс', 'Short course')],
        [$qT('10–14 дней', '10–14 days'), $qT('Стандартный курс', 'Standard course')],
        [$qT('15–21 день', '15–21 days'), $qT('Полный курс', 'Full course')],
    ];
    $qBudgets = [$qT('до 80 $', 'up to $80'), '80–120 $', '120–180 $', $qT('от 180 $', '$180+'), $qT('Пока не знаю', 'Not sure yet')];
    $qCodes = ['+7' => '🇰🇿🇷🇺 +7', '+998' => '🇺🇿 +998', '+994' => '🇦🇿 +994', '+995' => '🇬🇪 +995', '+375' => '🇧🇾 +375', '+996' => '🇰🇬 +996', '+992' => '🇹🇯 +992', '+380' => '🇺🇦 +380', '+972' => '🇮🇱 +972', '+49' => '🇩🇪 +49', '+90' => '🇹🇷 +90', '+1' => '🇺🇸 +1', '+44' => '🇬🇧 +44'];
    $qSteps = [$qT('Жалоба', 'Complaint'), $qT('Вид лечения', 'Treatment'), $qT('Куда', 'Where'), $qT('Сроки и бюджет', 'Dates and budget'), $qT('Контакты', 'Contacts')];
@endphp
<div class="gsq" id="gs-quiz">
    <form class="gsq__form" method="POST" action="{{ route('lead.store') }}" novalidate data-gsq>
        @csrf
        <input type="hidden" name="type" value="quiz">
        <input type="hidden" name="_ts" value="">
        <input type="hidden" name="source_url" value="">

        <ol class="gsq__steps" aria-label="{{ $qT('Шаги анкеты', 'Questionnaire steps') }}">
            @foreach ($qSteps as $i => $st)
                <li class="gsq__dot {{ $i === 0 ? 'is-on' : '' }}" data-dot="{{ $i }}"><span>{{ $i + 1 }}</span><em>{{ $st }}</em></li>
            @endforeach
        </ol>

        <fieldset class="gsq__step" data-step="0" data-min="1">
            <legend class="gsq__q">{{ $qT('Что вас беспокоит?', 'What bothers you?') }} <small>{{ $qT('Можно выбрать несколько', 'You can pick several') }}</small></legend>
            <div class="gsq__grid">
                @foreach ($qComplaints as $c)
                    <label class="gsq__opt"><input type="checkbox" data-q="{{ $qT('Жалоба', 'Complaint') }}" value="{{ $c }}"><span>{{ $c }}</span></label>
                @endforeach
            </div>
        </fieldset>

        <fieldset class="gsq__step" data-step="1" data-min="1" hidden>
            <legend class="gsq__q">{{ $qT('Какое лечение вам нужно?', 'What kind of treatment do you need?') }}</legend>
            <div class="gsq__grid gsq__grid--2">
                @foreach ($qKinds as [$k, $sub])
                    <label class="gsq__opt gsq__opt--big"><input type="radio" name="gsq_kind" data-q="{{ $qT('Вид лечения', 'Treatment') }}" value="{{ $k }}"><span><b>{{ $k }}</b><small>{{ $sub }}</small></span></label>
                @endforeach
            </div>
        </fieldset>

        <fieldset class="gsq__step" data-step="2" data-min="1" hidden>
            <legend class="gsq__q">{{ $qT('Где хотите лечиться?', 'Where would you like to go?') }} <small>{{ $qT('Можно выбрать несколько', 'You can pick several') }}</small></legend>
            <div class="gsq__grid gsq__grid--3">
                @foreach ($qPlaces as [$pl, $sub])
                    <label class="gsq__opt gsq__opt--big"><input type="checkbox" data-q="{{ $qT('Куда', 'Where') }}" value="{{ $pl }}"><span><b>{{ $pl }}</b><small>{{ $sub }}</small></span></label>
                @endforeach
            </div>
        </fieldset>

        <fieldset class="gsq__step" data-step="3" data-min="1" hidden>
            <legend class="gsq__q">{{ $qT('Длительность курса', 'Length of stay') }}</legend>
            <div class="gsq__grid gsq__grid--3">
                @foreach ($qDays as [$d, $sub])
                    <label class="gsq__opt gsq__opt--big"><input type="radio" name="gsq_days" data-q="{{ $qT('Длительность', 'Length') }}" value="{{ $d }}"><span><b>{{ $d }}</b><small>{{ $sub }}</small></span></label>
                @endforeach
            </div>
            <p class="gsq__sub">{{ $qT('Бюджет в сутки на человека', 'Budget per person per day') }}</p>
            <div class="gsq__pills">
                @foreach ($qBudgets as $b)
                    <label class="gsq__pill"><input type="radio" name="gsq_budget" data-q="{{ $qT('Бюджет в сутки', 'Budget per day') }}" value="{{ $b }}"><span>{{ $b }}</span></label>
                @endforeach
            </div>
            <label class="gsq__label" for="gsq-dates">{{ $qT('Желаемые даты', 'Preferred dates') }} <small>{{ $qT('(необязательно)', '(optional)') }}</small></label>
            <input class="gsq__input" id="gsq-dates" type="text" name="dates" maxlength="120" placeholder="{{ $qT('напр. 10–24 марта', 'e.g. 10–24 March') }}">
        </fieldset>

        <fieldset class="gsq__step" data-step="4" hidden>
            <legend class="gsq__q">{{ $qT('Куда прислать подборку?', 'Where should we send the options?') }}</legend>
            <div class="gsq__row">
                <div>
                    <label class="gsq__label" for="gsq-name">{{ $qT('Имя', 'Name') }} *</label>
                    <input class="gsq__input" id="gsq-name" type="text" name="name" maxlength="120" autocomplete="name">
                    <span class="gsq__err" data-err="name"></span>
                </div>
                <div>
                    <label class="gsq__label" for="gsq-phone">{{ $qT('Телефон', 'Phone') }} *</label>
                    <div class="gsq__phone">
                        <select name="phone_code" aria-label="{{ $qT('Код страны', 'Country code') }}" data-gsq-code>
                            @foreach ($qCodes as $c => $l)<option value="{{ $c }}">{{ $l }}</option>@endforeach
                        </select>
                        <input class="gsq__input" id="gsq-phone" type="tel" name="phone" maxlength="30" autocomplete="tel-national" inputmode="tel" placeholder="700 123 45 67">
                    </div>
                    <span class="gsq__err" data-err="phone"></span>
                </div>
            </div>
            <div class="gsq__pills" role="radiogroup" aria-label="{{ $qT('Удобный способ связи', 'Preferred contact') }}">
                @foreach (\App\Models\Lead::METHODS as $mk => $ml)
                    <label class="gsq__pill"><input type="radio" name="contact_method" value="{{ $mk }}" @checked($mk === 'whatsapp')><span>{{ $ml }}</span></label>
                @endforeach
            </div>
            <div class="gsq__hp" aria-hidden="true"><label>Сайт<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <label class="gsq__consent">
                <input type="checkbox" name="consent" value="1" checked>
                <span>{{ $qT('Согласен(на) на обработку персональных данных согласно', 'I agree to the processing of personal data under the') }} <a href="{{ route('privacy-policy') }}" target="_blank">{{ $qT('политике конфиденциальности', 'privacy policy') }}</a></span>
            </label>
            <span class="gsq__err" data-err="consent"></span>
        </fieldset>

        <span class="gsq__err gsq__err--step" data-err="step" role="alert"></span>
        <div class="gsq__nav">
            <button type="button" class="gsq__back" data-gsq-back hidden>← {{ $qT('Назад', 'Back') }}</button>
            <span class="gsq__count"><span data-gsq-n>1</span> / 5</span>
            <button type="button" class="gsq__next" data-gsq-next>{{ $qT('Продолжить', 'Continue') }}</button>
            <button type="submit" class="gsq__next" data-gsq-send hidden>{{ $qT('Получить подборку', 'Get my options') }}</button>
        </div>
        <p class="gsq__note">{{ $qT('Около 1 минуты · Бесплатно · Ничего не бронируется без вашего согласия', 'About 1 minute · Free · Nothing is booked without your consent') }}</p>
    </form>
    <div class="gsq__done" hidden role="status" tabindex="-1">
        <div class="gsq__done-icon" aria-hidden="true">✓</div>
        <p class="gsq__done-text"></p>
        <a class="gsq__done-wa" href="{{ company_fact('whatsapp_url') }}" target="_blank" rel="noopener">{{ $qT('Написать в WhatsApp сейчас', 'Message us on WhatsApp now') }}</a>
    </div>
</div>

<style>
.gsq{background:#fff;border-radius:20px;padding:26px;box-shadow:0 12px 40px rgba(0,0,0,.16);text-align:left;color:#1a2540;max-width:820px;margin:0 auto 32px}
.gsq fieldset{border:0;margin:0;padding:0;min-width:0}
.gsq__steps{display:flex;gap:6px;list-style:none;margin:0 0 20px;padding:0}
.gsq__dot{flex:1;display:flex;flex-direction:column;gap:6px;font-size:12px;color:#94a3b8}
.gsq__dot span{display:block;height:4px;border-radius:4px;background:#e2e8f0;font-size:0}
.gsq__dot em{font-style:normal;font-weight:600}
.gsq__dot.is-on span{background:#1a9e87}.gsq__dot.is-on em{color:#1a9e87}
.gsq__q{display:block;float:none;width:100%;font-size:21px;font-weight:800;margin:0 0 14px;color:#1a2540;line-height:1.3}
.gsq__q small{display:block;font-size:14px;font-weight:400;color:#64748b;margin-top:2px}
.gsq__grid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
.gsq__grid--3{grid-template-columns:repeat(3,1fr)}
.gsq__opt,.gsq__pill{margin:0;cursor:pointer;position:relative}
.gsq__opt input,.gsq__pill input{position:absolute;opacity:0;pointer-events:none}
.gsq__opt span{display:flex;align-items:center;min-height:48px;height:100%;padding:10px 14px;border:1.5px solid #d5dee8;border-radius:12px;font-size:15px;font-weight:600;color:#334155;transition:border-color .15s,background-color .15s}
.gsq__opt--big span{flex-direction:column;align-items:flex-start;justify-content:center;gap:2px}
.gsq__opt--big b{font-size:16px;color:#1a2540}
.gsq__opt--big small{font-size:13px;font-weight:400;color:#64748b}
.gsq__opt:hover span{border-color:#1a9e87}
.gsq__opt input:checked+span{border-color:#1a9e87;background:#e8f7f4;color:#0f6e5e}
.gsq__opt input:focus-visible+span,.gsq__pill input:focus-visible+span{outline:2px solid #1a9e87;outline-offset:2px}
.gsq__sub{font-size:15px;font-weight:700;margin:18px 0 8px;color:#1a2540}
.gsq__pills{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px}
.gsq__pill span{display:inline-block;padding:8px 14px;border:1.5px solid #d5dee8;border-radius:20px;font-size:14px;font-weight:600;color:#334155}
.gsq__pill input:checked+span{background:#1a9e87;border-color:#1a9e87;color:#fff}
.gsq__label{display:block;font-size:14px;font-weight:600;margin:0 0 4px;color:#1a2540}
.gsq__label small{color:#94a3b8;font-weight:400}
.gsq__input,.gsq__phone select{width:100%;height:46px;border:1px solid #d5dee8;border-radius:10px;padding:0 12px;font-size:16px;background:#fff;color:#1a2540}
.gsq input.gsq__input,.gsq .gsq__phone select{height:48px!important;min-height:48px;padding:0 12px!important;line-height:46px;border-radius:10px!important;margin:0!important}
.gsq__input:focus,.gsq__phone select:focus{outline:none;border-color:#1a9e87;box-shadow:0 0 0 3px rgba(26,158,135,.15)}
.gsq__row{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px}
.gsq__phone{display:flex;gap:6px}.gsq__phone select{flex:0 0 112px;width:112px;padding:0 6px}
.gsq__hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
.gsq__consent{display:flex;gap:8px;align-items:flex-start;font-size:13px;color:#64748b;margin:4px 0;cursor:pointer}
.gsq__consent input{margin-top:3px;width:16px;height:16px;accent-color:#1a9e87;flex-shrink:0}
.gsq__consent a{color:#1a9e87;text-decoration:underline}
.gsq__err{display:block;color:#b91c1c;font-size:13px}
.gsq__err--step{margin-top:10px}
.gsq__nav{display:flex;align-items:center;gap:12px;margin-top:18px}
.gsq__count{margin-right:auto;font-size:14px;color:#94a3b8;font-weight:600}
.gsq__back{order:-1;background:none;border:0;color:#64748b;font-weight:600;font-size:15px;padding:12px 4px;cursor:pointer}
.gsq__back:hover{color:#1a2540}
.gsq__next{height:50px;padding:0 30px;border:0;border-radius:12px;background:#1a9e87;color:#fff;font-weight:700;font-size:16px;cursor:pointer}
.gsq__next:hover{background:#158573}.gsq__next[disabled]{opacity:.7;cursor:wait}
.gsq__note{font-size:12px;color:#94a3b8;margin:10px 0 0;text-align:right}
.gsq__done{text-align:center;padding:30px 10px}
.gsq__done-icon{width:64px;height:64px;border-radius:50%;background:#dcfce7;color:#16a34a;font-size:34px;font-weight:800;line-height:64px;margin:0 auto 14px}
.gsq__done-text{font-size:18px;font-weight:600;color:#1a2540;margin:0 0 16px}
.gsq__done-wa{display:inline-block;background:#25d366;color:#fff;border-radius:10px;padding:10px 18px;font-weight:700}
.gsq__done-wa:hover{color:#fff;opacity:.9}
@media (max-width:767px){
  .gsq{padding:18px;border-radius:16px}
  .gsq__dot em{display:none}
  .gsq__grid,.gsq__grid--3{grid-template-columns:1fr}
  .gsq__grid:not(.gsq__grid--2):not(.gsq__grid--3){grid-template-columns:1fr 1fr}
  .gsq__opt span{font-size:14px}
  .gsq__row{grid-template-columns:1fr}
  .gsq__q{font-size:18px}
  .gsq__next{padding:0 20px}
  .gsq__note{text-align:center}
}
@media (prefers-reduced-motion:reduce){.gsq__opt span{transition:none}}
</style>
<script>
(function () {
    var form = document.querySelector('form[data-gsq]'); if (!form) return;
    var steps = form.querySelectorAll('.gsq__step'), dots = form.querySelectorAll('.gsq__dot');
    var back = form.querySelector('[data-gsq-back]'), next = form.querySelector('[data-gsq-next]'), send = form.querySelector('[data-gsq-send]');
    var errStep = form.querySelector('[data-err=step]'), cur = 0, ru = {{ $qRu ? 'true' : 'false' }};
    var started = false;
    form.elements['source_url'].value = location.href.split('#')[0];
    (function () {
        var tz = ''; try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}
        var c = /^Asia\/(Tashkent|Samarkand)$/.test(tz) ? '+998' : /^Asia\/Baku$/.test(tz) ? '+994' : /^Asia\/Tbilisi$/.test(tz) ? '+995' : /^Europe\/Minsk$/.test(tz) ? '+375' : /^Asia\/Bishkek$/.test(tz) ? '+996' : '+7';
        form.querySelector('[data-gsq-code]').value = c;
    })();
    form.addEventListener('change', function () {
        errStep.textContent = '';
        if (!started) { started = true; form.elements['_ts'].value = Math.floor(Date.now() / 1000); if (window.gsGoal) window.gsGoal('quiz_start'); }
    });
    function show(i) {
        cur = i;
        steps.forEach(function (s, k) { s.hidden = k !== i; });
        dots.forEach(function (d, k) { d.classList.toggle('is-on', k <= i); });
        form.querySelector('[data-gsq-n]').textContent = i + 1;
        back.hidden = i === 0; next.hidden = i === steps.length - 1; send.hidden = i !== steps.length - 1;
        errStep.textContent = '';
    }
    function checked(step) { return step.querySelectorAll('input[data-q]:checked'); }
    next.addEventListener('click', function () {
        var step = steps[cur], need = +step.dataset.min || 0;
        var days = step.querySelector('input[name=gsq_days]');
        if (need && (days ? !step.querySelector('input[name=gsq_days]:checked') : checked(step).length < need)) {
            errStep.textContent = days ? (ru ? 'Выберите длительность курса.' : 'Choose the length of stay.') : (ru ? 'Выберите хотя бы один вариант.' : 'Pick at least one option.');
            return;
        }
        show(cur + 1);
        form.closest('.gsq').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    });
    back.addEventListener('click', function () { show(cur - 1); });
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (cur !== steps.length - 1) { next.click(); return; }
        form.querySelectorAll('[data-err]').forEach(function (s) { s.textContent = ''; });
        var bad = false;
        if (!form.elements['name'].value.trim()) { form.querySelector('[data-err=name]').textContent = ru ? 'Укажите имя.' : 'Enter your name.'; bad = true; }
        if (form.elements['phone'].value.replace(/\D/g, '').length < 5) { form.querySelector('[data-err=phone]').textContent = ru ? 'Укажите телефон.' : 'Enter your phone.'; bad = true; }
        if (!form.elements['consent'].checked) { form.querySelector('[data-err=consent]').textContent = ru ? 'Нужно согласие на обработку данных.' : 'Consent is required.'; bad = true; }
        if (bad) return;
        if (!form.elements['_ts'].value) form.elements['_ts'].value = Math.floor(Date.now() / 1000) - 60;
        var fd = new FormData(), answers = {};
        ['_token', 'type', '_ts', 'source_url', 'name', 'phone_code', 'phone', 'contact_method', 'dates', 'website'].forEach(function (k) {
            var el = form.elements[k]; if (!el) return;
            var v = el.value !== undefined ? el.value : ''; if (k === 'contact_method') { var c = form.querySelector('input[name=contact_method]:checked'); v = c ? c.value : ''; }
            fd.append(k, v);
        });
        if (form.elements['consent'].checked) fd.append('consent', '1');
        form.querySelectorAll('input[data-q]:checked').forEach(function (i) { (answers[i.dataset.q] = answers[i.dataset.q] || []).push(i.value); });
        Object.keys(answers).forEach(function (k) { fd.append('payload[' + k + ']', answers[k].join(', ').slice(0, 300)); });
        send.disabled = true; var txt = send.textContent; send.textContent = ru ? 'Отправляем…' : 'Sending…';
        fetch(form.action, { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
            .then(function (res) {
                if (res.ok && res.d.ok) {
                    var box = form.parentNode.querySelector('.gsq__done');
                    box.querySelector('.gsq__done-text').textContent = res.d.message;
                    form.hidden = true; box.hidden = false; box.focus();
                    if (window.gsGoal) window.gsGoal('lead_sent', { form: 'quiz' });
                } else {
                    var errs = (res.d && res.d.errors) || { phone: [ru ? 'Не удалось отправить. Напишите нам в WhatsApp.' : 'Could not send. Message us on WhatsApp.'] };
                    Object.keys(errs).forEach(function (k) { var s = form.querySelector('[data-err="' + k + '"]') || errStep; s.textContent = errs[k][0]; });
                }
            })
            .catch(function () { errStep.textContent = ru ? 'Нет связи. Попробуйте ещё раз или напишите в WhatsApp.' : 'No connection. Try again or message us on WhatsApp.'; })
            .finally(function () { send.disabled = false; send.textContent = txt; });
    });
})();
</script>
