{{--
    «Заказать звонок»: short callback form (name + phone) in a modal.
    Opened by any element with [data-gs-callback]. Sends to the same /lead endpoint (type=contact, contact_method=call).
--}}
@once
<div class="gs-cb" id="gs-callback" hidden>
    <div class="gs-cb__overlay" data-gs-cb-close></div>
    <div class="gs-cb__box" role="dialog" aria-modal="true" aria-labelledby="gs-cb-title">
        <button type="button" class="gs-cb__close" data-gs-cb-close aria-label="Закрыть">✕</button>
        <form class="gs-lf__form gs-cb__form" method="POST" action="{{ route('lead.store') }}" novalidate data-gs-cb-form>
            @csrf
            <input type="hidden" name="type" value="contact">
            <input type="hidden" name="contact_method" value="call">
            <input type="hidden" name="message" value="Заказ обратного звонка">
            <input type="hidden" name="_ts" value="">
            <input type="hidden" name="source_url" value="">
            <h3 class="gs-cb__title" id="gs-cb-title">Заказать звонок</h3>
            <p class="gs-cb__sub">Оставьте номер, менеджер перезвонит, ответит на вопросы и поможет подобрать санаторий. Это бесплатно.</p>
            <label class="gs-cb__label" for="gs-cb-name">Имя *</label>
            <input class="gs-cb__input" id="gs-cb-name" type="text" name="name" maxlength="120" required autocomplete="name">
            <span class="gs-cb__err" data-err="name"></span>
            <label class="gs-cb__label" for="gs-cb-phone">Телефон с кодом страны *</label>
            <input class="gs-cb__input" id="gs-cb-phone" type="tel" name="phone" maxlength="30" required autocomplete="tel" inputmode="tel" placeholder="+7 900 123 45 67">
            <span class="gs-cb__err" data-err="phone"></span>
            <div class="gs-lf__hp" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden"><label>Сайт<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
            <label class="gs-cb__consent">
                <input type="checkbox" name="consent" value="1" checked>
                <span>Согласен(на) на обработку персональных данных согласно <a href="{{ route('privacy-policy') }}" target="_blank">политике конфиденциальности</a></span>
            </label>
            <span class="gs-cb__err" data-err="consent"></span>
            <button type="submit" class="gs-cb__submit">Перезвоните мне</button>
            <p class="gs-cb__note">{{ company_fact('working_hours_text') }} · Без предоплаты</p>
        </form>
        <div class="gs-cb__done" hidden role="status" tabindex="-1">
            <div class="gs-cb__done-icon" aria-hidden="true">✓</div>
            <p class="gs-cb__done-text"></p>
            <a class="gs-cb__wa" href="{{ company_fact('whatsapp_url') }}" target="_blank" rel="noopener">Написать в WhatsApp</a>
        </div>
    </div>
