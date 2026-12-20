@php
    // Yeni dizayn: slider (karusel) əvəzinə statik fon şəkli + minimalist "pill" axtarış paneli.
    // FORMA seçimləri KÖHNƏSİ ilə eynidir — theme1-in öz booking-form komponenti
    // (tab-lar: Санаторий/Отель/Трансферы, autocomplete "Курорт, СПА Отель, Диагноз",
    // "Заезд, Выезд" tarix aralığı, "Поиск" düyməsi). Yalnız GÖRÜNÜŞ dəyişir:
    // hamısı tək, yığcam, yuvarlaq ağ pill-in içində; tab-lar isə fon üstündə üzən
    // minimalist pill-düymələr kimidir.
    $home1_hero_section = getContent('theme1_slider.content', true);
    $translatedSlides = getTranslatedSlides($home1_hero_section, 'slides');
    $hero_bg = count($translatedSlides) > 0 ? ($translatedSlides[0]['background_image'] ?? null) : null;

@endphp

@if ($home1_hero_section)
    <!-- tg-hero-static-area-start -->
    {{-- Fon: real sanatoriya fotosu (Ensana Sairme) + firuzəyi örtük, mətn oxunaqlı qalsın --}}
    <div class="tg-hero-static tg-hero-static--photo p-relative">
        <div class="tg-hero-static-overlay"></div>

        @php $hero_ru = app()->getLocale() === 'ru'; @endphp
        <div class="hero-headline hero-text-block p-relative z-index-1">
            {{-- Rəqib nümunəsi (07.12.2026): bron addımları başlığın üstündə, oxunaqlı --}}
            <ol class="hero-steps" aria-label="{{ $hero_ru ? 'Этапы бронирования' : 'Booking steps' }}">
                @foreach (($hero_ru ? ['Поиск', 'Выбор санатория', 'Выбор номера', 'Бронирование'] : ['Search', 'Choose a sanatorium', 'Choose a room', 'Booking']) as $stepLabel)
                    <li class="hero-steps__item{{ $loop->first ? ' is-active' : '' }}"@if ($loop->first) aria-current="step"@endif>
                        <span class="hero-steps__num">{{ $loop->iteration }}</span>
                        <span class="hero-steps__label">{{ $stepLabel }}</span>
                    </li>
                @endforeach
            </ol>
            {{-- 20.12.2026: Georgia is the main direction — Georgian resorts first --}}
            <h1 class="hero-title">{{ $hero_ru ? 'Санатории Грузии и Азербайджана — оплата при заселении' : 'Sanatoriums of Georgia and Azerbaijan — pay at check-in' }}</h1>
            <p class="hero-subtitle">{{ $hero_ru ? 'Боржоми · Цхалтубо · Саирме · Нафталан' : 'Borjomi · Tskaltubo · Sairme · Naftalan' }}<span class="hero-subtitle__more"> — {{ $hero_ru ? 'бесплатный подбор и бронирование без предоплаты' : 'free help choosing and booking without prepayment' }}</span></p>
            {{-- Mobil (≤767px): şərtlər qısa çiplər kimi başlığın altında, ilk ekranda görünsün;
                 formanın altında olanda üzən WhatsApp və alt menyu ilə üst-üstə düşürdü (QA #2059) --}}
            <ul class="hero-trust hero-trust--mobile" aria-label="{{ $hero_ru ? 'Условия бронирования' : 'Booking terms' }}">
                <li>✓ {{ $hero_ru ? 'Самые низкие цены' : 'Lowest prices' }}</li>
                <li>✓ <a href="{{ url('/bez-predoplaty') }}">{{ $hero_ru ? 'Без предоплаты*' : 'No prepayment*' }}</a></li>
                <li>✓ {{ $hero_ru ? 'Ответ за 15 минут' : 'Reply in 15 min' }}</li>
                <li>✓ {{ $hero_ru ? \Illuminate\Support\Str::ucfirst(company_fact('cancellation_short')) : 'Free cancellation 7–14 days before arrival' }}</li>
            </ul>
        </div>

        {{-- Axtarış forması (bütün seçimlər) — minimalist pill görünüşündə --}}
        <div class="tg-hero-static-form p-relative z-index-1">
            @include('theme::components.booking-form')
        </div>
        <a class="hero-georgia-link p-relative z-index-1" href="{{ localize_front_url(georgiaHubUrl()) }}">{{ $hero_ru ? 'Все санатории Грузии' : 'All sanatoriums in Georgia' }} <span aria-hidden="true">→</span></a>

        {{-- Rəqib analizi (29.11.2026): şərtlər axtarışın yanında açıq görünsün --}}
        <ul class="hero-trust hero-trust--desktop p-relative z-index-1" aria-label="{{ $hero_ru ? 'Условия бронирования' : 'Booking terms' }}">
            <li>✓ {{ $hero_ru ? 'Самые низкие цены — без наценок' : 'Lowest prices, no mark-ups' }}</li>
            <li>✓ <a href="{{ url('/bez-predoplaty') }}">{{ $hero_ru ? \Illuminate\Support\Str::ucfirst(company_fact('prepayment_policy')) : 'No prepayment, no card needed' }}*</a></li>
            <li>✓ {{ $hero_ru ? \Illuminate\Support\Str::ucfirst(company_fact('cancellation_short')) : 'Free cancellation 7–14 days before arrival' }}</li>
            <li>✓ {{ $hero_ru ? 'Ответ консультанта за 15 минут' : 'Consultant replies within 15 minutes' }}</li>
        </ul>
        {{-- Audit 06.12.2026: «без предоплаты» — with its condition, not as an absolute promise --}}
        <p class="hero-terms-note p-relative z-index-1">{{ $hero_ru
            ? '* Для подтверждённых бронирований. В высокий сезон или при заезде от 21 дня санаторий может попросить данные карты как гарантию — деньги не списываются.'
            : '* For confirmed bookings. In high season or for stays of 21+ nights the sanatorium may ask for card details as a guarantee — nothing is charged.' }}
            <a href="{{ url('/bez-predoplaty') }}">{{ $hero_ru ? 'Условия оплаты и отмены' : 'Payment and cancellation terms' }} →</a></p>
    </div>
    <!-- tg-hero-static-area-end -->
@endif

@push('style_section')
{{-- Hero fon şəkli CSS-dədir: brauzer onu gec tapır. Preload ilə dərhal yüklənsin (LCP). --}}
<link rel="preload" as="image" href="{{ asset('frontend/assets/img/hero/hero-sairme-800.webp') }}" media="(max-width: 767px)" fetchpriority="high">
<link rel="preload" as="image" href="{{ asset('frontend/assets/img/hero/hero-sairme-1200.webp') }}" media="(min-width: 768px)" fetchpriority="high">
<style>
    /* ============================================================
       STATİK HERO (slider əvəzinə)
       ============================================================ */
    .tg-hero-static {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 680px;     /* hero sahəsi kiçilməsin — aşağıdakı bölmələr yuxarı qalxmasın */
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        background: linear-gradient(135deg, #1a9e87 0%, #2ec4a9 50%, #17b09a 100%) !important;
        padding-top: 120px;    /* mətnlər yuxarı (header-ə yaxın) */
        padding-bottom: 137px;  /* hero hündürlüyü əvvəlki kimi qalsın */
        overflow: visible;
    }
    .tg-hero-static-form { width: 100%; }
    .tg-hero-static .hero-headline { text-align: center; color: #fff; margin: 0 auto; max-width: 1140px; width: 100%; padding: 16px 16px 28px 16px; }
    .hero-badge { display: inline-block; background: rgba(255,255,255,0.15); border: 1px solid rgba(255,255,255,0.3); color: #fff; font-size: 13px; padding: 6px 16px; border-radius: 20px; margin-bottom: 16px; letter-spacing: 0.5px; }
    .tg-hero-static .hero-title { display: block; font-size: 36px !important; font-weight: 800; line-height: 1.25; margin-bottom: 14px; color: #ffffff; text-shadow: 0 2px 10px rgba(0,0,0,0.18); }
    .tg-hero-static .hero-subtitle { display: block; font-size: 17px; font-weight: 700; line-height: 1.6; color: #ffffff; margin-bottom: 0; text-shadow: 0 1px 6px rgba(0,0,0,0.15); }
    .hero-trust { display: flex; gap: 24px; justify-content: center; flex-wrap: wrap; }
    .tg-hero-static .hero-georgia-link { display: inline-flex; align-items: center; gap: 6px; margin: 14px auto 0; padding: 8px 18px; border-radius: 999px; background: rgba(255,255,255,0.16); border: 1px solid rgba(255,255,255,0.45); color: #fff; font-size: 15px; font-weight: 700; text-decoration: none; transition: background .2s ease; }
    .tg-hero-static .hero-georgia-link:hover, .tg-hero-static .hero-georgia-link:focus-visible { background: rgba(255,255,255,0.28); color: #fff; }
    .hero-trust span { font-size: 14px; color: rgba(255,255,255,0.9); font-weight: 500; }
    @media (max-width: 768px) {
        .tg-hero-static .hero-title { font-size: 24px !important; }
        .tg-hero-static .hero-subtitle { font-size: 15px; }
        .tg-hero-static .hero-headline { padding: 36px 16px 20px 16px; }
        .hero-trust { gap: 12px; }
    }
    @media (max-width: 480px) {
        .tg-hero-static .hero-title { font-size: 22px !important; }
        .hero-trust span { font-size: 12px; }
    }
    .tg-hero-static-overlay {
        position: absolute;
        inset: 0;
        background: transparent;
        z-index: 1;
    }
    .tg-hero-static .z-index-1 { z-index: 2; }
    .tg-hero-static .tg-hero-title,
    .tg-hero-static .tg-hero-subtitle,
    .tg-hero-static .tg-hero-price-wrap p { color: #fff; }
    /* Üstdəki mətn daha kiçik, az yer tutsun; panel yuxarı qalxsın */
    .tg-hero-static .tg-hero-title { font-size: 42px !important; line-height: 1.15; margin-bottom: 6px; }
    .tg-hero-static .tg-hero-subtitle { font-size: 15px; }
    .tg-hero-static-price { margin-top: 6px; margin-bottom: 16px; }

    /* ============================================================
       KÖHNƏ FORMANI MİNİMALİST PILL-Ə ÇEVİR
       ============================================================ */

    /* Ağ kart / kölgə / padding — hamısını sil (yanlardakı ağ boşluqlar getsin) */
    .tg-hero-static .tg-booking-form-area { padding-bottom: 0 !important; }
    .tg-hero-static .tg-booking-form-space { margin-top: 0 !important; z-index: 5 !important; }
    .tg-hero-static .tg-booking-form-wrap {
        background: transparent !important;
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
    }

    /* ---- Tab-lar: fon üstündə üzən minimalist pill-düymələr ---- */
    .tg-hero-static .tg-booking-form-tabs {
        border-bottom: none !important;
        background: transparent !important;
        margin-bottom: 16px !important;
        padding: 0 !important;
    }
    .tg-hero-static .tg-booking-form-tabs .nav-tab {
        justify-content: center;
        gap: 8px;
    }
    .tg-hero-static .tg-booking-form-tabs .nav-links {
        padding: 8px 20px !important;
        border-radius: 30px;
        background: rgba(255, 255, 255, 0.14);
        border: 1px solid rgba(255, 255, 255, 0.35);
        color: #fff !important;
        font-weight: 500;
        font-size: 14px;
        transition: all .25s ease;
    }
    .tg-hero-static .tg-booking-form-tabs .nav-links:hover {
        background: rgba(255, 255, 255, 0.28);
    }
    .tg-hero-static .tg-booking-form-tabs .nav-links.active {
        background: #fff;
        color: var(--tg-theme-primary) !important;
        border-color: #fff;
    }
    .tg-hero-static .tg-booking-form-tabs .nav-links .borders { display: none !important; }
    .tg-hero-static .tg-booking-form-tabs .nav-links .icon { margin-right: 6px; }

    /* ---- Axtarış sahələri: tək ağ pill ---- */
    .tg-hero-static .tg-booking-form-item {
        background: #fff;
        border-radius: 55px;
        padding: 6px 8px 6px 10px;
        box-shadow: 0 14px 40px rgba(0, 0, 0, 0.22);
        max-width: 1040px;
        margin: 0 auto;
    }
    .tg-hero-static .tg-booking-form-input-group {
        flex-wrap: nowrap !important;
        align-items: center !important;
        justify-content: flex-start !important;
        margin: 0 !important;
    }

    /* Hər sahə — sərhədsiz, şəffaf, ayırıcı ilə */
    .tg-hero-static .tg-booking-form-parent-inner {
        margin: 0 !important;
        padding: 6px 24px;
        flex: 1 1 auto;
        min-width: 0;
        max-width: none !important;
    }
    .tg-hero-static .tg-autocomplete-parent { flex: 1.5 1 0; }
    .tg-hero-static .tg-daterange-parent {
        flex: 1 1 0;
        /* ayırıcı xətt silindi — sərhədsiz görünüş */
    }
    .tg-hero-static .tg-autocomplete-field,
    .tg-hero-static .tg-autocomplete-field:hover,
    .tg-hero-static .tg-autocomplete-field:focus-within,
    .tg-hero-static .tg-date-field,
    .tg-hero-static .tg-date-field:hover,
    .tg-hero-static .tg-date-field:focus-within,
    .tg-hero-static .tg-booking-form-parent-inner input,
    .tg-hero-static .tg-autocomplete-input,
    .tg-hero-static .daterange-picker,
    .tg-hero-static .single-date-picker {
        border: none !important;
        outline: none !important;
        box-shadow: none !important;
        background: transparent !important;
    }
    .tg-hero-static .tg-autocomplete-input,
    .tg-hero-static .daterange-picker,
    .tg-hero-static .single-date-picker {
        height: 30px !important;
        padding: 0 25px 0 0 !important;
        font-size: 15px;
    }
    .tg-hero-static .tg-date-icon { right: 0; }
    .tg-hero-static .tg-autocomplete-arrow { right: 0; }
    .tg-hero-static .tg-booking-form-title {
        font-size: 13px;
        color: #6b7280;
        margin-bottom: 1px !important;
    }

    /* ---- "Поиск" düyməsi: bənövşəyi yuvarlaq ---- */
    .tg-hero-static .tg-booking-form-search-btn {
        margin: 0 !important;
        flex: 0 0 auto;
    }
    .tg-hero-static .bk-search-button {
        background: var(--tg-theme-primary) !important;
        border-radius: 50px !important;
        padding: 16px 34px !important;
        font-size: 15px;
        white-space: nowrap;
    }

    /* Autocomplete dropdown pill-in altında düzgün yerləşsin */
    .tg-hero-static .tg-autocomplete-dropdown { top: calc(100% + 12px); }

    /* ============================================================
       RESPONSIVE
       ============================================================ */
    @media (max-width: 991px) {
        .tg-hero-static { min-height: 580px; padding-top: 130px; padding-bottom: 50px; }
    }
    @media (max-width: 767px) {
        .tg-hero-static { min-height: auto; }
        .tg-hero-static .tg-booking-form-item {
            border-radius: 22px;
            padding: 14px;
        }
        .tg-hero-static .tg-booking-form-input-group { flex-wrap: wrap !important; }
        .tg-hero-static .tg-booking-form-parent-inner {
            flex: 1 1 100% !important;
            padding: 12px 14px;
            border-left: none !important;
            border-bottom: 1px solid #eee;
        }
        .tg-hero-static .tg-daterange-parent { border-left: none !important; }
        .tg-hero-static .tg-booking-form-search-btn {
            flex: 1 1 100%;
            padding: 12px 14px 0 !important;
        }
        .tg-hero-static .bk-search-button { width: 100%; }
    }
    @media (max-width: 575px) {
        .tg-hero-static { padding-top: 120px; }
        .tg-hero-static .tg-hero-title { font-size: 28px !important; }
        .tg-hero-static .tg-booking-form-tabs .nav-links {
            padding: 7px 16px !important;
            font-size: 13px;
        }
    }
    /* ---- Real foto fon + firuzəyi örtük (brend rəngi qalır, mətn oxunur) ---- */
    .tg-hero-static.tg-hero-static--photo {
        background:
            linear-gradient(180deg, rgba(8, 72, 64, .78) 0%, rgba(17, 128, 110, .62) 55%, rgba(10, 90, 78, .80) 100%),
            url('{{ asset('frontend/assets/img/hero/hero-sairme-1200.webp') }}') center 40% / cover no-repeat,
            #1a9e87 !important;
    }
    @media (max-width: 767px) {
        .tg-hero-static.tg-hero-static--photo {
            background:
                linear-gradient(180deg, rgba(8, 72, 64, .80) 0%, rgba(17, 128, 110, .66) 60%, rgba(10, 90, 78, .82) 100%),
                url('{{ asset('frontend/assets/img/hero/hero-sairme-800.webp') }}') center / cover no-repeat,
                #1a9e87 !important;
        }
        /* Mobil: qısa alt başlıq, forma ilk ekrana qalxsın */
        .tg-hero-static .hero-subtitle__more { display: none; }
        .tg-hero-static .hero-headline { padding: 20px 16px 16px 16px; }
        .tg-hero-static .hero-title { margin-bottom: 8px; }
    }
    @media (max-width: 575px) {
        .tg-hero-static { padding-top: 104px; padding-bottom: 36px; }
    }
    /* Şərtlər sətri (axtarış formasının altında) */
    .tg-hero-static .hero-trust { list-style: none; display: flex; flex-wrap: wrap; justify-content: center; gap: 8px 24px; margin: 20px auto 0; padding: 0 16px; max-width: 960px; }
    .tg-hero-static .hero-trust li { color: #fff; font-size: 15px; font-weight: 600; line-height: 1.4; text-shadow: 0 1px 4px rgba(0,0,0,.25); }
    .tg-hero-static .hero-trust--mobile { display: none; }
    .tg-hero-static .hero-trust a { color: inherit; text-decoration: underline dotted; text-underline-offset: 3px; }
    .tg-hero-static .hero-terms-note { max-width: 760px; margin: 10px auto 0; padding: 0 16px 18px; text-align: center; color: rgba(255,255,255,.88); font-size: 12.5px; line-height: 1.45; text-shadow: 0 1px 4px rgba(0,0,0,.25); }
    .tg-hero-static .hero-terms-note a { color: #fff; font-weight: 600; text-decoration: underline; white-space: nowrap; }
    @media (max-width: 767px) { .tg-hero-static .hero-terms-note { font-size: 11.5px; padding-bottom: 14px; } }
    @media (max-width: 767px) {
        .tg-hero-static .hero-trust--desktop { display: none; }
        .tg-hero-static .hero-trust--mobile { display: flex; gap: 4px 14px; margin: 10px auto 0; padding: 0; max-width: 360px; }
        .tg-hero-static .hero-trust--mobile li { font-size: 13px; line-height: 1.35; }
        .tg-hero-static .hero-headline { padding-top: 20px; padding-bottom: 16px; }
    }
    /* Bron addımları (başlığın üstündə) */
    .tg-hero-static .hero-steps { list-style: none; display: flex; align-items: center; justify-content: center; gap: 0; margin: 0 auto 26px; padding: 0; max-width: 980px; }
    .tg-hero-static .hero-steps__item { display: flex; align-items: center; gap: 10px; flex: 1 1 0; min-width: 0; color: rgba(255,255,255,.82); font-size: 16px; font-weight: 600; line-height: 1.2; text-shadow: 0 1px 4px rgba(0,0,0,.3); white-space: nowrap; }
    .tg-hero-static .hero-steps__item:last-child { flex: 0 0 auto; }
    .tg-hero-static .hero-steps__item:not(:last-child)::after { content: ""; flex: 1 1 auto; min-width: 24px; height: 2px; margin: 0 14px 0 4px; background: rgba(255,255,255,.45); border-radius: 2px; }
    .tg-hero-static .hero-steps__num { flex: 0 0 auto; display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%; background: rgba(255,255,255,.16); border: 2px solid rgba(255,255,255,.7); color: #fff; font-size: 15px; font-weight: 700; text-shadow: none; }
    .tg-hero-static .hero-steps__item.is-active { color: #fff; }
    .tg-hero-static .hero-steps__item.is-active .hero-steps__num { background: #fff; border-color: #fff; color: #11806e; }
    @media (max-width: 991px) {
        .tg-hero-static .hero-steps__item { font-size: 14px; gap: 8px; }
        .tg-hero-static .hero-steps__item:not(:last-child)::after { margin: 0 10px 0 2px; min-width: 14px; }
    }
    @media (max-width: 767px) {
        .tg-hero-static .hero-steps { margin-bottom: 14px; align-items: flex-start; }
        .tg-hero-static .hero-steps__item { flex-direction: column; gap: 5px; font-size: 11.5px; white-space: normal; text-align: center; position: relative; flex: 1 1 0; }
        .tg-hero-static .hero-steps__item:last-child { flex: 1 1 0; }
        .tg-hero-static .hero-steps__item:not(:last-child)::after { position: absolute; top: 13px; left: calc(50% + 18px); right: calc(-50% + 18px); min-width: 0; margin: 0; height: 1.5px; }
        .tg-hero-static .hero-steps__num { width: 28px; height: 28px; font-size: 13px; }
    }
    /* Dar ekranda tab-lar bir sırada qalsın (2 sıra forma ilə şərtləri aşağı itələyirdi) */
    @media (max-width: 400px) {
        .tg-hero-static .tg-booking-form-tabs .nav-tab { gap: 6px; }
        .tg-hero-static .tg-booking-form-tabs .nav-links { padding: 6px 11px !important; }
        .tg-hero-static .tg-booking-form-tabs .nav-links .icon { margin-right: 4px; }
    }
    /* ---- Mobil (rəqib analizi 02.12.2026): tab-lar + sahələr tək ağ kartın içində.
       Tab-lar seqment düymələr (ikon üstdə), hər sahə ayrıca çərçivəli qutu, böyük "Поиск" ---- */
@media (max-width: 767px) {
    .tg-hero-static .tg-booking-form-wrap {
        background: #fff !important;
        border-radius: 22px !important;
        padding: 10px 12px 14px !important;
        box-shadow: 0 16px 40px rgba(0, 0, 0, .25) !important;
        margin: 0 4px;
    }
    .tg-hero-static .tg-booking-form-tabs { margin-bottom: 12px !important; }
    .tg-hero-static .tg-booking-form-tabs .nav-tab {
        display: flex; flex-wrap: nowrap; gap: 4px !important;
        background: #f2f3f8; border-radius: 16px; padding: 4px;
    }
    .tg-hero-static .tg-booking-form-tabs .nav-links {
        flex: 1 1 0; min-width: 0;
        display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px;
        padding: 9px 4px !important;
        border-radius: 12px; border: 0 !important;
        background: transparent;
        color: #4b5563 !important;
        font-size: 13px !important; font-weight: 600; line-height: 1.2;
    }
    .tg-hero-static .tg-booking-form-tabs .nav-links:hover { background: rgba(0,0,0,.04); }
    .tg-hero-static .tg-booking-form-tabs .nav-links.active {
        background: var(--tg-theme-primary) !important;
        color: #fff !important;
        box-shadow: 0 4px 12px rgba(80, 20, 220, .28);
    }
    .tg-hero-static .tg-booking-form-tabs .nav-links .icon { margin: 0 !important; font-size: 18px; line-height: 1; display: flex; height: 20px; align-items: center; }
    .tg-hero-static .tg-booking-form-tabs .nav-links .icon img { width: 22px; height: auto; opacity: .75; }
    .tg-hero-static .tg-booking-form-tabs .nav-links.active .icon img { filter: brightness(0) invert(1); opacity: 1; }

    .tg-hero-static .tg-booking-form-item {
        background: transparent; box-shadow: none !important; padding: 0 !important; border-radius: 0 !important;
    }
    .tg-hero-static .tg-booking-form-parent-inner {
        border: 1px solid #e2e5ee !important;
        border-radius: 14px;
        padding: 10px 14px !important;
        margin: 0 0 10px !important;
        background: #fff;
        transition: border-color .2s ease, box-shadow .2s ease;
    }
    .tg-hero-static .tg-booking-form-parent-inner:focus-within {
        border-color: var(--tg-theme-primary) !important;
        box-shadow: 0 0 0 3px rgba(80, 20, 220, .12);
    }
    .tg-hero-static .tg-booking-form-title { font-size: 12.5px; }
    .tg-hero-static .tg-booking-form-search-btn { padding: 2px 0 0 !important; }
    .tg-hero-static .bk-search-button {
        border-radius: 14px !important;
        min-height: 52px;
        padding: 14px 20px !important;
        font-size: 16px !important;
        font-weight: 700;
        box-shadow: 0 8px 20px rgba(80, 20, 220, .30);
    }
}
@media (max-width: 400px) {
    .tg-hero-static .tg-booking-form-tabs .nav-links { padding: 8px 2px !important; font-size: 12.5px !important; }
}
/* ---- 06.12.2026: Axtarış kartı (sanatoriy.com nümunəsi): pill əvəzinə geniş ağ kart, 2 sıra sahə + enli düymə ---- */
.tg-hero-static .tg-booking-form-item { background: transparent !important; box-shadow: none !important; padding: 0 !important; border-radius: 0 !important; max-width: 1100px; }
.tg-hero-static .tg-booking-form-wrap { max-width: 1100px; margin: 0 auto; }
.gsrch-card { background: #fff; border-radius: 22px; box-shadow: 0 18px 48px rgba(0, 0, 0, .22); padding: 28px 32px 32px; text-align: left; }
.gsrch-grid { display: grid; gap: 16px 20px; margin-bottom: 18px; }
.gsrch-grid--3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
.gsrch-grid--4 { grid-template-columns: repeat(4, minmax(0, 1fr)); }
.gsrch-field { display: block; margin: 0; min-width: 0; cursor: pointer; }
.gsrch-label { display: block; font-size: 15px; font-weight: 700; color: #1f2937; margin: 0 0 8px; line-height: 20px; }
.gsrch-control { position: relative; display: block; }
.gsrch-ico { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: #1a9e87; pointer-events: none; z-index: 1; }
.gsrch-form .gsrch-select,
.gsrch-form .gsrch-input { display: block; width: 100% !important; height: 60px !important; margin: 0 !important; padding: 0 44px 0 50px !important; border: 1.5px solid #e2e6ec !important; border-radius: 14px !important; background-color: #fff !important; box-shadow: none !important; color: #111827 !important; font-size: 17px !important; font-weight: 600; line-height: 1.2; outline: none; text-overflow: ellipsis; white-space: nowrap; overflow: hidden; transition: border-color .2s ease, box-shadow .2s ease; }
.gsrch-form .gsrch-select { -webkit-appearance: none; appearance: none; cursor: pointer; background-image: url("data:image/svg+xml,%3Csvg width='12' height='8' viewBox='0 0 12 8' fill='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M1 1.5L6 6.5L11 1.5' stroke='%236b7280' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E") !important; background-repeat: no-repeat !important; background-position: right 18px center !important; }
.gsrch-form .gsrch-input { cursor: pointer; padding-right: 16px !important; }
.gsrch-form .gsrch-input::placeholder { color: #9ca3af; font-weight: 500; opacity: 1; }
.gsrch-form .gsrch-select:hover, .gsrch-form .gsrch-input:hover { border-color: #c5ccd6 !important; }
.gsrch-form .gsrch-select:focus, .gsrch-form .gsrch-input:focus, .gsrch-form .gsrch-input.active { border-color: #1a9e87 !important; box-shadow: 0 0 0 3px rgba(26, 158, 135, .15) !important; }
.gsrch-submit { display: flex; align-items: center; justify-content: center; gap: 12px; width: 100%; height: 64px; margin-top: 6px; border: 0; border-radius: 14px; background: linear-gradient(135deg, #1a9e87, #2ec4a9); color: #fff; font-size: 18px; font-weight: 800; letter-spacing: .6px; text-transform: uppercase; cursor: pointer; box-shadow: 0 10px 24px rgba(26, 158, 135, .35); transition: transform .15s ease, box-shadow .2s ease, filter .2s ease; }
.gsrch-submit:hover { filter: brightness(1.05); box-shadow: 0 12px 28px rgba(26, 158, 135, .45); }
.gsrch-submit:active { transform: translateY(1px); }
@media (max-width: 991px) {
    .gsrch-card { padding: 22px 20px 24px; }
    .gsrch-grid--4 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 767px) {
    .tg-hero-static .tg-booking-form-wrap .gsrch-card { padding: 4px 0 0; box-shadow: none; border-radius: 0; }
    .gsrch-grid { gap: 12px; margin-bottom: 12px; }
    /* Mobil: Страна + Регион bir sırada, Санаторий enli; tarixlər və qonaqlar 2 sütun — forma qısa qalsın */
    .gsrch-grid--3, .gsrch-grid--4 { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .gsrch-grid--3 > .gsrch-field:last-child { grid-column: 1 / -1; }
    .gsrch-label { font-size: 12.5px; margin-bottom: 5px; line-height: 16px; }
    .gsrch-ico { left: 12px; }
    .gsrch-form .gsrch-select, .gsrch-form .gsrch-input { height: 50px !important; font-size: 16px !important; padding: 0 30px 0 40px !important; }
    .gsrch-form .gsrch-select { background-position: right 12px center !important; }
    .gsrch-form .gsrch-input { padding-right: 10px !important; }
    .gsrch-submit { height: 56px; font-size: 16px; }
}
@media (prefers-reduced-motion: reduce) { .gsrch-submit, .gsrch-form .gsrch-select, .gsrch-form .gsrch-input { transition: none; } }
    /* Laptop screens (short browser window at 100% zoom): keep the search button on the first screen */
    @media (min-width: 1200px) and (max-height: 820px) {
        .tg-hero-static { padding-top: 96px; }
        .tg-hero-static .hero-headline { padding-top: 8px; padding-bottom: 18px; }
        .tg-hero-static .hero-steps { margin-bottom: 16px; }
        .tg-hero-static .hero-title { font-size: 32px !important; margin-bottom: 8px; }
    }
    @media (min-width: 1200px) and (max-height: 700px) {
        .tg-hero-static .hero-steps { display: none; }
    }
</style>
@endpush

@push('js_section')
<script>
    // Mobil: Tawk çat düyməsi axtarış formasının ("Поиск") üstünə düşməsin —
    // forma ekrandaykən gizlət, aşağı sürüşdürəndə yenidən göstər.
    (function () {
        var form = document.querySelector('.tg-hero-static-form');
        if (!form || !('IntersectionObserver' in window)) return;
        var mq = window.matchMedia('(max-width: 767px)');
        var formVisible = true;
        function apply() {
            var api = window.Tawk_API;
            if (!api || typeof api.hideWidget !== 'function') return;
            if (mq.matches && formVisible) { api.hideWidget(); } else { api.showWidget(); }
        }
        new IntersectionObserver(function (entries) {
            formVisible = entries[0].isIntersecting;
            apply();
        }, { threshold: 0.15 }).observe(form);
        window.Tawk_API = window.Tawk_API || {};
        var prevOnLoad = window.Tawk_API.onLoad;
        window.Tawk_API.onLoad = function () { if (typeof prevOnLoad === 'function') prevOnLoad(); apply(); };
        if (mq.addEventListener) mq.addEventListener('change', apply);
    })();
</script>
@endpush
