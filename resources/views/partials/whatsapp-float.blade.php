<!-- WhatsApp Floating Button -->
@include('partials.callback-modal')
<style>
.wa-float-btn{position:fixed;bottom:20px;right:24px;z-index:9999;display:flex;align-items:center;gap:10px;background:#25D366;color:#fff !important;text-decoration:none !important;font-size:15px;font-weight:700;padding:14px 20px 14px 16px;border-radius:50px;box-shadow:0 4px 20px rgba(37,211,102,.45);transition:transform .2s,box-shadow .2s}
.wa-float-btn:hover{transform:translateY(-3px);box-shadow:0 8px 28px rgba(37,211,102,.55)}
@media (max-width:768px){.wa-float-label{display:none}.wa-float-btn{padding:14px;border-radius:50%;bottom:90px;right:16px}}
/* Telegram sits right above WhatsApp; it shares .wa-float-btn so every "hide the floating button" rule hides both */
.wa-float-btn.tg-float-btn{bottom:86px;background:#229ED9;box-shadow:0 4px 20px rgba(34,158,217,.45)}
.wa-float-btn.tg-float-btn:hover{box-shadow:0 8px 28px rgba(34,158,217,.55)}
@media (max-width:768px){.wa-float-btn.tg-float-btn{bottom:134px !important}}
/* Sanatorium page (phones/tablets): the sticky booking bar already has WhatsApp, so Telegram floats right above that WhatsApp icon */
@media (max-width:991px){
  body.gs-has-stickybook .wa-float-btn.tg-float-btn{display:flex !important;bottom:calc(76px + env(safe-area-inset-bottom)) !important;right:12px !important;padding:11px !important;border-radius:50% !important}
  body.gs-has-stickybook .wa-float-btn.tg-float-btn svg{width:24px;height:24px}
  body.gs-has-stickybook .wa-float-btn.tg-float-btn .wa-float-label{display:none}
  body.gs-has-stickybook:has(.gs-stickybook.is-hidden) .wa-float-btn.tg-float-btn,
  body.gs-has-stickybook:has(.cookie_consent_modal:not(.d-none)) .wa-float-btn.tg-float-btn{display:none !important}
}
/* the scroll-to-top button moves above the Telegram button */
.scroll__top.scroll-to-target{bottom:156px !important}
@media (max-width:768px){.scroll__top.scroll-to-target{bottom:192px !important}}
</style>
<a href="{{ company_fact('telegram_url') }}" class="wa-float-btn tg-float-btn" target="_blank" rel="noopener" aria-label="Telegram">
  <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
    <path d="M21.94 4.3a1.5 1.5 0 0 0-2.04-1.1L2.9 9.86c-1.16.46-1.15 2.1.02 2.53l4.17 1.55 1.6 5.15c.2.66 1.03.87 1.52.38l2.33-2.3 4.43 3.27c.62.46 1.5.12 1.66-.63L21.94 4.3zM9.6 14.1l-.47 3.06-1.04-3.36 9.6-6.06-8.09 6.36z"/>
  </svg>
  <span class="wa-float-label">Telegram</span>
</a>
<a href="https://wa.me/994519158894?text=%D0%97%D0%B4%D1%80%D0%B0%D0%B2%D1%81%D1%82%D0%B2%D1%83%D0%B9%D1%82%D0%B5!%20%D0%A5%D0%BE%D1%87%D1%83%20%D0%B7%D0%B0%D0%B1%D1%80%D0%BE%D0%BD%D0%B8%D1%80%D0%BE%D0%B2%D0%B0%D1%82%D1%8C%20%D1%81%D0%B0%D0%BD%D0%B0%D1%82%D0%BE%D1%80%D0%B8%D0%B9."
   class="wa-float-btn" target="_blank" rel="noopener" aria-label="WhatsApp">
  <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor">
    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
    <path d="M12 0C5.373 0 0 5.373 0 12c0 2.123.554 4.117 1.528 5.845L.057 23.25a.75.75 0 00.916.932l5.655-1.479A11.952 11.952 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 22c-1.907 0-3.7-.523-5.233-1.432l-.374-.223-3.875 1.013 1.032-3.77-.244-.389A9.96 9.96 0 012 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10z"/>
  </svg>
  <span class="wa-float-label">Забронировать</span>
</a>
<script>
// Phones: while the home search form is on screen, the floating WhatsApp / chat buttons step aside so they do not cover "Search"
(function () {
  if (!('IntersectionObserver' in window)) return;
  function init() {
    var form = document.querySelector('.tg-hero-static .tg-booking-form-wrap');
    if (!form) return;
    var root = document.documentElement;
    new IntersectionObserver(function (entries) {
      root.classList.toggle('gs-over-search', entries[0].isIntersecting && window.innerWidth <= 575);
    }).observe(form);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
</script>