</div>
<style>
.gs-cb{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;padding:16px}
.gs-cb[hidden]{display:none}
.gs-cb__overlay{position:absolute;inset:0;background:rgba(15,23,42,.55)}
.gs-cb__box{position:relative;width:100%;max-width:420px;max-height:calc(100vh - 32px);overflow:auto;background:#fff;border-radius:16px;padding:26px 22px 20px;box-shadow:0 20px 60px rgba(15,23,42,.3);color:#1a2540;text-align:left}
.gs-cb__close{position:absolute;top:10px;right:10px;width:36px;height:36px;border:0;border-radius:50%;background:#f1f5f9;color:#334155;font-size:16px;cursor:pointer}
.gs-cb__title{font-size:22px;font-weight:800;margin:0 0 6px;color:#1a2540}
.gs-cb__sub{font-size:14px;color:#64748b;margin:0 0 16px;line-height:1.45}
.gs-cb__label{display:block;font-size:14px;font-weight:600;margin:0 0 4px}
.gs-cb__input{width:100%;height:46px;border:1px solid #d5dee8;border-radius:10px;padding:0 12px;font-size:16px;color:#1a2540;background:#fff}
.gs-cb__input:focus{outline:none;border-color:#1a9e87;box-shadow:0 0 0 3px rgba(26,158,135,.15)}
.gs-cb__err{display:block;color:#b91c1c;font-size:13px;margin:2px 0 10px;min-height:2px}
.gs-cb__consent{display:flex;gap:8px;align-items:flex-start;font-size:12px;color:#64748b;cursor:pointer;margin:0}
.gs-cb__consent input{margin-top:2px;width:16px;height:16px;accent-color:#1a9e87;flex-shrink:0}
.gs-cb__consent a{color:#1a9e87;text-decoration:underline}
.gs-cb__submit{width:100%;height:50px;border:0;border-radius:10px;background:#1a9e87;color:#fff;font-weight:700;font-size:16px;margin-top:6px;cursor:pointer}
.gs-cb__submit:hover{background:#158573}
.gs-cb__submit[disabled]{opacity:.7;cursor:wait}
.gs-cb__note{font-size:12px;color:#94a3b8;text-align:center;margin:8px 0 0}
.gs-cb__done{text-align:center;padding:24px 6px 10px}
.gs-cb__done-icon{width:60px;height:60px;border-radius:50%;background:#dcfce7;color:#16a34a;font-size:32px;font-weight:800;line-height:60px;margin:0 auto 12px}
.gs-cb__done-text{font-size:17px;font-weight:600;margin:0 0 14px}
.gs-cb__wa{display:inline-block;background:#25d366;color:#fff!important;border-radius:10px;padding:10px 18px;font-weight:700}
.gs-cb-link{display:inline-flex;align-items:center;gap:4px;background:none;border:0;padding:0;font:inherit;font-size:12px;font-weight:600;color:#1a9e87;text-decoration:underline;text-underline-offset:2px;cursor:pointer;line-height:1.2}
.gs-cb-link:hover{color:#158573}
.tg-header-contact-number .gs-cb-link{display:block;margin-top:2px;color:inherit;opacity:.9;font-size:12px}
.tg-header-contact-number .gs-cb-link:hover{opacity:1;color:inherit}
html.gs-cb-open{overflow:hidden}
</style>
<script>
(function () {
    var modal, form, lastFocus;
    function open(e) {
        if (e) e.preventDefault();
        modal = modal || document.getElementById('gs-callback');
        if (!modal) return;
        lastFocus = document.activeElement;
        form = modal.querySelector('[data-gs-cb-form]');
        form.elements['_ts'].value = Math.floor(Date.now() / 1000);
        form.elements['source_url'].value = location.href.split('#')[0];
        modal.hidden = false;
        document.documentElement.classList.add('gs-cb-open');
        setTimeout(function () { var i = form.hidden ? modal.querySelector('.gs-cb__done') : form.elements['name']; if (i) i.focus(); }, 30);
        if (window.gsGoal) window.gsGoal('callback_open');
    }
    function close() {
        if (!modal) return;
        modal.hidden = true;
        document.documentElement.classList.remove('gs-cb-open');
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }
    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-gs-callback]')) return open(e);
        if (e.target.closest('[data-gs-cb-close]')) close();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal && !modal.hidden) close(); });
    document.addEventListener('submit', function (e) {
        var f = e.target.closest('[data-gs-cb-form]');
        if (!f) return;
        e.preventDefault();
        var btn = f.querySelector('.gs-cb__submit'), txt = btn.textContent;
        f.querySelectorAll('[data-err]').forEach(function (s) { s.textContent = ''; });
        var bad = false;
        if (!f.elements['name'].value.trim()) { f.querySelector('[data-err=name]').textContent = 'Укажите имя.'; bad = true; }
        if (f.elements['phone'].value.replace(/\D/g, '').length < 7) { f.querySelector('[data-err=phone]').textContent = 'Укажите телефон с кодом страны.'; bad = true; }
        if (!f.elements['consent'].checked) { f.querySelector('[data-err=consent]').textContent = 'Нужно согласие на обработку данных.'; bad = true; }
        if (bad) return;
        btn.disabled = true; btn.textContent = 'Отправляем…';
        fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
            .then(function (res) {
                if (res.ok && res.d.ok) {
                    var box = f.parentNode.querySelector('.gs-cb__done');
                    box.querySelector('.gs-cb__done-text').textContent = res.d.message;
                    f.hidden = true; box.hidden = false; box.focus();
                    if (window.gsGoal) window.gsGoal('lead_sent', { form: 'callback' });
                } else {
                    var errs = (res.d && res.d.errors) || { phone: ['Не удалось отправить. Напишите нам в WhatsApp.'] };
                    Object.keys(errs).forEach(function (k) { var s = f.querySelector('[data-err="' + k + '"]') || f.querySelector('[data-err=phone]'); s.textContent = errs[k][0]; });
                }
            })
            .catch(function () { f.querySelector('[data-err=phone]').textContent = 'Нет связи. Попробуйте ещё раз или напишите в WhatsApp.'; })
            .finally(function () { btn.disabled = false; btn.textContent = txt; });
    });
})();
</script>
@endonce
