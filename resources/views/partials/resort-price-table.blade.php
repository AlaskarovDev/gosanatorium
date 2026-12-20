{{-- «Сколько стоит»: automatic table of the resort's sanatoriums — «от» price, price basis, rating.
     $rptServices: collection of services (DestinationListing::all(), gs_from_price set); $rptCity: «Боржоми». --}}
@php
    $rptRows = collect($rptServices ?? [])
        ->map(fn ($s) => [
            'name' => gs_display_title($s->translation?->title ?: $s->title),
            'url' => route('front.tourbooking.services.show', ['slug' => $s->slug]),
            'price' => $s->gs_from_price ?? \Modules\TourBooking\App\Services\FromPrice::for($s),
            'basis' => \Modules\TourBooking\App\Services\FromPrice::shortLabel($s),
            'rating' => (float) ($s->active_reviews_avg_rating ?? 0),
            'reviews' => (int) ($s->active_reviews_count ?? 0),
        ])
        ->sortBy(fn ($r) => $r['price'] === null ? PHP_FLOAT_MAX : (float) $r['price'])
        ->values();
@endphp
@if ($rptRows->isNotEmpty())
<section class="gsd-seo gs-rpt" aria-labelledby="gs-rpt-title">
    <h2 id="gs-rpt-title">Сколько стоит отдых в {{ $rptCity }}</h2>
    <div class="gs-rpt__wrap">
        <table class="gs-rpt__table">
            <thead>
                <tr><th scope="col">Санаторий</th><th scope="col">Цена</th><th scope="col">За что</th><th scope="col">Рейтинг</th></tr>
            </thead>
            <tbody>
                @foreach ($rptRows as $rptR)
                    <tr>
                        <td data-label="Санаторий"><a href="{{ $rptR['url'] }}">{{ $rptR['name'] }}</a></td>
                        <td data-label="Цена" class="gs-rpt__price">@if ($rptR['price'] !== null && $rptR['price'] > 0)от {{ currency($rptR['price']) }}@else по запросу@endif</td>
                        <td data-label="За что">{{ $rptR['basis'] }}</td>
                        <td data-label="Рейтинг">@if ($rptR['reviews'] > 0)<span><span class="gs-rpt__star" aria-hidden="true">★</span> {{ number_format($rptR['rating'], 1, ',', '') }} <span class="gs-rpt__muted">({{ $rptR['reviews'] }})</span></span>@else<span class="gs-rpt__muted">нет отзывов</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="gs-rpt__note">Минимальная цена в ближайшие месяцы, ориентировочно. Точную стоимость на ваши даты покажет страница санатория.</p>
</section>
@once
<style>
.gs-rpt__wrap{overflow-x:auto}
.gsd-seo .gs-rpt__table{width:100%;border-collapse:collapse;margin:0;font-size:15px}
.gsd-seo .gs-rpt__table th{background:#f1f5f9;color:#475569;font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.3px;text-align:left;padding:10px 12px;border:1px solid #e2e8f0}
.gsd-seo .gs-rpt__table td{padding:12px;border:1px solid #e2e8f0;vertical-align:middle}
.gs-rpt__table a{color:#0f172a;font-weight:700;text-decoration:none}
.gs-rpt__table a:hover{color:#1a9e87;text-decoration:underline}
.gs-rpt__price{font-weight:700;color:#0f766e;white-space:nowrap}
.gs-rpt__star{color:#f59e0b}
.gs-rpt__muted{color:#94a3b8;font-size:13px}
.gs-rpt__note{margin:12px 0 0;font-size:13px;line-height:1.5;color:#64748b}
@media (max-width:767px){
.gsd-seo .gs-rpt__table thead{display:none}
.gsd-seo .gs-rpt__table,.gsd-seo .gs-rpt__table tbody,.gsd-seo .gs-rpt__table tr,.gsd-seo .gs-rpt__table td{display:block;width:100%}
.gsd-seo .gs-rpt__table tr{border:1px solid #e2e8f0;border-radius:12px;padding:6px 12px;margin-bottom:10px}
.gsd-seo .gs-rpt__table td{border:0;padding:6px 0;display:flex;justify-content:space-between;gap:12px;text-align:right}
.gsd-seo .gs-rpt__table td::before{content:attr(data-label);color:#64748b;font-size:13px;font-weight:600;text-align:left}
.gsd-seo .gs-rpt__table td:first-child{display:block;text-align:left;font-size:16px;padding-top:8px}
.gsd-seo .gs-rpt__table td:first-child::before{content:none}
}
</style>
@endonce
@endif
