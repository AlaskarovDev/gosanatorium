@extends('layout_inner_page')

@section('title')
    <title>{{ $seo_setting->seo_title }}</title>
    <meta name="title" content="{{ $seo_setting->seo_title }}">
    <meta name="description" content="{!! strip_tags(clean(company_text($seo_setting->seo_description))) !!}">
@endsection

@section('front-content')


{{-- HERO --}}
<div class="ab-hero">
  <div class="ab-hero__inner">
    <h1 class="ab-hero__title">О нас</h1>
    <p class="ab-hero__sub">GoSanatorium — бесплатный сервис подбора санаториев для жителей СНГ</p>
  </div>
</div>

{{-- INTRO: who we are + numbers --}}
@include('partials.page_crumbs', ['crumbs' => \App\Support\Breadcrumbs::page('О нас')])
<div class="ab-mid">
  <div class="ab-intro">
    <div class="ab-intro__text">
      <span class="ab-tag">Кто мы</span>
      <h2 class="ab-center__title">Помогаем найти правильный санаторий</h2>
      <p class="ab-center__text">GoSanatorium появился в {{ company_facts()->foundedYear() }} году после того, как наши основатели сами прошли лечение в Нафталане. Мы увидели, как сложно людям без медицинских знаний выбрать подходящий санаторий — и решили это изменить.</p>
      <p class="ab-center__text">Сегодня мы помогаем клиентам из России, Казахстана, Узбекистана и других стран СНГ находить санаторий под их диагноз — бесплатно и с поддержкой на каждом шагу.</p>
    </div>
    <div class="ab-stats">
      <div class="ab-stat"><span class="ab-stat__n">{{ company_fact('partners_count') }}</span><span class="ab-stat__l">санаториев</span></div>
      <div class="ab-stat"><span class="ab-stat__n">{{ company_facts()->experienceText() }}</span><span class="ab-stat__l">на рынке</span></div>
      <div class="ab-stat"><span class="ab-stat__n">{{ company_fact('reviews_count') }}</span><span class="ab-stat__l">отзывов</span></div>
    </div>
  </div>

  {{-- WHAT YOU GET --}}
  <div class="ab-grid">
      <div class="ab-box">
        <div class="ab-box__icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div>
        <h3 class="ab-box__title">{{ company_fact('working_hours_text') }}</h3>
        <p class="ab-box__text">На связи до, во время и после поездки. Ответим за 15 минут в любое время.</p>
      </div>
      <div class="ab-box">
        <div class="ab-box__icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3v6a4 4 0 0 0 8 0V3"/><path d="M10 13v2a5 5 0 0 0 10 0v-2"/><circle cx="20" cy="11" r="2"/></svg></div>
        <h3 class="ab-box__title">Врач бесплатно</h3>
        <p class="ab-box__text">Консультирующий врач подбирает санаторий точно под ваш диагноз.</p>
      </div>
      <div class="ab-box">
        <div class="ab-box__icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg></div>
        <h3 class="ab-box__title">Без предоплаты</h3>
        <p class="ab-box__text">Бронируете бесплатно — платите только по прибытии в санаторий.</p>
      </div>
      <div class="ab-box">
        <div class="ab-box__icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg></div>
        <h3 class="ab-box__title">Страны</h3>
        <p class="ab-box__text">Работаем с Россией, Казахстаном, Узбекистаном, Беларусью и другими странами СНГ.</p>
      </div>
      <div class="ab-box">
        <div class="ab-box__icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></div>
        <h3 class="ab-box__title">Наши курорты</h3>
        <p class="ab-box__text">Нафталан (Азербайджан), Боржоми, Цхалтубо, Саирме (Грузия).</p>
      </div>
      <div class="ab-box">
        <div class="ab-box__icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 16V11l2-5h10l2 5v5"/><path d="M3 16h18v3H3z"/><circle cx="7.5" cy="16" r="1.5"/><circle cx="16.5" cy="16" r="1.5"/><path d="M5 11h14"/></svg></div>
        <h3 class="ab-box__title">Трансфер</h3>
        <p class="ab-box__text">Организуем трансфер от аэропорта до санатория — удобно и без хлопот.</p>
      </div>
  </div>
</div>

{{-- CTA --}}
<div class="ab-cta">
  <div class="ab-cta__wrap">
    <h2 class="ab-cta__title">Готовы подобрать санаторий под ваш диагноз?</h2>
    <p class="ab-cta__sub">Ответим в течение 15 минут — бесплатно.</p>
    <a href="{{ company_fact('whatsapp_url') }}?text=Здравствуйте!%20Хочу%20забронировать%20санаторий." class="ab-cta__btn" target="_blank" rel="noopener">Написать в WhatsApp</a>
  </div>
</div>

@endsection
