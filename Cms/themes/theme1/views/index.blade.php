@extends('theme::layouts.app')
@section('title')
    <title>{{ $seo_setting->seo_title }}</title>
    <meta name="title" content="{{ $seo_setting->seo_title }}">
    <meta name="description" content="Бронируйте санатории Нафталана и Грузии онлайн. Лечение опорно-двигательного аппарата, кожных заболеваний, нервной системы. Бронирование без предоплаты, оплата при заселении. Бесплатный подбор санатория под диагноз.">
@endsection
@section('front-content')
    {{-- hero (statik fon + içində axtarış forması, theme3 üslubu) --}}
    {{-- köhnə slider-ə qayıtmaq üçün: @include('theme::components.slider') + @include('theme::components.booking-form') --}}
    @include('theme::components.hero-search')

    @include('components.features')
    @include('theme::components.statistics')

    {{-- package section --}}
    @include('theme::components.package')

    {{-- ready-made collections (quick filters) --}}
    @include('components.home-collections-section')

    {{-- booking steps (how it works) --}}
    @include('components.home-steps-section')

    {{-- excursions section --}}
    @include('components.home-excursions-section')

    {{-- consultant card --}}
    @include('components.home-consultant-card')

@include('components.room-booking-popup')

    {{-- diseases section --}}
    @include('components.diseases-section')

    {{-- Consultation section --}}
    @include('components.home-consultation-section')

    {{-- why choose section (hidden) --}}
    {{-- @include('theme::components.why-choose') --}}

    {{-- destination section --}}
    @include('theme::components.destination')

    {{-- banner section (video + arrow box) — hidden on request --}}
    {{-- @include('theme::components.banner') --}}

    {{-- banner two section (Начните Путь К Здоровью) — hidden on request --}}
    {{-- @include('theme::components.banner-two') --}}

    {{-- testimonial section --}}
    @include('theme::components.testimonial')
    {{-- Task 26: «Нас оценивают» --}}
    @include('partials.rated_by')

    {{-- blog section --}}
    @include('theme::components.blog')

    {{-- FAQ section --}}
    @include('components.faq-section')

    {{-- Akcii section --}}
    @include('components.home-akcii-section')

    {{-- Currency converter moved to the footer (partials.footer-currency) --}}

    {{-- Interactive sanatorium map --}}
    @include('components.home-map-section')

    {{-- Why choose us --}}
    @include('components.home-why-section')

    {{-- Sticky side navigation --}}
