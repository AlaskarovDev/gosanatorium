@extends('layout_inner_page')

@section('title')
    <title>{{ $seo_setting->seo_title }}</title>
    <meta name="title" content="{{ $seo_setting->seo_title }}">
    <meta name="description" content="{!! strip_tags(clean(company_text($seo_setting->seo_description))) !!}">
@endsection

@section('front-content')


{{-- HERO --}}
<div class="ct-hero">
  <div class="ct-hero__inner">
    <h1 class="ct-hero__title">Свяжитесь с нами</h1>
    <p class="ct-hero__sub">Бесплатно подберём санаторий под ваш диагноз — ответим за 15 минут</p>
  </div>
</div>

{{-- CONTACT CHANNELS --}}
@include('partials.page_crumbs', ['crumbs' => \App\Support\Breadcrumbs::page('Контакты')])
<div class="ct-channels">
  <div class="ct-channels__wrap">
    <div class="ct-card">
      <div class="ct-card__icon ct-card__icon--wa"><svg viewBox="0 0 24 24" width="28" height="28" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.39-1.47-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.07c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.22 1.36.19 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35zM12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.31l-.34-.2-3.57.94.95-3.48-.22-.36a9.43 9.43 0 0 1 8-14.43 9.4 9.4 0 0 1 9.43 9.43 9.44 9.44 0 0 1-9.44 9.41zm8.03-17.45A11.27 11.27 0 0 0 12.05.72 11.33 11.33 0 0 0 2.24 17.7L.64 23.5l5.94-1.56a11.3 11.3 0 0 0 5.46 1.39h.01A11.33 11.33 0 0 0 23.38 12c0-3.03-1.18-5.87-3.3-8z"/></svg></div>
      <h3 class="ct-card__title">WhatsApp</h3>
      <p class="ct-card__text">Напишите нам — ответим сразу</p>
      <a href="{{ company_fact('whatsapp_url') }}?text=Здравствуйте!%20Хочу%20подобрать%20санаторий." class="ct-card__btn ct-card__btn--green" target="_blank" rel="noopener">Написать</a>
    </div>
    <div class="ct-card">
      <div class="ct-card__icon ct-card__icon--tg"><svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor" aria-hidden="true"><path d="M21.94 4.3 18.7 19.6c-.24 1.08-.88 1.35-1.79.84l-4.94-3.64-2.38 2.29c-.26.26-.48.48-.99.48l.35-5.02 9.14-8.26c.4-.35-.09-.55-.62-.2L6.17 13.2l-4.86-1.52c-1.06-.33-1.08-1.06.22-1.57L20.5 2.8c.88-.33 1.65.2 1.44 1.5z"/></svg></div>
      <h3 class="ct-card__title">Telegram</h3>
      <p class="ct-card__text">Удобно писать из любой страны</p>
      <a href="{{ company_fact('telegram_url') }}" class="ct-card__btn ct-card__btn--blue" target="_blank" rel="noopener">Написать</a>
    </div>
    <div class="ct-card">
      <div class="ct-card__icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg></div>
      <h3 class="ct-card__title">Баку (Азербайджан)</h3>
      <p class="ct-card__text">{{ company_fact('phone_main') }}</p>
      <a href="tel:{{ company_fact('phone_main_tel') }}" class="ct-card__btn ct-card__btn--teal">Позвонить</a>
    </div>
    <div class="ct-card">
      <div class="ct-card__icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg></div>
      <h3 class="ct-card__title">Тбилиси (Грузия)</h3>
      <p class="ct-card__text">{{ company_fact('phone_second') }}</p>
      <a href="tel:{{ company_fact('phone_second_tel') }}" class="ct-card__btn ct-card__btn--teal">Позвонить</a>
    </div>
  </div>
</div>

