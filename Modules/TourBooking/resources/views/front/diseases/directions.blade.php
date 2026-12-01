@extends('layout_inner_page')

@php
    $isRu = (request()->attributes->get('display_lang') ?: app()->getLocale()) === 'ru';
    $pageTitle = $isRu ? 'Направления лечения' : 'Treatment directions';

    // Short card texts used when the direction has no description in the admin panel (or only a placeholder).
    $fallbackTexts = [
        'sustavy'       => ['Артрит, артроз, остеохондроз: бальнеотерапия, грязелечение, физиотерапия и ЛФК.', 'Arthritis, arthrosis, osteochondrosis: balneotherapy, mud therapy, physiotherapy and exercise therapy.'],
        'kozha'         => ['Псориаз, экзема, дерматит: лечебные ванны, аппликации и уход за кожей.', 'Psoriasis, eczema, dermatitis: therapeutic baths, applications and skin care.'],
        'nevrologiya'   => ['Невриты, радикулит, последствия травм: массаж, физиотерапия и восстановление.', 'Neuritis, radiculitis, after-injury care: massage, physiotherapy and recovery.'],
        'ginekologiya'  => ['Хронические воспаления и женское здоровье: курсы под наблюдением гинеколога.', 'Chronic inflammation and women\'s health: programmes supervised by a gynaecologist.'],
        'urologiya'     => ['Простатит и урологические заболевания: процедуры и консультации уролога.', 'Prostatitis and urological conditions: procedures and urologist consultations.'],
        'zhkt'          => ['Желудок, кишечник, печень: минеральная вода, диетическое питание, процедуры.', 'Stomach, bowel, liver: mineral water, diet meals and procedures.'],
        'diabet'        => ['Диабет и обмен веществ: питание, контроль показателей, активный режим.', 'Diabetes and metabolism: meals, health checks and an active routine.'],
        'kardio'        => ['Гипертония и сердце: щадящие процедуры, прогулки и контроль давления.', 'Hypertension and heart: gentle procedures, walks and blood pressure checks.'],
        'lor'           => ['Синусит, тонзиллит, фарингит: ингаляции и процедуры для горла и носа.', 'Sinusitis, tonsillitis, pharyngitis: inhalations and nose and throat procedures.'],
        'dyhanie'       => ['Астма, бронхит: горный и лесной воздух, ингаляции, соляные комнаты.', 'Asthma, bronchitis: mountain and forest air, inhalations, salt rooms.'],
        'pochki'        => ['Почки и мочевыводящие пути: питьевые курсы минеральной воды и процедуры.', 'Kidneys and urinary tract: mineral water drinking courses and procedures.'],
        'allergiya'     => ['Аллергия: чистый воздух, щадящие процедуры и укрепление иммунитета.', 'Allergy: clean air, gentle procedures and immune support.'],
        'oftalmologiya' => ['Зрение: процедуры для глаз и консультации офтальмолога.', 'Eyesight: eye procedures and ophthalmologist consultations.'],
    ];

    $heroImage = asset('images/diseases/dyhanie.jpg') . '?v=' . \Modules\TourBooking\App\Models\Disease::COVER_VERSION;
    $directionCount = $diseases->count();
@endphp

@section('title')
    <title>{{ $isRu ? 'Направления лечения в санаториях Азербайджана и Грузии' : 'Treatment directions in sanatoriums of Azerbaijan and Georgia' }}</title>
    <meta name="title" content="{{ $pageTitle }}">
    <meta name="description" content="{{ $isRu ? 'Направления лечения: суставы, кожа, неврология, гинекология, урология, ЖКТ, диабет и другие. Выберите направление и подберите санаторий.' : 'Treatment directions: joints, skin, neurology, gynecology, urology, digestive system, diabetes and more. Choose a direction and find a sanatorium.' }}">
@endsection