<style>
.gssticky-nav{position:fixed!important;right:16px!important;top:calc(50% - 40px)!important;transform:translateY(-50%)!important;z-index:99999!important;display:flex!important;flex-direction:column!important;gap:6px!important;background:#fff!important;border-radius:12px!important;box-shadow:0 4px 24px rgba(0,0,0,0.12)!important;padding:10px 8px!important;max-height:calc(100vh - 200px)!important;overflow-y:auto!important;scrollbar-width:none!important}
.gssticky-nav::-webkit-scrollbar{display:none}
.gssticky-item{display:flex!important;flex-direction:column!important;align-items:center!important;gap:4px!important;cursor:pointer!important;padding:8px 6px!important;border-radius:8px!important;text-decoration:none!important;transition:background 0.2s!important;width:72px!important}
.gssticky-item:hover{background:#f0faf8!important}
.gssticky-item.active{background:linear-gradient(135deg,#1a9e87,#2ec4a9)!important}
.gssticky-icon{width:28px!important;height:28px!important;border-radius:50%!important;background:linear-gradient(135deg,#1a9e87,#2ec4a9)!important;display:flex!important;align-items:center!important;justify-content:center!important;flex-shrink:0!important}
.gssticky-item.active .gssticky-icon{background:rgba(255,255,255,0.25)!important}
.gssticky-icon svg{width:15px!important;height:15px!important;fill:#fff!important}
.gssticky-label{font-size:11px!important;color:#222!important;text-align:center!important;line-height:1.3!important;font-weight:600!important}
.gssticky-item:hover .gssticky-label{color:#1a9e87!important}
.gssticky-item.active .gssticky-label{color:#fff!important}
@media(max-height:760px){.gssticky-nav{gap:2px!important}.gssticky-item{padding:4px 6px!important;gap:2px!important}}
@media(max-width:768px){.gssticky-nav{display:none!important}}
/* Aydın panel: ikon + həmişə görünən ad; hero (axtarış) görünəndə gizli ki, header-i örtməsin */
.gssticky-nav{right:8px!important;padding:8px 6px!important;gap:4px!important;border:1px solid #d5e9e4!important;box-shadow:0 6px 24px rgba(15,61,54,.16)!important;opacity:0;visibility:hidden;transition:opacity .25s ease,visibility .25s ease}
.gssticky-nav.is-shown{opacity:1;visibility:visible}
.gssticky-item{width:78px!important;padding:7px 3px!important;gap:5px!important}
.gssticky-item:hover{background:#e6f4f1!important}
.gssticky-icon{width:34px!important;height:34px!important;background:#0f5f54!important}
.gssticky-icon svg{width:17px!important;height:17px!important}
.gssticky-label{font-size:12px!important;font-weight:700!important;color:#0f3d36!important;line-height:1.25!important}
.gssticky-item:hover .gssticky-label{color:#0f5f54!important}
.gssticky-item.active{background:#0f5f54!important}
.gssticky-item.active .gssticky-icon{background:rgba(255,255,255,.2)!important}
.gssticky-item.active .gssticky-label{color:#fff!important}
.gssticky-item:focus-visible{outline:2px solid #0f5f54!important;outline-offset:1px}
@media(max-height:1000px){.gssticky-nav{gap:1px!important;padding:6px!important}.gssticky-item{padding:4px 3px!important;gap:3px!important}.gssticky-icon{width:28px!important;height:28px!important}.gssticky-icon svg{width:15px!important;height:15px!important}.gssticky-label{font-size:11px!important}}
@media(max-height:820px){.gssticky-item{padding:3px!important;gap:2px!important}.gssticky-icon{width:24px!important;height:24px!important}.gssticky-icon svg{width:13px!important;height:13px!important}.gssticky-label{font-size:10.5px!important;line-height:1.15!important}}
@media (prefers-reduced-motion:reduce){.gssticky-nav,.gssticky-label{transition:none}}
</style>

<nav class="gssticky-nav" id="gssticky-nav">

  <a href="#ekskursii" class="gssticky-item" onclick="gsScrollTo('ekskursii');return false;">
    <div class="gssticky-icon">
      <svg viewBox="0 0 24 24"><path d="M5 8h3l1.5-2h5L16 8h3c1.1 0 2 .9 2 2v8c0 1.1-.9 2-2 2H5c-1.1 0-2-.9-2-2v-8c0-1.1.9-2 2-2zm7 10c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0-2c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2z"/></svg>
    </div>
    <span class="gssticky-label">Экскурсии</span>
  </a>

  <a href="#section-consultant" class="gssticky-item" onclick="gsScrollTo('section-consultant');return false;">
    <div class="gssticky-icon">
      <svg viewBox="0 0 24 24"><path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/></svg>
    </div>
    <span class="gssticky-label">Консультант</span>
  </a>

  <a href="#section-diseases" class="gssticky-item" onclick="gsScrollTo('section-diseases');return false;">
    <div class="gssticky-icon">
      <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27A6.471 6.471 0 0 0 16 9.5 6.5 6.5 0 1 0 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
    </div>
    <span class="gssticky-label">По болезни</span>
  </a>

  <a href="#section-doctor" class="gssticky-item" onclick="gsScrollTo('section-doctor');return false;">
    <div class="gssticky-icon">
      <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z"/></svg>
    </div>
    <span class="gssticky-label">Врач бесплатно</span>
  </a>

  <a href="#section-directions" class="gssticky-item" onclick="gsScrollTo('section-directions');return false;">
    <div class="gssticky-icon">
      <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
    </div>
    <span class="gssticky-label">Направления</span>
  </a>

  <a href="#section-reviews" class="gssticky-item" onclick="gsScrollTo('section-reviews');return false;">
    <div class="gssticky-icon">
      <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-4.6 12.2L12 12.4l-3.4 1.8.65-3.8-2.75-2.7 3.8-.55L12 3.7l1.7 3.45 3.8.55-2.75 2.7.65 3.8z"/></svg>
    </div>
    <span class="gssticky-label">Отзывы</span>
  </a>

  <a href="#section-map" class="gssticky-item" onclick="gsScrollTo('section-map');return false;">
    <div class="gssticky-icon">
      <svg viewBox="0 0 24 24"><path d="M20.5 3l-.16.03L15 5.1 9 3 3.36 4.9c-.21.07-.36.25-.36.48V20.5c0 .28.22.5.5.5l.16-.03L9 18.9l6 2.1 5.64-1.9c.21-.07.36-.25.36-.48V3.5c0-.28-.22-.5-.5-.5zM15 19l-6-2.11V5l6 2.11V19z"/></svg>
    </div>
    <span class="gssticky-label">Карта</span>
  </a>

  <a href="#section-faq" class="gssticky-item" onclick="gsScrollTo('section-faq');return false;">
    <div class="gssticky-icon">
      <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 17h-2v-2h2v2zm2.07-7.75l-.9.92C13.45 12.9 13 13.5 13 15h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H8c0-2.21 1.79-4 4-4s4 1.79 4 4c0 .88-.36 1.68-.93 2.25z"/></svg>
    </div>
    <span class="gssticky-label">FAQ</span>
  </a>

  <a href="#section-why" class="gssticky-item" onclick="gsScrollTo('section-why');return false;">
    <div class="gssticky-icon">
      <svg viewBox="0 0 24 24"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16l-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/></svg>
    </div>
    <span class="gssticky-label">Почему мы</span>
  </a>

  <a href="#section-akcii" class="gssticky-item" onclick="gsScrollTo('section-akcii');return false;">
    <div class="gssticky-icon">
      <svg viewBox="0 0 24 24"><path d="M21.41 11.58l-9-9C12.05 2.22 11.55 2 11 2H4c-1.1 0-2 .9-2 2v7c0 .55.22 1.05.59 1.42l9 9c.36.36.86.58 1.41.58.55 0 1.05-.22 1.41-.59l7-7c.37-.36.59-.86.59-1.41 0-.55-.23-1.06-.59-1.42zM5.5 7C4.67 7 4 6.33 4 5.5S4.67 4 5.5 4 7 4.67 7 5.5 6.33 7 5.5 7z"/></svg>
    </div>
    <span class="gssticky-label">Акции</span>
  </a>

</nav>

<script>
function gsScrollTo(id){
  var el=document.getElementById(id);
  if(el){el.scrollIntoView({behavior:'smooth',block:'start'});}
}
(function(){
  var items=document.querySelectorAll('.gssticky-item');
  var sections=['ekskursii', 'section-consultant', 'section-diseases', 'section-doctor', 'section-directions', 'section-reviews', 'section-faq', 'section-akcii', 'section-map', 'section-why'];
  var nav=document.getElementById('gssticky-nav'),hero=document.querySelector('.tg-hero-static');
  function shown(){var lim=hero?hero.getBoundingClientRect().bottom:400;nav&&nav.classList.toggle('is-shown',lim<80);}
  shown();
  window.addEventListener('scroll',function(){
    shown();
    var current='';
    sections.forEach(function(id){
      var el=document.getElementById(id);
      if(el&&el.getBoundingClientRect().top<=200)current=id;
    });
    items.forEach(function(item){
      var href=(item.getAttribute('href')||'').replace('#','');
      if(href)item.classList.toggle('active',href===current);
    });
  });
})();
</script>

@endsection
