@php
    $cf = company_facts(); // Task 9: facts and policies from Admin → Company facts
    $bpFaq = [
        ['q' => 'Мне нужно вносить депозит?', 'a' => 'Нет. При стандартном бронировании без предоплаты никакой депозит не требуется. Вы не платите ничего до момента заезда — ни на сайте, ни нам, ни санаторию.'],
        ['q' => 'Что будет, если я не приеду?', 'a' => '' . $cf->get('cancellation_full') . ' Это зависит от конкретного объекта и указано в условиях. Именно поэтому мы всегда просим: если планы изменились — напишите нам заранее, мы всё уладим.'],
        ['q' => 'Можно ли оплатить картой в санатории?', 'a' => 'Большинство наших партнёров принимают Visa и Mastercard. Некоторые также принимают UnionPay. Наличными нередко выгоднее из-за курса обмена — уточните у администрации при заезде.'],
        ['q' => 'Как я получу подтверждение бронирования?', 'a' => 'После оформления заявки вы получите письмо на email в течение 1–3 часов. В нём будут: даты заезда и выезда, название санатория, стоимость, условия отмены и контакты для связи. Если письмо не пришло — проверьте папку "Спам" или напишите нам в WhatsApp.'],
        ['q' => 'Безопасно ли бронировать через GoSanatorium.com?', 'a' => 'Да. Мы работаем только с санаториями, с которыми у нас заключены официальные договоры. Ваши личные данные не передаются третьим лицам. Мы на рынке уже ' . $cf->experienceText() . ' и дорожим репутацией — каждый случай недовольного гостя для нас ЧП.'],
    ];
    $bpSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($i) => [
            '@type' => 'Question',
            'name' => $i['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $i['a']],
        ], $bpFaq),
    ];
@endphp
@extends('layout_inner_page')

@section('title')
    <title>Бронирование без предоплаты — санатории Нафталана и Грузии | GoSanatorium.com</title>
    <meta name="title" content="Бронирование без предоплаты — санатории Нафталана и Грузии | GoSanatorium.com">
    <meta name="description" content="Забронируйте санаторий в Нафталане или Грузии без предоплаты. Оплата по прибытии, {{ company_fact('cancellation_short') }}, никаких скрытых комиссий. GoSanatorium.com">
@endsection