@push('style_section')
    <style>
        .nd-hero { position: relative; padding: 190px 0 70px; color: #fff; text-align: center; background: #0f2a2a center/cover no-repeat; isolation: isolate; }
        .nd-hero::before { content: ""; position: absolute; inset: 0; z-index: -1; background: linear-gradient(180deg, rgba(10,25,40,.72) 0%, rgba(10,40,45,.78) 55%, rgba(10,40,45,.92) 100%); }
        .nd-hero .tg-breadcrumb { margin-bottom: 16px; font-size: 14px; color: rgba(255,255,255,.65); }
        .nd-hero .tg-breadcrumb a { color: rgba(255,255,255,.9); }
        .nd-hero h1 { color: #fff; font-size: 44px; line-height: 1.15; margin: 0 0 14px; letter-spacing: -.01em; text-wrap: balance; }
        .nd-hero p { color: rgba(255,255,255,.88); max-width: 640px; margin: 0 auto; font-size: 17px; line-height: 1.55; text-wrap: pretty; }
        .nd-stats { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin: 26px 0 0; padding: 0; list-style: none; }
        .nd-stats li { display: inline-flex; align-items: center; gap: 8px; padding: 9px 16px; border-radius: 999px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22); backdrop-filter: blur(6px); font-size: 14px; color: #fff; }
        .nd-stats b { font-size: 16px; font-variant-numeric: tabular-nums; }
        .nd-stats i { color: #5eead4; }
        .nd-search { position: relative; max-width: 460px; margin: 28px auto 0; }
        .nd-search input { width: 100%; height: 52px; padding: 0 18px 0 48px; border-radius: 14px; border: 0; background: #fff; color: #1a2540; font-size: 16px; box-shadow: 0 10px 30px rgba(0,0,0,.25); }
        .nd-search input:focus { outline: 3px solid rgba(26,158,135,.55); outline-offset: 2px; }
        .nd-search i { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }

        .nd-section { padding: 48px 0 80px; background: #f4f7f9; }
        .nd-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; max-width: 1160px; margin: 0 auto; padding: 0 16px; }
        .nd-card { position: relative; display: flex; flex-direction: column; background: #fff; border-radius: 18px; overflow: hidden; text-decoration: none; color: inherit; box-shadow: 0 1px 2px rgba(16,24,40,.06), 0 0 0 1px rgba(16,24,40,.06); transition: box-shadow .25s ease, transform .25s ease; }
        .nd-card:hover, .nd-card:focus-visible { transform: translateY(-4px); box-shadow: 0 18px 40px rgba(16,24,40,.14), 0 0 0 1px rgba(26,158,135,.35); }
        .nd-card:focus-visible { outline: 3px solid #1a9e87; outline-offset: 3px; }
        .nd-img { position: relative; aspect-ratio: 16 / 10; overflow: hidden; background: #dbe7ea; }
        .nd-img img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .5s ease; }
        .nd-card:hover .nd-img img { transform: scale(1.05); }
        .nd-img::after { content: ""; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0) 55%, rgba(0,0,0,.35) 100%); pointer-events: none; }
        .nd-badge { position: absolute; left: 14px; bottom: 14px; z-index: 1; display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px; background: rgba(255,255,255,.95); color: #1a2540; font-size: 13px; font-weight: 600; font-variant-numeric: tabular-nums; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
        .nd-badge i { color: #1a9e87; }
        .nd-body { display: flex; flex-direction: column; flex: 1; padding: 20px 22px 22px; }
        .nd-name { font-size: 19px; font-weight: 700; color: #1a2540; line-height: 1.3; margin: 0 0 8px; text-wrap: balance; }
        .nd-text { font-size: 14.5px; color: #5b6b7f; line-height: 1.55; margin: 0 0 18px; }
        .nd-cta { margin-top: auto; display: inline-flex; align-items: center; gap: 8px; font-size: 15px; font-weight: 600; color: #1a9e87; }
        .nd-cta span { display: inline-grid; place-items: center; width: 30px; height: 30px; border-radius: 50%; background: #e6f6f3; transition: background .25s ease, color .25s ease, transform .25s ease; }
        .nd-card:hover .nd-cta span { background: #1a9e87; color: #fff; transform: translateX(3px); }
        .nd-empty { display: none; max-width: 1160px; margin: 0 auto; padding: 30px 16px; text-align: center; color: #5b6b7f; font-size: 16px; }

        .nd-help { max-width: 1128px; margin: 48px auto 0; padding: 32px 36px; border-radius: 20px; background: linear-gradient(120deg, #0f766e 0%, #1a9e87 100%); color: #fff; display: flex; align-items: center; justify-content: space-between; gap: 24px; }
        .nd-help h2 { color: #fff; font-size: 24px; margin: 0 0 6px; }
        .nd-help p { margin: 0; color: rgba(255,255,255,.9); font-size: 15.5px; line-height: 1.5; max-width: 560px; }
        .nd-help a { flex-shrink: 0; display: inline-flex; align-items: center; gap: 8px; padding: 14px 24px; border-radius: 12px; background: #fff; color: #0f766e; font-weight: 700; font-size: 15px; text-decoration: none; transition: transform .2s ease, box-shadow .2s ease; }
        .nd-help a:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(0,0,0,.18); }
        .nd-section .gs-med-disclaimer { max-width: 1128px; margin-left: auto; margin-right: auto; }

        @media (max-width: 1023px) { .nd-grid { grid-template-columns: repeat(2, 1fr); gap: 20px; } }
        @media (max-width: 767px) {
            .nd-hero { padding: 135px 0 44px; }
            .nd-hero h1 { font-size: 30px; }
            .nd-hero p { font-size: 15.5px; }
            .nd-stats li { padding: 7px 12px; font-size: 13px; }
            .nd-section { padding: 28px 0 60px; }
            .nd-grid { grid-template-columns: 1fr; gap: 16px; }
            .nd-help { margin: 32px 16px 0; padding: 24px 22px; flex-direction: column; align-items: flex-start; }
            .nd-help h2 { font-size: 21px; }
            .nd-help a { width: 100%; justify-content: center; }
        }
        @media (prefers-reduced-motion: reduce) {
            .nd-card, .nd-img img, .nd-cta span, .nd-help a { transition: none; }
            .nd-card:hover, .nd-card:hover .nd-img img, .nd-card:hover .nd-cta span { transform: none; }
        }
    </style>
@endpush

@section('front-content')
    <section class="nd-hero" style="background-image: url('{{ $heroImage }}');">
        <div class="container">
            <div class="tg-breadcrumb">
                <a href="{{ route('home') }}">{{ $isRu ? 'Главная' : __('translate.Home') }}</a>
                <span> / {{ $pageTitle }}</span>
            </div>
            <h1>{{ $pageTitle }}</h1>
            <p>{{ $isRu ? 'Выберите, что хотите вылечить, и мы покажем санатории Азербайджана и Грузии с подходящими программами.' : 'Choose what you want to treat and we will show sanatoriums in Azerbaijan and Georgia with suitable programmes.' }}</p>
            <ul class="nd-stats">
                <li><i class="fa-solid fa-notes-medical" aria-hidden="true"></i><b>{{ $directionCount }}</b> {{ $isRu ? trans_choice('направление|направления|направлений', $directionCount, [], 'ru') : ($directionCount === 1 ? 'direction' : 'directions') }}</li>
                @if ($sanatoriumTotal > 0)
                    <li><i class="fa-solid fa-hotel" aria-hidden="true"></i><b>{{ $sanatoriumTotal }}</b> {{ $isRu ? trans_choice('санаторий|санатория|санаториев', $sanatoriumTotal, [], 'ru') : ($sanatoriumTotal === 1 ? 'sanatorium' : 'sanatoriums') }}</li>
                @endif
                <li><i class="fa-solid fa-location-dot" aria-hidden="true"></i>{{ $isRu ? 'Азербайджан и Грузия' : 'Azerbaijan and Georgia' }}</li>
            </ul>
            @if ($directionCount > 6)
                <div class="nd-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="ndFilter" autocomplete="off"
                           placeholder="{{ $isRu ? 'Найти направление, например «суставы»' : 'Find a direction, e.g. «joints»' }}"
                           aria-label="{{ $isRu ? 'Найти направление лечения' : 'Find a treatment direction' }}">
                </div>
            @endif
        </div>
    </section>

    <section class="nd-section">
        <div class="nd-grid" id="ndGrid">
            @foreach ($diseases as $disease)
                @php
                    $count = (int) $disease->active_sanatoriums_count;
                    $text = trim(strip_tags((string) $disease->description));
                    if (mb_strlen($text) < 25) {
                        $text = $fallbackTexts[$disease->slug][$isRu ? 0 : 1] ?? '';
                    }
                @endphp
                <a href="{{ localize_front_url('/sanatoriyi?disease=' . $disease->slug) }}" class="nd-card" data-name="{{ mb_strtolower($disease->name . ' ' . $text) }}">
                    <div class="nd-img">
                        <img src="{{ $disease->image_url }}" alt="{{ $disease->name }}" loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}" width="960" height="600">
                        @if ($count > 0)
                            <span class="nd-badge"><i class="fa-solid fa-hotel" aria-hidden="true"></i>{{ $count }} {{ $isRu ? trans_choice('санаторий|санатория|санаториев', $count, [], 'ru') : ($count === 1 ? 'sanatorium' : 'sanatoriums') }}</span>
                        @endif
                    </div>
                    <div class="nd-body">
                        <h2 class="nd-name">{{ $disease->name }}</h2>
                        @if ($text !== '')
                            <p class="nd-text">{{ \Illuminate\Support\Str::words($text, 22, '…') }}</p>
                        @endif
                        <span class="nd-cta">{{ $isRu ? 'Подобрать санаторий' : 'Find a sanatorium' }} <span aria-hidden="true">→</span></span>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="nd-empty" id="ndEmpty">{{ $isRu ? 'Ничего не найдено. Попробуйте другое слово или спросите нашего врача.' : 'Nothing found. Try another word or ask our doctor.' }}</div>

        <div class="nd-help">
            <div>
                <h2>{{ $isRu ? 'Не знаете, какое направление выбрать?' : 'Not sure which direction to choose?' }}</h2>
                <p>{{ $isRu ? 'Расскажите о диагнозе, и врач-консультант подскажет подходящий санаторий и программу лечения.' : 'Tell us about your diagnosis and our consultant doctor will suggest a suitable sanatorium and treatment programme.' }}</p>
            </div>
            <a href="{{ localize_front_url('/konsultaciya-vracha') }}">
                <i class="fa-solid fa-user-doctor" aria-hidden="true"></i>{{ $isRu ? 'Консультация врача' : 'Doctor consultation' }}
            </a>
        </div>

        <div class="container">
            @include('partials.medical_disclaimer')
        </div>
    </section>
@endsection

@push('js_section')
    <script>
        (function () {
            var input = document.getElementById('ndFilter');
            if (!input) return;
            var cards = document.querySelectorAll('#ndGrid .nd-card');
            var empty = document.getElementById('ndEmpty');
            input.addEventListener('input', function () {
                var q = input.value.trim().toLowerCase();
                var shown = 0;
                cards.forEach(function (c) {
                    var ok = q === '' || c.getAttribute('data-name').indexOf(q) !== -1;
                    c.style.display = ok ? '' : 'none';
                    if (ok) shown++;
                });
                empty.style.display = shown ? 'none' : 'block';
            });
        })();
    </script>
@endpush
