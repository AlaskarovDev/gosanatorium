{{-- Next to the price on a Georgian sanatorium page: payment methods at check-in + insurance line linking to the «Поездка в Грузию» block --}}
@php
    $gsGeo = \App\Support\GeorgiaInfo::get();
@endphp
<div class="gs-geo-note {{ $gsGeoNoteClass ?? '' }}">
    <p class="gs-geo-note__row"><span aria-hidden="true">💳</span> <span><strong>Способы оплаты при заселении:</strong> {{ \App\Support\GeorgiaInfo::payment($service->slug ?? null) }}</span></p>
    @if (count($gsGeo['items']))
        <p class="gs-geo-note__row"><span aria-hidden="true">🛂</span> <span>{{ $gsGeo['price_note'] }} — <a href="#{{ \App\Support\GeorgiaInfo::ANCHOR }}">{{ $gsGeo['price_note_link'] }}</a></span></p>
    @endif
</div>
@once
<style>
.gs-geo-note{display:grid;gap:6px;margin:12px 0 0;font-size:14px;line-height:1.5;color:#334155}
.gs-geo-note__row{display:flex;gap:8px;align-items:flex-start;margin:0}
.gs-geo-note__row strong{color:#0f172a;font-weight:600}
.gs-geo-note a{color:#1a9e87;font-weight:600;text-decoration:underline}
.gs-geo-note--mobile{background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:12px 14px;margin:0 0 16px}
@media (min-width:992px){.gs-geo-note--mobile{display:none}}
</style>
@endonce