@push('style_section')
<style>
.bp-hero{padding:120px 16px 52px;text-align:center;color:#fff;background:linear-gradient(135deg,#1a9e87 0%,#2ec4a9 50%,#17b09a 100%) !important}
.bp-hero h1{color:#fff;font-size:36px;font-weight:700;margin:0 0 12px}
.bp-hero p{color:#fff;opacity:.92;font-size:18px;line-height:1.5;max-width:640px;margin:0 auto}
.bp-chips{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin:20px 0 26px;padding:0;list-style:none}
.bp-chips li{display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:20px;background:rgba(255,255,255,.18);font-size:14px;font-weight:600}
.bp-actions{display:flex;flex-wrap:wrap;justify-content:center;gap:12px}
.bp-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;background:#1f7a45;color:#fff;font-weight:600;padding:13px 26px;border-radius:10px;text-decoration:none;transition:background .15s}
.bp-btn:hover{background:#196339;color:#fff}
.bp-btn--wa{background:#25d366}
.bp-btn--wa:hover{background:#1da851}
.bp-btn--ghost{background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.55)}
.bp-btn--ghost:hover{background:rgba(255,255,255,.26)}
.bp-wrap{max-width:1140px;margin:0 auto;padding:0 20px}
.bp-cards{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;margin:48px auto}
.bp-card{background:#fff;border:1px solid #e8efed;border-radius:14px;box-shadow:0 2px 10px rgba(16,24,40,.05);padding:22px}
.bp-card-icon{width:44px;height:44px;border-radius:12px;background:#e6f6f2;color:#1a9e87;display:flex;align-items:center;justify-content:center;font-size:20px;margin-bottom:14px}
.bp-card h3{font-size:17px;font-weight:700;color:#1f2937;margin:0 0 6px}
.bp-card p{margin:0;font-size:14px;line-height:1.55;color:#4b5563}
.bp-how{background:#f4faf9;border-radius:16px;padding:32px;margin-bottom:48px}
.bp-how h2,.bp-faq h2{font-size:24px;font-weight:700;color:#1f2937;margin:0 0 20px}
.bp-steps{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin:0;padding:0;list-style:none;counter-reset:bpstep}
.bp-steps li{counter-increment:bpstep;display:flex;gap:12px;color:#4b5563;font-size:15px;line-height:1.5}
.bp-steps li::before{content:counter(bpstep);flex:0 0 32px;height:32px;border-radius:50%;background:#1a9e87;color:#fff;font-weight:700;display:flex;align-items:center;justify-content:center}
.bp-steps b{display:block;color:#1f2937;margin-bottom:2px}
.bp-article{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:48px;margin-bottom:56px}
.bp-article section+section{margin-top:32px;padding-top:32px;border-top:1px solid #eef2f1}
.bp-article h2{font-size:22px;font-weight:700;color:#1f2937;margin:0 0 12px}
.bp-article p{font-size:16px;line-height:1.65;color:#374151;margin:0 0 12px}
.bp-article p:last-child{margin-bottom:0}
.bp-note{display:flex;gap:10px;background:#fff8e6;border-radius:10px;padding:12px 14px;font-size:15px;line-height:1.55;color:#5b4a1f;margin:0 0 12px}
.bp-note i{color:#b7791f;margin-top:4px}
.bp-cur{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin:4px 0 14px}
.bp-cur div{border:1px solid #e8efed;border-radius:12px;padding:14px 16px}
.bp-cur b{display:block;color:#1f2937;font-size:15px}
.bp-cur span{display:block;font-size:14px;color:#4b5563;margin-top:2px}
.bp-cur em{display:block;font-style:normal;font-size:13px;color:#6b7280;margin-top:6px}
.bp-link{color:#1a9e87;font-weight:600;text-decoration:none}
.bp-link:hover{color:#137a68;text-decoration:underline}
.bp-sidebar{position:sticky;top:110px;align-self:start}
.bp-sidebar-box{background:#1a5c36;color:#fff;border-radius:16px;padding:26px}
.bp-sidebar-box h3{color:#fff;font-size:20px;font-weight:700;line-height:1.3;margin:0 0 8px}
.bp-sidebar-box p{color:#fff;opacity:.88;font-size:15px;line-height:1.55;margin:0}
.bp-sidebar-box .bp-btn{display:flex;margin:18px 0 14px}
.bp-phone{display:block;color:#fff;font-size:20px;font-weight:700;text-align:center;text-decoration:none}
.bp-phone:hover{color:#fff}
.bp-small{font-size:13px;text-align:center;margin:6px 0 0 !important;opacity:.75 !important}
.bp-faq{max-width:860px;margin:0 auto 64px}
.bp-faq h2{text-align:center}
.bp-faq details{border:1px solid #e8efed;border-radius:12px;padding:0 18px;margin-bottom:10px;background:#fff}
.bp-faq details[open]{border-color:#bfe5dc}
.bp-faq summary{font-weight:600;color:#1f2937;cursor:pointer;list-style:none;padding:16px 28px 16px 0;position:relative;font-size:16px}
.bp-faq summary::-webkit-details-marker{display:none}
.bp-faq summary::after{content:'+';position:absolute;right:0;top:50%;transform:translateY(-50%);font-size:22px;line-height:1;color:#1a9e87}
.bp-faq details[open] summary::after{content:'−'}
.bp-faq details p{margin:0 0 16px;color:#4b5563;line-height:1.6}
.bp-cta{background:#1a5c36;color:#fff;padding:56px 20px;text-align:center}
.bp-cta h2{color:#fff;font-size:28px;margin:0 0 10px}
.bp-cta p{color:#fff;opacity:.9;font-size:17px;margin:0 auto 24px;max-width:600px}
.bp-cta .bp-btn{background:#2ea35f}
.bp-cta .bp-btn:hover{background:#23844c}
@media(max-width:991px){.bp-cards{grid-template-columns:repeat(2,1fr)}.bp-article{grid-template-columns:1fr;gap:32px}.bp-sidebar{position:static}}
@media(max-width:767px){.bp-hero{padding:100px 16px 36px}.bp-hero h1{font-size:28px}.bp-hero p{font-size:16px}.bp-cards{grid-template-columns:1fr;gap:12px;margin:32px auto}.bp-card{display:grid;grid-template-columns:44px 1fr;column-gap:14px;padding:18px}.bp-card-icon{grid-row:span 2;margin:0}.bp-how{padding:24px 20px;margin-bottom:36px}.bp-steps{grid-template-columns:1fr}.bp-cur{grid-template-columns:1fr}.bp-actions .bp-btn{width:100%}.bp-cta h2{font-size:24px}}
</style>
@endpush

@section('front-content')

<section class="bp-hero">
    <h1>Бронирование без предоплаты</h1>
    <p>Бронируйте санаторий бесплатно, а платите только при заселении. Никаких скрытых платежей.</p>
    <ul class="bp-chips">
        <li><i class="fa-solid fa-circle-check"></i> Бронирование бесплатно</li>
        <li><i class="fa-solid fa-circle-check"></i> Оплата в санатории</li>
        <li><i class="fa-solid fa-circle-check"></i> {{ company_fact('clients_count') }} гостей</li>
    </ul>
    <div class="bp-actions">
        <a class="bp-btn" href="/ru/tour-booking/services">Выбрать санаторий <i class="fa-solid fa-arrow-right"></i></a>
        <a class="bp-btn bp-btn--ghost" href="{{ company_fact('whatsapp_url') }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> Спросить в WhatsApp</a>
    </div>
</section>

@include('partials.page_crumbs', ['crumbs' => \App\Support\Breadcrumbs::page('Бронирование без предоплаты')])

<div class="bp-wrap">
    <section class="bp-cards">
        <div class="bp-card"><div class="bp-card-icon"><i class="fa-solid fa-hotel"></i></div><h3>Оплата при заселении</h3><p>{{ company_fact('payment_methods') }}.</p></div>
        <div class="bp-card"><div class="bp-card-icon"><i class="fa-solid fa-shield-check"></i></div><h3>Без риска</h3><p>При бронировании мы не берём деньги. Они остаются у вас до заезда.</p></div>
        <div class="bp-card"><div class="bp-card-icon"><i class="fa-solid fa-calendar-xmark"></i></div><h3>Бесплатная отмена</h3><p>{{ \Illuminate\Support\Str::ucfirst(company_fact('cancellation_short')) }}.</p></div>
        <div class="bp-card"><div class="bp-card-icon"><i class="fa-solid fa-hand-holding-dollar"></i></div><h3>Без комиссии</h3><p>Для гостей сервис бесплатный. Нам платят санатории, а не вы.</p></div>
    </section>

    <section class="bp-how">
        <h2>Как работает бронирование без предоплаты</h2>
        <ol class="bp-steps">
            <li><span><b>Оставьте заявку</b>Укажите имя, телефон и даты. Карта не нужна.</span></li>
            <li><span><b>Получите подтверждение</b>Санаторий подтверждает место, а мы присылаем письмо с датами, ценой и условиями отмены.</span></li>
            <li><span><b>Оплатите на месте</b>Приезжайте, заселяйтесь и платите в санатории наличными или картой.</span></li>
        </ol>
    </section>

    <div class="bp-article">
        <article>
            <section>
                <h2>Нужна ли карта при бронировании?</h2>
                <p>В большинстве случаев нет. Для обычного бронирования достаточно имени и номера телефона.</p>
                <p class="bp-note"><i class="fa-solid fa-circle-info"></i><span>В высокий сезон или при заезде от 21 дня санаторий может попросить данные карты как гарантию. Деньги при этом не списываются. Такие условия всегда указаны в карточке санатория.</span></p>
            </section>
            <section>
                <h2>Условия бесплатной отмены</h2>
                <p>{{ company_fact('cancellation_full') }}</p>
                <p>Точные условия есть в карточке санатория и в письме-подтверждении. Если планы изменились, напишите нам в WhatsApp, и мы всё решим.</p>
            </section>
            <section>
                <h2>В какой валюте оплата?</h2>
                <p>На сайте цены показаны в выбранной вами валюте (рубли, доллары, евро). В санатории оплата идёт в местной валюте:</p>
                <div class="bp-cur">
                    <div><b>Нафталан, Азербайджан</b><span>Азербайджанский манат (AZN)</span><em>1 USD ≈ 1.70 AZN</em></div>
                    <div><b>Грузия: Саирме, Боржоми, Цхалтубо</b><span>Грузинский лари (GEL)</span><em>1 USD ≈ 2.70 GEL</em></div>
                </div>
                <p>Большинство санаториев принимают Visa и Mastercard. Наличными часто выгоднее, уточняйте на месте.</p>
            </section>
            <section>
                <h2>Есть ли скидки?</h2>
                <p>Да. Некоторые санатории дают скидку за раннее бронирование, длительный заезд или полную оплату курса. Все действующие предложения собраны на странице <a class="bp-link" href="{{ localize_front_url('/akcii') }}">Акции и скидки</a>.</p>
                <p>Менеджер подскажет, где сейчас лучшие условия на ваши даты.</p>
            </section>
        </article>
        <aside class="bp-sidebar">
            <div class="bp-sidebar-box">
                <h3>Остались вопросы?</h3>
                <p>Менеджер ответит за несколько минут и поможет подобрать санаторий под ваш диагноз и бюджет.</p>
                <a class="bp-btn bp-btn--wa" href="{{ company_fact('whatsapp_url') }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> Написать в WhatsApp</a>
                <a class="bp-phone" href="tel:{{ company_fact('phone_main_tel') }}">{{ company_fact('phone_main') }}</a>
                <p class="bp-small">{{ company_fact('working_hours_text') }}</p>
            </div>
        </aside>
    </div>

    <section class="bp-faq">
        <h2>Часто задаваемые вопросы</h2>
        @foreach ($bpFaq as $item)
            <details>
                <summary>{{ $item['q'] }}</summary>
                <p>{{ $item['a'] }}</p>
            </details>
        @endforeach
    </section>
</div>

<section class="bp-cta">
    <h2>Готовы забронировать?</h2>
    <p>Выберите санаторий и оплатите при заезде. Без предоплаты и без риска.</p>
    <a class="bp-btn" href="{{ gs_page_url('consultant') }}">Забронировать без предоплаты</a>
</section>

<script type="application/ld+json">{!! json_encode($bpSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endsection
