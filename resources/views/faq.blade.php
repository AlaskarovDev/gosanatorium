@extends('layout_inner_page')

@section('title')
    <title>{{ $seo_setting->seo_title }}</title>
    <meta name="title" content="{{ $seo_setting->seo_title }}">
    <meta name="description" content="{!! strip_tags(clean(company_text($seo_setting->seo_description))) !!}">
@endsection

@section('front-content')

<style>
*{box-sizing:border-box}
.gsfaq-hero{background:linear-gradient(135deg,#0d7a68 0%,#1a9e87 50%,#2ec4a9 100%);padding:72px 0 60px;position:relative;overflow:hidden}
.gsfaq-hero::before{content:'';position:absolute;top:-80px;right:-80px;width:400px;height:400px;background:rgba(255,255,255,0.05);border-radius:50%}
.gsfaq-hero::after{content:'';position:absolute;bottom:-100px;left:-60px;width:300px;height:300px;background:rgba(255,255,255,0.04);border-radius:50%}
.gsfaq-hero-inner{position:relative;z-index:2;text-align:center}
.gsfaq-badge{display:inline-block;background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.3);border-radius:50px;padding:7px 20px;font-size:12px;font-weight:700;color:#fff;letter-spacing:1.5px;text-transform:uppercase;margin-bottom:20px}
.gsfaq-hero-title{font-size:46px;font-weight:900;color:#fff;margin-bottom:14px;text-transform:none;letter-spacing:-1px;line-height:1.1}
.gsfaq-hero-sub{font-size:17px;color:rgba(255,255,255,0.82);max-width:520px;margin:0 auto 36px;line-height:1.6;text-transform:none}
.gsfaq-search-wrap{max-width:520px;margin:0 auto;position:relative}
.gsfaq-search{width:100%;padding:16px 56px 16px 22px;border:none;border-radius:50px;font-size:15px;color:#1a1a2e;background:#fff;box-shadow:0 8px 32px rgba(0,0,0,0.15);outline:none;font-family:inherit}
.gsfaq-search-icon{position:absolute;right:20px;top:50%;transform:translateY(-50%);color:#1a9e87;font-size:18px;pointer-events:none}
.gsfaq-stats{display:flex;justify-content:center;gap:40px;margin-top:36px;flex-wrap:wrap}
.gsfaq-stat{text-align:center}
.gsfaq-stat-num{font-size:28px;font-weight:900;color:#fff}
.gsfaq-stat-lbl{font-size:12px;color:rgba(255,255,255,0.72);text-transform:uppercase;letter-spacing:1px}
.gsfaq-main{padding:72px 0 80px;background:#f8fafb}
.gsfaq-layout{display:grid;grid-template-columns:260px 1fr;gap:40px;align-items:start}
.gsfaq-sidebar{position:sticky;top:24px}
.gsfaq-cat-list{background:#fff;border-radius:18px;padding:8px;box-shadow:0 2px 16px rgba(0,0,0,0.07)}
.gsfaq-cat-btn{display:flex;align-items:center;gap:10px;width:100%;padding:12px 16px;border:none;background:transparent;border-radius:12px;font-size:14px;font-weight:600;color:#6b7280;cursor:pointer;text-align:left;transition:all 0.2s;font-family:inherit}
.gsfaq-cat-btn:hover{background:#f0faf8;color:#1a9e87}
.gsfaq-cat-btn.active{background:linear-gradient(135deg,#1a9e87,#2ec4a9);color:#fff}
.gsfaq-cat-btn.active .gsfaq-cat-count{background:rgba(255,255,255,0.25);color:#fff}
.gsfaq-cat-icon{font-size:16px;flex-shrink:0}
.gsfaq-cat-text{flex:1}
.gsfaq-cat-count{background:#f0faf8;color:#1a9e87;font-size:11px;font-weight:700;padding:2px 8px;border-radius:50px;min-width:24px;text-align:center}
.gsfaq-content-area{}
.gsfaq-group{margin-bottom:40px}
.gsfaq-group-header{display:flex;align-items:center;gap:12px;margin-bottom:20px}
.gsfaq-group-icon{width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,#1a9e87,#2ec4a9);display:flex;align-items:center;justify-content:center;flex-shrink:0}
.gsfaq-group-icon i{color:#fff;font-size:17px}
.gsfaq-group-title{font-size:20px;font-weight:800;color:#1a1a2e;text-transform:none;letter-spacing:-0.3px}
.gsfaq-accordion{display:flex;flex-direction:column;gap:10px}
.gsfaq-item{background:#fff;border-radius:14px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,0.06);border:1.5px solid transparent;transition:border-color 0.25s}
.gsfaq-item.open{border-color:#1a9e87}
.gsfaq-q{width:100%;border:0;background:transparent;text-align:left;font-family:inherit;display:flex;align-items:center;gap:14px;padding:18px 20px;cursor:pointer;transition:background 0.2s}
.gsfaq-q:hover{background:#f9fffe}
.gsfaq-qnum{width:28px;height:28px;border-radius:8px;background:#f0faf8;color:#1a9e87;font-size:12px;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.gsfaq-item.open .gsfaq-qnum{background:linear-gradient(135deg,#1a9e87,#2ec4a9);color:#fff}
.gsfaq-qtext{flex:1;font-size:15px;font-weight:700;color:#1a1a2e;text-transform:none;line-height:1.4}
.gsfaq-qarrow{width:28px;height:28px;border-radius:8px;background:#f3f4f6;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:all 0.25s}
.gsfaq-item.open .gsfaq-qarrow{background:linear-gradient(135deg,#1a9e87,#2ec4a9);transform:rotate(180deg)}
.gsfaq-qarrow i{color:#6b7280;font-size:12px;transition:color 0.25s}
.gsfaq-item.open .gsfaq-qarrow i{color:#fff}
.gsfaq-ans{display:none;padding:0 20px 20px 62px;font-size:14px;color:#4b5563;line-height:1.75;text-transform:none}
.gsfaq-item.open .gsfaq-ans{display:block}
.gsfaq-cta{background:linear-gradient(135deg,#0d7a68,#1a9e87 60%,#2ec4a9);padding:64px 0;text-align:center;position:relative;overflow:hidden}
.gsfaq-cta::before{content:'';position:absolute;top:-100px;right:-100px;width:400px;height:400px;background:rgba(255,255,255,0.05);border-radius:50%}
.gsfaq-cta-inner{position:relative;z-index:2}
.gsfaq-cta-title{font-size:32px;font-weight:800;color:#fff;margin-bottom:12px;text-transform:none}
.gsfaq-cta-sub{font-size:16px;color:rgba(255,255,255,0.82);margin-bottom:32px;text-transform:none}
.gsfaq-cta-btns{display:flex;justify-content:center;gap:16px;flex-wrap:wrap}
.gsfaq-btn-white{display:inline-flex;align-items:center;gap:8px;padding:15px 32px;background:#fff;color:#1a9e87;font-size:15px;font-weight:700;border-radius:50px;text-decoration:none;box-shadow:0 6px 24px rgba(0,0,0,0.15);transition:all 0.3s}
.gsfaq-btn-white:hover{transform:translateY(-2px);box-shadow:0 12px 32px rgba(0,0,0,0.2);text-decoration:none;color:#1a9e87}
.gsfaq-btn-outline{display:inline-flex;align-items:center;gap:8px;padding:15px 32px;background:transparent;color:#fff;font-size:15px;font-weight:700;border-radius:50px;border:2px solid rgba(255,255,255,0.5);text-decoration:none;transition:all 0.3s}
.gsfaq-btn-outline:hover{background:rgba(255,255,255,0.12);text-decoration:none;color:#fff}
@media(max-width:900px){.gsfaq-layout{grid-template-columns:1fr!important}.gsfaq-sidebar{position:static!important}.gsfaq-hero-title{font-size:30px!important}}
@media(max-width:576px){.gsfaq-stats{gap:20px!important}.gsfaq-cta-title{font-size:24px!important}}
.gsfaq-qtext{margin:0}
.gsfaq-group,.gsfaq-item{scroll-margin-top:140px}
.gsfaq-ans a{color:#1a9e87;text-decoration:underline}
</style>

@php
    // Bug 2: questions grouped by topic; every group and question has its own anchor (/faq#otmena, /faq#q-…).
    $gsConsultUrl = gs_page_url('consultant');
    $gsTransferUrl = gs_page_url('transfer');
    $gsReferralUrl = localize_front_url('/privedi-druga');
    $gsPrepayUrl = localize_front_url('/bez-predoplaty');
    $gsContraUrl = localize_front_url('/naftalan-protivopokazaniya');
    $gsAkciiUrl = route('akcii.frontend.index');
    $gsCatalogUrl = localize_front_url('/sanatoriyi');
    $gsWa = e(company_fact('whatsapp_url'));
    $gsfaqGroups = [
        ['id' => 'bronirovanie-i-oplata', 'icon' => 'fa-calendar-check', 'emoji' => '📅', 'title' => 'Бронирование', 'items' => [
            ['id' => 'otlichie', 'q' => 'Чем GoSanatorium отличается от бронирования напрямую?', 'a' => e('Для гостей сервис бесплатный. Мы подбираем санаторий под ваш диагноз, даём бесплатную консультацию врача, организуем трансфер и остаёмся на связи всю поездку (' . company_fact('working_hours') . ').')],
            ['id' => 'skolko-sanatoriev', 'q' => 'Какие санатории есть в каталоге?', 'a' => e(company_fact('partners_count') . ' санаториев-партнёров: Нафталан, Баку и Лянкяран в Азербайджане, Боржоми, Цхалтубо и Саирме в Грузии.') . ' Все санатории — в <a href="' . e($gsCatalogUrl) . '">каталоге</a>.'],
            ['id' => 'kak-zabronirovat', 'q' => 'Как забронировать санаторий?', 'a' => 'Выберите санаторий и даты на сайте и оставьте заявку или напишите нам в <a href="' . $gsWa . '">WhatsApp</a>. Для заявки достаточно имени и телефона.'],
            ['id' => 'posle-zayavki', 'q' => 'Что происходит после заявки?', 'a' => 'Менеджер связывается с вами в течение 15 минут, проверяет места в санатории и присылает письмо-подтверждение (обычно за 1–3 часа). В письме — даты, номер, стоимость и условия отмены.'],
            ['id' => 'klienty-iz-drugih-stran', 'q' => 'Работаете только с жителями Азербайджана?', 'a' => 'Нет, бронируем для гостей из любой страны: России, Казахстана, Узбекистана и других.'],
            ['id' => 'vne-kataloga', 'q' => 'Можно забронировать санаторий, которого нет в каталоге?', 'a' => 'Напишите или позвоните нам — проверим, можем ли забронировать этот санаторий.'],
            ['id' => 'bezopasnost-bronirovaniya', 'q' => 'Безопасно ли бронировать через GoSanatorium?', 'a' => e('Да. Мы работаем с санаториями по договорам и не берём деньги при бронировании. Ваши данные не передаются третьим лицам. На рынке ' . company_fact('experience_text') . ', у нас ' . company_fact('clients_count') . ' гостей.')],
        ]],
        ['id' => 'oplata', 'icon' => 'fa-wallet', 'emoji' => '💳', 'title' => 'Оплата и цены', 'items' => [
            ['id' => 'predoplata', 'q' => 'Нужна ли предоплата?', 'a' => e('Нет. ' . company_fact('prepayment_policy') . '. ') . 'Подробнее — на странице <a href="' . e($gsPrepayUrl) . '">бронирование без предоплаты</a>.'],
            ['id' => 'karta-garantiya', 'q' => 'Нужна ли банковская карта при бронировании?', 'a' => 'Обычно нет. Только в высокий сезон или при заезде от 21 дня санаторий может попросить данные карты как гарантию. Деньги при этом не списываются.'],
            ['id' => 'stoimost-uslug', 'q' => 'Нужно ли платить GoSanatorium за услуги?', 'a' => 'Нет. Подбор, консультация врача и бронирование для гостей бесплатны — комиссию нам платят санатории.'],
            ['id' => 'sposoby-oplaty', 'q' => 'Как оплатить проживание?', 'a' => e(company_fact('payment_methods') . '. Наличными часто выгоднее из-за курса обмена.')],
            ['id' => 'valyuta', 'q' => 'В какой валюте платить в санатории?', 'a' => 'В местной валюте: в Азербайджане — в манатах (AZN), в Грузии — в лари (GEL). На сайте цены можно смотреть в другой валюте, но пересчёт ориентировочный: точную сумму и валюту указываем в подтверждении.'],
            ['id' => 'skidki', 'q' => 'Есть ли скидки и акции?', 'a' => 'Да. Санатории дают скидки за раннее бронирование, длительный заезд и в сезонных акциях. Все действующие предложения — на странице <a href="' . e($gsAkciiUrl) . '">Акции</a>. Для групп условия обсуждаются отдельно.'],
            ['id' => 'loyalnost', 'q' => 'Есть ли бонусы за рекомендацию друзьям?', 'a' => 'Да, программа <a href="' . e($gsReferralUrl) . '">«Приведи друга»</a>: когда друг бронирует по вашей ссылке и отдыхает, вы получаете бонус 3–5% от стоимости его путёвки. Бонусом можно оплатить часть своего бронирования.'],
        ]],
        ['id' => 'otmena', 'icon' => 'fa-calendar-times', 'emoji' => '↩️', 'title' => 'Отмена и изменения', 'items' => [
            ['id' => 'otmena-bronirovaniya', 'q' => 'Можно ли отменить бронирование?', 'a' => e('Да. ' . company_fact('cancellation_full') . ' Точные условия указаны в карточке санатория и в письме-подтверждении.')],
            ['id' => 'izmenit-daty', 'q' => 'Как изменить даты или номер?', 'a' => 'Напишите нам в <a href="' . $gsWa . '">WhatsApp</a> или позвоните как можно раньше. Мы согласуем изменения с санаторием, если есть свободные места.'],
        ]],
        ['id' => 'lechenie-i-dokumenty', 'icon' => 'fa-stethoscope', 'emoji' => '🏥', 'title' => 'Лечение и документы', 'items' => [
            ['id' => 'vybor-sanatoriya', 'q' => 'Как помогают с выбором санатория?', 'a' => 'Менеджер или врач уточняет диагноз, цель поездки, бюджет и даты и предлагает подходящие санатории. Это бесплатно и ни к чему не обязывает.'],
            ['id' => 'kto-konsultiruet', 'q' => 'Кто проводит медицинскую консультацию?', 'a' => 'Наш главный врач Рена Кенгерли, дерматовенеролог. Она смотрит ваши диагнозы и анализы и советует санаторий и процедуры. Онлайн-консультация не ставит диагноз и не заменяет приём лечащего врача. <a href="' . e($gsConsultUrl) . '">Записаться на бесплатную консультацию</a>.'],
            ['id' => 'zabolevaniya', 'q' => 'Какие заболевания лечат в санаториях?', 'a' => 'Заболевания суставов, кожи (псориаз, экзема, нейродермит), нервной системы, ЖКТ, мочеполовой системы, гинекологические заболевания, диабет и эндокринные нарушения. Подходящий курорт зависит от диагноза: например, кожа и суставы — Нафталан, ЖКТ — Боржоми.'],
            ['id' => 'naftalanovoe-lechenie', 'q' => 'Что такое нафталановое лечение?', 'a' => 'Ванны и аппликации с нафталаном — особой лечебной нефтью, которую добывают только в городе Нафталан (Азербайджан). Применяется прежде всего при заболеваниях суставов и кожи.'],
            ['id' => 'protivopokazaniya', 'q' => 'Есть ли противопоказания?', 'a' => 'Да, нафталановое лечение подходит не всем. Список — на странице <a href="' . e($gsContraUrl) . '">противопоказания</a>. Перед поездкой посоветуйтесь с лечащим врачом.'],
            ['id' => 'napravlenie', 'q' => 'Нужно ли направление или санаторно-курортная карта?', 'a' => 'Нет. Врач санатория осматривает гостя при заезде и назначает процедуры. Возьмите свежие анализы, выписки и список лекарств, которые вы принимаете.'],
            ['id' => 'tolko-lechenie', 'q' => 'Можно поехать не на лечение, а на отдых?', 'a' => 'Да. Санатории подходят и для профилактики, восстановления после болезни и просто отдыха.'],
            ['id' => 'dokumenty', 'q' => 'Какие документы взять в санаторий?', 'a' => 'Паспорт и письмо-подтверждение брони. Для лечения — анализы, медицинские выписки и список принимаемых препаратов.'],
        ]],
        ['id' => 'transfer-i-doroga', 'icon' => 'fa-car', 'emoji' => '🚗', 'title' => 'Трансфер и поддержка', 'items' => [
            ['id' => 'transfer-iz-aeroporta', 'q' => 'Организуете трансфер из аэропорта?', 'a' => 'Да, из аэропортов Баку (Гейдар Алиев) и Гянджи. Водитель встречает с табличкой, оплата по прилёту, цена за автомобиль. В некоторых санаториях трансфер из Гянджи бесплатный. Цены и заказ — на странице <a href="' . e($gsTransferUrl) . '">трансфера</a>. По трансферу в санатории Грузии уточните у менеджера.'],
            ['id' => 'zaderzhka-reysa', 'q' => 'Что делать, если рейс задерживается?', 'a' => 'Ничего: мы следим за рейсом, и водитель встретит вас по фактическому времени прилёта. Трансфер можно бесплатно отменить за 24 часа.'],
            ['id' => 'podderzhka', 'q' => 'К кому обращаться во время отдыха?', 'a' => e('В нашу поддержку (' . company_fact('working_hours') . ') по телефону ' . company_fact('phone_main') . ' или в WhatsApp. Поможем с заменой номера, программой лечения и любыми вопросами с санаторием.')],
        ]],
        // «Грузия»: the same texts as the «Поездка в Грузию» block (Admin → «🇬🇪 Поездка в Грузию»)
        ['id' => 'gruziya', 'icon' => 'fa-passport', 'emoji' => '🇬🇪', 'title' => \App\Support\GeorgiaInfo::get()['faq_title'], 'items' => array_map(
            fn ($f, $i) => ['id' => ['strahovka-gruziya', 'viza-gruziya', 'oplata-gruziya'][$i] ?? 'gruziya-' . ($i + 1), 'q' => $f['q'], 'a' => e($f['a'])],
            \App\Support\GeorgiaInfo::faqItems(),
            array_keys(\App\Support\GeorgiaInfo::faqItems())
        )],
        ['id' => 'poezdka-s-detmi', 'icon' => 'fa-child', 'emoji' => '👶', 'title' => 'Поездка с детьми', 'items' => [
            ['id' => 's-detmi', 'q' => 'Можно приехать с детьми?', 'a' => 'Да, большинство санаториев принимают детей. Мы подберём санаторий и номер для семьи.'],
            ['id' => 'skidki-dlya-detey', 'q' => 'Проживание детей бесплатное?', 'a' => 'Зависит от санатория: малыши обычно живут бесплатно (в разных санаториях — до 4, 5 или 6 лет), за детей старше платят за дополнительное место. Условия указаны в карточке каждого санатория.'],
            ['id' => 'vozrast', 'q' => 'С какого возраста детям назначают процедуры?', 'a' => 'Обычно с 6 лет, после осмотра врачом санатория. Точный возраст зависит от санатория и процедуры — уточните у менеджера.'],
        ]],
    ];
    $gsfaqTotal = array_sum(array_map(fn ($g) => count($g['items']), $gsfaqGroups));
@endphp
<section class="gsfaq-hero"><div class="gsfaq-hero-inner"><div class="container">
<div class="gsfaq-badge">💬 Ответы на ваши вопросы</div>
<h1 class="gsfaq-hero-title">Частые вопросы</h1>
<p class="gsfaq-hero-sub">Всё что нужно знать о бронировании, лечении, трансфере и оплате</p>
<div class="gsfaq-search-wrap"><input type="text" class="gsfaq-search" id="gsfaqSearch" placeholder="Поиск по вопросам..." oninput="gsfaqFilter(this.value)"><span class="gsfaq-search-icon"><i class="fas fa-search"></i></span></div>
<div class="gsfaq-stats"><div class="gsfaq-stat"><div class="gsfaq-stat-num">{{ $gsfaqTotal }}</div><div class="gsfaq-stat-lbl">Ответов</div></div><div class="gsfaq-stat"><div class="gsfaq-stat-num">{{ company_fact('partners_count') }}</div><div class="gsfaq-stat-lbl">Санаториев</div></div><div class="gsfaq-stat"><div class="gsfaq-stat-num">{{ company_fact('working_hours') }}</div><div class="gsfaq-stat-lbl">Поддержка</div></div></div>
</div></div></section>

@include('partials.page_crumbs', ['crumbs' => \App\Support\Breadcrumbs::page('Частые вопросы')])
@php ob_start(); @endphp
<section class="gsfaq-main"><div class="container"><div class="gsfaq-layout">
<div class="gsfaq-sidebar"><div class="gsfaq-cat-list">
<button type="button" class="gsfaq-cat-btn active" onclick="gsfaqCat('all',this)"><span class="gsfaq-cat-icon">📋</span><span class="gsfaq-cat-text">Все вопросы</span><span class="gsfaq-cat-count">{{ $gsfaqTotal }}</span></button>
@foreach ($gsfaqGroups as $g)
<button type="button" class="gsfaq-cat-btn" onclick="gsfaqCat('{{ $g['id'] }}',this)"><span class="gsfaq-cat-icon">{{ $g['emoji'] }}</span><span class="gsfaq-cat-text">{{ $g['title'] }}</span><span class="gsfaq-cat-count">{{ count($g['items']) }}</span></button>
@endforeach
</div></div>
<div class="gsfaq-content-area" id="gsfaqContent">
@php $gsfaqN = 0; @endphp
@foreach ($gsfaqGroups as $g)
<div class="gsfaq-group" id="{{ $g['id'] }}" data-cat="{{ $g['id'] }}">
<div class="gsfaq-group-header"><div class="gsfaq-group-icon"><i class="fas {{ $g['icon'] }}"></i></div><h2 class="gsfaq-group-title">{{ $g['title'] }}</h2></div>
<div class="gsfaq-accordion">
@foreach ($g['items'] as $it)
@php $gsfaqN++; @endphp
<div class="gsfaq-item" id="q-{{ $it['id'] }}"><button type="button" class="gsfaq-q" aria-expanded="false" aria-controls="a-{{ $it['id'] }}" onclick="gsfaqToggle(this.parentNode)"><span class="gsfaq-qnum">{{ $gsfaqN }}</span><h3 class="gsfaq-qtext">{{ $it['q'] }}</h3><span class="gsfaq-qarrow"><i class="fas fa-chevron-down"></i></span></button><div class="gsfaq-ans" id="a-{{ $it['id'] }}">{!! $it['a'] !!}</div></div>
@endforeach
</div></div>
@endforeach
</div></div></div></section>
@php $gsfaqHtml = ob_get_clean(); echo $gsfaqHtml; @endphp
{{-- Task 14: FAQPage JSON-LD from the questions shown on this page --}}
{!! \App\Support\StructuredData::script(\App\Support\StructuredData::faq(\App\Support\StructuredData::faqFromHtml($gsfaqHtml, 'gsfaq-qtext', 'gsfaq-ans'))) !!}

<section class="gsfaq-cta"><div class="container"><div class="gsfaq-cta-inner">
<h2 class="gsfaq-cta-title">Не нашли ответ на свой вопрос?</h2>
<p class="gsfaq-cta-sub">Наши специалисты готовы ответить бесплатно</p>
<div class="gsfaq-cta-btns">
<a href="{{ company_fact('whatsapp_url') }}" class="gsfaq-btn-white"><i class="fab fa-whatsapp"></i> Написать в WhatsApp</a>
<a href="tel:{{ company_fact('phone_main_tel') }}" class="gsfaq-btn-outline"><i class="fas fa-phone"></i> {{ company_fact('phone_main') }}</a>
</div>
</div></div></section>
<script>
function gsfaqToggle(el){var o=el.classList.contains('open');document.querySelectorAll('.gsfaq-item.open').forEach(function(i){i.classList.remove('open');i.querySelector('.gsfaq-q').setAttribute('aria-expanded','false')});if(!o){el.classList.add('open');el.querySelector('.gsfaq-q').setAttribute('aria-expanded','true');}}
function gsfaqHash(){var h=decodeURIComponent((location.hash||'').slice(1));if(!h)return;var el=document.getElementById(h);if(!el)return;if(el.classList.contains('gsfaq-item')){if(!el.classList.contains('open'))gsfaqToggle(el);}else if(el.classList.contains('gsfaq-group')){var f=el.querySelector('.gsfaq-item');if(f&&!f.classList.contains('open'))gsfaqToggle(f);}el.scrollIntoView({block:'start'});}
document.addEventListener('DOMContentLoaded',gsfaqHash);window.addEventListener('hashchange',gsfaqHash);
function gsfaqCat(cat,btn){document.querySelectorAll('.gsfaq-cat-btn').forEach(function(b){b.classList.remove('active')});btn.classList.add('active');document.querySelectorAll('.gsfaq-group').forEach(function(g){g.style.display=(cat==='all'||g.dataset.cat===cat)?'block':'none'});}
function gsfaqFilter(v){v=v.toLowerCase().trim();document.querySelectorAll('.gsfaq-item').forEach(function(i){var t=i.querySelector('.gsfaq-qtext').textContent.toLowerCase();var a=i.querySelector('.gsfaq-ans').textContent.toLowerCase();i.style.display=(v===''||t.includes(v)||a.includes(v))?'':'none'});document.querySelectorAll('.gsfaq-group').forEach(function(g){var s=Array.from(g.querySelectorAll('.gsfaq-item')).some(function(i){return i.style.display!=='none'});g.style.display=s?'block':'none'});}
</script>
@endsection
