{{-- «Поездка в Грузию: важно знать»: one block for every Georgian page, edited in Admin → «🇬🇪 Поездка в Грузию» (App\Support\GeorgiaInfo) --}}
@php
    $gsGeo = \App\Support\GeorgiaInfo::get();
@endphp
@if (count($gsGeo['items']))
<section class="gs-geo {{ $gsGeoClass ?? '' }}" id="{{ \App\Support\GeorgiaInfo::ANCHOR }}" aria-labelledby="gs-geo-title">
    <h2 class="gs-geo__title" id="gs-geo-title"><span aria-hidden="true">🇬🇪</span> {{ $gsGeo['title'] }}</h2>
    <ul class="gs-geo__list">
        @foreach ($gsGeo['items'] as $gsGeoIt)
            <li class="gs-geo__item">
                @if ($gsGeoIt['icon'] !== '')<span class="gs-geo__icon" aria-hidden="true">{{ $gsGeoIt['icon'] }}</span>@endif
                <p class="gs-geo__text">@if ($gsGeoIt['lead'] !== '')<strong>{{ $gsGeoIt['lead'] }}</strong> @endif{!! preg_replace('/(\d) (\d{3})/u', '$1&nbsp;$2', e($gsGeoIt['text'])) !!}</p>
            </li>
        @endforeach
    </ul>
</section>
@once
<style>
.gs-geo{background:#fff;border:1px solid #e2e8f0;border-left:4px solid #1a9e87;border-radius:16px;padding:24px 26px;margin:32px 0;scroll-margin-top:120px}
.gs-geo__title{font-size:22px;line-height:1.3;font-weight:800;color:#0f172a;margin:0 0 16px;text-transform:none}
.gs-geo__list{list-style:none;margin:0;padding:0;display:grid;gap:12px}
.gs-geo__item{display:flex;gap:12px;align-items:flex-start;list-style:none}
.gs-geo__icon{flex:0 0 32px;width:32px;height:32px;border-radius:9px;background:#ecfdf5;display:flex;align-items:center;justify-content:center;font-size:16px;line-height:1}
.gs-geo__text{margin:0;font-size:15px;line-height:1.6;color:#334155}
.gs-geo__text strong{color:#0f172a}
.gs-geo--card{margin:0}
@media (max-width:991px){.gs-geo{scroll-margin-top:230px}}
@media (max-width:767px){.gs-geo{padding:18px 16px;margin:24px 0;border-radius:14px}.gs-geo__title{font-size:19px}.gs-geo__text{font-size:14.5px}.gs-geo__icon{flex-basis:28px;width:28px;height:28px;font-size:14px}}
</style>
@endonce
@endif
