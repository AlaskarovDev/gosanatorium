{{-- Airport transfers to the Georgian resorts (App\Support\GeorgiaTransfers).
     $gtResort: 'tskaltubo' | 'sairme' | 'borjomi' | null (all routes); $gtClass: extra class; $gtTitle: heading. --}}
@php
    $gtRoutes = \App\Support\GeorgiaTransfers::routes($gtResort ?? null);
@endphp
@if (count($gtRoutes))
<section class="gs-gt {{ $gtClass ?? '' }}" id="{{ \App\Support\GeorgiaTransfers::ANCHOR }}" aria-labelledby="gs-gt-title">
    <h2 class="gs-gt__title" id="gs-gt-title">{{ $gtTitle ?? 'Как добраться: трансфер из аэропорта' }}</h2>
    <ul class="gs-gt__list">
        @foreach ($gtRoutes as $gtR)
            <li class="gs-gt__item">
                <div class="gs-gt__route">
                    <span class="gs-gt__name">{{ $gtR['from'] }} → {{ $gtR['to'] }}</span>
                    @if ($gtR['price'])
                        <span class="gs-gt__price">{{ $gtR['price'] }}</span>
                    @endif
                    @if ($gtR['info'])
                        <span class="gs-gt__info">{{ $gtR['info'] }}</span>
                    @endif
                </div>
                @if ($gtR['price'])
                    <a class="gs-gt__btn gs-gt__btn--wa" href="{{ $gtR['book'] }}" target="_blank" rel="noopener">Заказать</a>
                @else
                    <a class="gs-gt__btn" href="{{ $gtR['url'] }}" target="_blank" rel="noopener sponsored">Рассчитать трансфер</a>
                @endif
            </li>
        @endforeach
    </ul>
    @php
        $gtPriced = collect($gtRoutes)->contains(fn ($r) => $r['price']);
        $gtGotrip = collect($gtRoutes)->contains(fn ($r) => !$r['price']);
    @endphp
    <p class="gs-gt__note">@if ($gtPriced)Цены до Цхалтубо — по тарифам санатория Legends Tskaltubo, «Заказать» — заявка нам в WhatsApp. @endif @if ($gtGotrip)«Рассчитать трансфер» откроет цены и машины нашего партнёра GoTrip; водитель встретит вас в аэропорту с табличкой.@endif</p>
</section>
@once
<style>
.gs-gt{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:24px 26px;margin:32px 0;scroll-margin-top:120px;text-align:left}
.gs-gt__title{font-size:22px;line-height:1.3;font-weight:800;color:#0f172a;margin:0 0 16px;text-transform:none}
.gs-gt__list{list-style:none;margin:0;padding:0;display:grid;gap:10px}
.gs-gt__item{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border:1px solid #eef2f7;border-radius:12px;background:#f8fafc;list-style:none}
.gs-gt__route{display:flex;flex-direction:column;gap:2px;min-width:0}
.gs-gt__name{font-size:15px;font-weight:700;color:#0f172a;line-height:1.35}
.gs-gt__price{font-size:14px;font-weight:600;color:#0f766e;line-height:1.4}
.gs-gt__info{font-size:13px;color:#64748b;line-height:1.4}
.gs-gt__btn{flex:0 0 auto;display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:0 14px;border-radius:10px;background:#1a9e87;color:#fff !important;font-size:14px;font-weight:600;text-decoration:none !important;white-space:nowrap}
.gs-gt__btn:hover{background:#138672}
.gs-gt__btn--wa{background:#25d366}
.gs-gt__btn--wa:hover{background:#1da851}
.gs-gt__note{margin:12px 0 0;font-size:13px;line-height:1.5;color:#64748b}
.gs-gt--card{margin:0}
.gs-gt--home{margin:18px 0 0;padding:18px 0 0;border:0;border-top:1px solid #eef2f7;border-radius:0}
.gs-gt--home .gs-gt__title{font-size:16px;margin-bottom:10px}
.gs-gt--home .gs-gt__list{grid-template-columns:1fr 1fr}
@media (max-width:991px){.gs-gt{scroll-margin-top:230px}}
@media (max-width:767px){.gs-gt{padding:18px 16px;margin:24px 0;border-radius:14px}.gs-gt__title{font-size:19px}.gs-gt--home{padding:16px 0 0;margin:16px 0 0;border-radius:0}.gs-gt--home .gs-gt__list{grid-template-columns:1fr}.gs-gt__item{padding:10px 12px}.gs-gt__btn{padding:0 12px;font-size:13px}}
</style>
@endonce
@endif