{{-- CONSULTANT --}}
<div class="ct-consultant">
  <div class="ct-consultant__wrap">
    <div class="ct-consultant__avatar"><svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3v6a4 4 0 0 0 8 0V3"/><path d="M10 13v2a5 5 0 0 0 10 0v-2"/><circle cx="20" cy="11" r="2"/></svg></div>
    <div class="ct-consultant__text">
      <p class="ct-consultant__name">Специалист GoSanatorium</p>
      <p class="ct-consultant__desc">Подберём санаторий под ваш диагноз бесплатно. {{ company_fact('working_hours_text') }} — перезвоним и проконсультируем.</p>
    </div>
    <a href="{{ company_fact('whatsapp_url') }}?text=Здравствуйте!%20Хочу%20получить%20консультацию." class="ct-consultant__btn" target="_blank" rel="noopener">Получить консультацию</a>
  </div>
</div>

{{-- OFFICES + MAP --}}
<div class="ct-offices">
  <div class="ct-offices__wrap">
    <div class="ct-offices__info">
      <h2 class="ct-offices__title">Наши офисы</h2>
      <div class="ct-office">
        <div class="ct-office__flag"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></div>
        <div>
          <h4 class="ct-office__city">Баку, Азербайджан</h4>
          <p class="ct-office__detail">{{ company_fact('legal_name') }}</p>
          <p class="ct-office__detail"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg> <a href="tel:{{ company_fact('phone_main_tel') }}">{{ company_fact('phone_main') }}</a></p>
          <p class="ct-office__detail"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg> {{ company_fact('working_hours_text') }}</p>
        </div>
      </div>
      <div class="ct-office ct-office--mt">
        <div class="ct-office__flag"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></div>
        <div>
          <h4 class="ct-office__city">Тбилиси, Грузия</h4>
          <p class="ct-office__detail">{{ company_fact('legal_name') }}</p>
          <p class="ct-office__detail"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg> <a href="tel:{{ company_fact('phone_second_tel') }}">{{ company_fact('phone_second') }}</a></p>
          <p class="ct-office__detail"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg> {{ company_fact('working_hours_text') }}</p>
        </div>
      </div>
      <div class="ct-social">
        <p class="ct-social__label">Мы в мессенджерах:</p>
        <a href="{{ company_fact('whatsapp_url') }}" class="ct-social__link" target="_blank" rel="noopener">WhatsApp</a>
        <a href="{{ company_fact('telegram_url') }}" class="ct-social__link" target="_blank" rel="noopener">Telegram</a>
      </div>
    </div>
    <div class="ct-offices__map">
      <iframe
        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d97244.96!2d49.7529!3d40.4093!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x40307d6bd67d0f5d%3A0x43aed59ba4f5c77c!2sBaku%2C%20Azerbaijan!5e0!3m2!1sen!2s!4v1"
        width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"
        referrerpolicy="no-referrer-when-downgrade" title="GoSanatorium Baku office map">
      </iframe>
    </div>
  </div>
</div>

{{-- FORM --}}
<div class="ct-form-section">
  <div class="ct-form-section__wrap">
    <div class="ct-form-section__text">
      <h2 class="ct-form-section__title">Оставьте заявку</h2>
      <p class="ct-form-section__sub">Укажите ваш диагноз или пожелания — мы подберём подходящий санаторий и свяжемся с вами в течение 15 минут.</p>
      <ul class="ct-form-section__list">
        <li><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>Бесплатная консультация</li>
        <li><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>Без предоплаты</li>
        <li><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>Ответим за 15 минут</li>
        <li><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"/></svg>{{ company_fact('working_hours_text') }}</li>
      </ul>
    </div>
    <div class="ct-form ct-form--lead">
      @include('components.front.lead-form', ['lfType' => 'contact', 'lfId' => 'contact-lead', 'lfButton' => 'Отправить заявку →'])
    </div>
  </div>
</div>

{{-- WHATSAPP CTA --}}
<div class="ct-cta">
  <div class="ct-cta__wrap">
    <h2 class="ct-cta__title">Предпочитаете WhatsApp?</h2>
    <p class="ct-cta__sub">Напишите нам прямо сейчас — подберём санаторий бесплатно</p>
    <a href="{{ company_fact('whatsapp_url') }}?text=Здравствуйте!%20Хочу%20подобрать%20санаторий." class="ct-cta__btn" target="_blank" rel="noopener">Написать в WhatsApp</a>
  </div>
</div>

@endsection


