@push('style_section')
<style>
.gx{--gx-ink:#0f172a;--gx-text:#334155;--gx-muted:#64748b;--gx-line:#e2e8f0;--gx-brand:#1a9e87;--gx-brand-d:#137a68;--gx-sand:#f6f3ee;color:var(--gx-text)}
.gx *{box-sizing:border-box}
.gx h1,.gx h2,.gx h3{text-transform:none;letter-spacing:-.01em;color:var(--gx-ink)}
.gx-wrap{max-width:1200px;margin:0 auto;padding:0 20px}

/* hero */
.gx-hero{position:relative;min-height:560px;display:flex;align-items:flex-end;color:#fff;overflow:hidden;background:#0f172a}
.gx-hero__img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transform:scale(1.02)}
.gx-hero::after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(15,23,42,.55) 0%,rgba(15,23,42,.1) 70%),linear-gradient(180deg,rgba(15,23,42,.2) 0%,rgba(15,23,42,.4) 45%,rgba(15,23,42,.9) 100%)}
.gx-hero__in{position:relative;z-index:1;width:100%;padding:150px 0 56px}
.gx-eyebrow{display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#a7f3d0;margin:0 0 14px}
.gx-hero h1{color:#fff;font-size:clamp(32px,5vw,58px);line-height:1.08;font-weight:800;margin:0 0 16px;max-width:820px}
.gx-hero__sub{font-size:clamp(16px,1.6vw,20px);line-height:1.6;max-width:640px;margin:0 0 26px;color:rgba(255,255,255,.88)}
.gx-chips{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 28px;padding:0;list-style:none}
.gx-chips li{display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border-radius:999px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.22);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);font-size:14px;font-weight:600;color:#fff}
.gx-btns{display:flex;flex-wrap:wrap;gap:12px}
.gx-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:52px;padding:0 26px;border-radius:12px;font-weight:700;font-size:16px;border:0;cursor:pointer;transition:transform .15s ease,background-color .15s ease,box-shadow .15s ease;text-decoration:none}
.gx-btn:active{transform:scale(.97)}
.gx-btn--main{background:var(--gx-brand);color:#fff;box-shadow:0 8px 24px rgba(26,158,135,.35)}
.gx-btn--main:hover{background:var(--gx-brand-d);color:#fff}
.gx-btn--glass{background:rgba(255,255,255,.14);color:#fff;border:1px solid rgba(255,255,255,.35)}
.gx-btn--glass:hover{background:rgba(255,255,255,.24);color:#fff}
.gx-btn--wa{background:#25d366;color:#fff}
.gx-btn--wa:hover{background:#1ebe5b;color:#fff}
.gx-crumbs{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 18px;padding:0;list-style:none;font-size:14px;color:rgba(255,255,255,.75)}
.gx-crumbs li+li::before{content:"/";margin-right:6px;opacity:.6}
.gx-crumbs a{color:#fff;text-decoration:none}
.gx-crumbs a:hover{text-decoration:underline}

/* sections */
.gx-sec{padding:72px 0}
.gx-sec--sand{background:var(--gx-sand)}
.gx-sec__head{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px;margin:0 0 30px}
.gx-sec__head h2{font-size:clamp(26px,3vw,38px);line-height:1.15;font-weight:800;margin:0 0 8px}
.gx-sec__head p{margin:0;color:var(--gx-muted);font-size:17px;max-width:620px}

/* filter */
.gx-tabs{display:inline-flex;gap:4px;padding:4px;border-radius:14px;background:#eef2f6}
.gx-tab{border:0;background:transparent;padding:10px 18px;border-radius:10px;font-weight:700;font-size:15px;color:var(--gx-muted);cursor:pointer;transition:background-color .15s ease,color .15s ease}
.gx-tab[aria-pressed=true]{background:#fff;color:var(--gx-ink);box-shadow:0 1px 3px rgba(15,23,42,.12)}

/* cards */
.gx-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:24px}
.gx-card{position:relative;display:flex;flex-direction:column;background:#fff;border-radius:20px;overflow:hidden;box-shadow:0 1px 2px rgba(15,23,42,.06),0 8px 24px rgba(15,23,42,.06);transition:transform .25s ease,box-shadow .25s ease;color:inherit;text-decoration:none}
.gx-card:hover{transform:translateY(-4px);box-shadow:0 2px 4px rgba(15,23,42,.06),0 18px 40px rgba(15,23,42,.12);color:inherit}
.gx-card[hidden]{display:none}
.gx-card__media{position:relative;aspect-ratio:3/2;overflow:hidden;background:#e2e8f0}
.gx-card__media img{width:100%;height:100%;object-fit:cover;transition:transform .5s ease}
.gx-card:hover .gx-card__media img{transform:scale(1.05)}
.gx-badge{position:absolute;top:14px;display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;font-size:13px;font-weight:700;line-height:1.2}
.gx-badge--time{left:14px;background:rgba(15,23,42,.72);color:#fff;backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px)}
.gx-badge--country{right:14px;background:#fff;color:var(--gx-ink)}
.gx-card__body{display:flex;flex-direction:column;flex:1;padding:20px 22px 22px}
.gx-card__city{font-size:13px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--gx-brand);margin:0 0 6px}
.gx-card__title{font-size:21px;line-height:1.25;font-weight:800;margin:0 0 8px}
.gx-card__text{font-size:15px;line-height:1.55;color:var(--gx-muted);margin:0 0 16px}
.gx-card__foot{margin-top:auto;display:flex;align-items:center;justify-content:space-between;gap:10px;padding-top:14px;border-top:1px solid var(--gx-line);font-size:14px}
.gx-card__start{color:var(--gx-muted)}
.gx-card__start b{color:var(--gx-ink)}
.gx-card__more{font-weight:700;color:var(--gx-brand);white-space:nowrap}

/* combos */
.gx-combo{display:grid;grid-template-columns:repeat(2,1fr);gap:24px}
.gx-combo__item{position:relative;border-radius:22px;overflow:hidden;min-height:320px;display:flex;align-items:flex-end;color:#fff;background:#0f172a}
.gx-combo__item img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.gx-combo__item::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(15,23,42,0) 20%,rgba(15,23,42,.86) 100%)}
.gx-combo__in{position:relative;z-index:1;padding:28px}
.gx-combo__in h3{color:#fff;font-size:26px;font-weight:800;margin:0 0 8px}
.gx-combo__in p{color:rgba(255,255,255,.86);margin:0 0 14px;font-size:16px}
.gx-combo__links{display:flex;flex-wrap:wrap;gap:8px;margin:0;padding:0;list-style:none}
.gx-combo__links a{display:inline-block;padding:8px 14px;border-radius:999px;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.3);color:#fff;font-weight:600;font-size:14px;text-decoration:none}
.gx-combo__links a:hover{background:#fff;color:var(--gx-ink)}

/* steps */
.gx-steps{display:grid;grid-template-columns:repeat(4,1fr);gap:20px;counter-reset:gx}
.gx-step{background:#fff;border-radius:18px;padding:24px;border:1px solid var(--gx-line)}
.gx-step::before{counter-increment:gx;content:counter(gx);display:flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:12px;background:#e7f6f2;color:var(--gx-brand);font-weight:800;font-size:18px;margin:0 0 14px}
.gx-step h3{font-size:18px;font-weight:800;margin:0 0 6px}
.gx-step p{margin:0;font-size:15px;line-height:1.55;color:var(--gx-muted)}

/* form */
.gx-form{display:grid;grid-template-columns:1fr 1.15fr;gap:40px;align-items:center}
.gx-form__copy h2{font-size:clamp(26px,3vw,38px);line-height:1.15;font-weight:800;margin:0 0 12px}
.gx-form__copy p{font-size:17px;line-height:1.6;color:var(--gx-muted);margin:0 0 20px}
.gx-ticks{margin:0;padding:0;list-style:none;display:grid;gap:10px}
.gx-ticks li{display:flex;gap:10px;align-items:flex-start;font-size:16px;color:var(--gx-text)}
.gx-ticks li::before{content:"";flex:0 0 22px;height:22px;border-radius:50%;background:#e7f6f2 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%231a9e87' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12l5 5L20 7'/%3E%3C/svg%3E") center/13px no-repeat;margin-top:1px}

/* detail */
.gx-detail{display:grid;grid-template-columns:minmax(0,1fr) 360px;gap:48px;align-items:start}
.gx-lead{font-size:19px;line-height:1.7;color:var(--gx-text);margin:0 0 36px}
.gx-h2{font-size:28px;font-weight:800;margin:0 0 18px}
.gx-hl{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin:0 0 44px;padding:0;list-style:none}
.gx-hl li{display:flex;gap:12px;align-items:flex-start;padding:14px 16px;border-radius:14px;background:var(--gx-sand);font-weight:600;color:var(--gx-ink);font-size:15px;line-height:1.45}
.gx-hl li::before{content:"";flex:0 0 22px;height:22px;border-radius:50%;background:var(--gx-brand) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M5 12l5 5L20 7'/%3E%3C/svg%3E") center/13px no-repeat}
.gx-tl{position:relative;margin:0 0 44px;padding:0;list-style:none}
.gx-tl::before{content:"";position:absolute;left:19px;top:8px;bottom:8px;width:2px;background:linear-gradient(var(--gx-brand),#cbeee6)}
.gx-tl li{position:relative;padding:0 0 26px 60px;counter-increment:tl}
.gx-tl{counter-reset:tl}
.gx-tl li::before{content:counter(tl);position:absolute;left:0;top:0;width:40px;height:40px;border-radius:50%;background:#fff;border:2px solid var(--gx-brand);color:var(--gx-brand);font-weight:800;display:flex;align-items:center;justify-content:center}
.gx-tl h3{font-size:19px;font-weight:800;margin:6px 0 6px}
.gx-tl p{margin:0;font-size:16px;line-height:1.65;color:var(--gx-text)}
.gx-gal{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin:0 0 10px}
.gx-gal img{width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:16px;display:block}
.gx-gal img:only-child{grid-column:1/-1;aspect-ratio:16/9}
.gx-gal img:first-child:nth-last-child(3){grid-column:1/-1;aspect-ratio:16/8}
.gx-credit{font-size:12px;color:#94a3b8;margin:0 0 40px}
.gx-tips{border-radius:18px;padding:22px 24px;background:#fff8eb;border:1px solid #fde7b0;margin:0 0 10px}
.gx-tips h3{font-size:18px;font-weight:800;margin:0 0 10px}
.gx-tips ul{margin:0;padding-left:20px}
.gx-tips li{list-style:disc;margin:0 0 6px;font-size:15px;line-height:1.6}
.gx-side{position:sticky;top:110px;background:#fff;border:1px solid var(--gx-line);border-radius:22px;padding:26px;box-shadow:0 12px 40px rgba(15,23,42,.08)}
.gx-side__price{font-size:28px;font-weight:800;color:var(--gx-ink);margin:0 0 2px}
.gx-side__note{font-size:14px;color:var(--gx-muted);margin:0 0 18px}
.gx-facts{margin:0 0 20px;padding:0;list-style:none;border-top:1px solid var(--gx-line)}
.gx-facts li{display:flex;justify-content:space-between;gap:12px;padding:12px 0;border-bottom:1px solid var(--gx-line);font-size:15px}
.gx-facts span{color:var(--gx-muted)}
.gx-facts b{color:var(--gx-ink);text-align:right}
.gx-side .gx-btn{width:100%;margin:0 0 10px}
.gx-side__safe{font-size:13px;color:var(--gx-muted);text-align:center;margin:6px 0 0}

/* nearby block on sanatorium pages */
.gx-near{padding:56px 0;background:var(--gx-sand)}

@media (max-width:1199px){.gx-detail{grid-template-columns:minmax(0,1fr) 320px;gap:32px}}
@media (max-width:991px){
  .gx-grid{grid-template-columns:repeat(2,1fr)}
  .gx-steps{grid-template-columns:repeat(2,1fr)}
  .gx-form{grid-template-columns:1fr;gap:24px}
  .gx-detail{grid-template-columns:1fr}
  .gx-side{position:static}
}
@media (max-width:640px){
  .gx-hero{min-height:520px}
  .gx-hero__in{padding:120px 0 36px}
  .gx-sec{padding:52px 0}
  .gx-grid,.gx-combo,.gx-hl{grid-template-columns:1fr}
  .gx-steps{grid-template-columns:1fr}
  .gx-combo__item{min-height:280px}
  .gx-btns .gx-btn{flex:1 1 100%}
  .gx-tabs{width:100%}.gx-tab{flex:1;padding:10px 8px}
}
@media (prefers-reduced-motion:reduce){.gx-card,.gx-card__media img,.gx-btn{transition:none}.gx-card:hover{transform:none}.gx-card:hover .gx-card__media img{transform:none}}
</style>
@endpush
