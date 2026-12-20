{{-- Map of a resort's sanatoriums: pins link to the sanatorium pages; Russian place labels on a label-free base map.
     $rmServices: collection of services; $rmCity: «Боржоми». Coordinates: App\Services\SanatoriumMap::coords(). --}}
@php
    $rmPoints = collect($rmServices ?? [])
        ->map(function ($s) {
            $c = \App\Services\SanatoriumMap::coords($s->latitude, $s->longitude, $s->google_map_url);

            return $c === null ? null : [
                'name' => gs_display_title($s->translation?->title ?: $s->title),
                'addr' => trim(strip_tags((string) ($s->address ?: $s->location))),
                'url' => route('front.tourbooking.services.show', ['slug' => $s->slug]),
                'lat' => $c[0],
                'lng' => $c[1],
            ];
        })
        ->filter()
        ->values();
    // Russian labels for the main places of Georgia (the base map itself has no labels).
    $rmPlaces = [
        ['Тбилиси', 41.7151, 44.8271], ['Кутаиси', 42.2679, 42.6946], ['Батуми', 41.6168, 41.6367],
        ['Боржоми', 41.8420, 43.3880], ['Цхалтубо', 42.3260, 42.6000], ['Саирме', 41.9080, 42.7480],
        ['Аэропорт Кутаиси', 42.1760, 42.4826], ['Аэропорт Тбилиси', 41.6692, 44.9547],
    ];
@endphp
@if ($rmPoints->isNotEmpty())
<section class="gsd-seo gs-rmap" aria-labelledby="gs-rmap-title">
    <h2 id="gs-rmap-title">Санатории {{ $rmCity }} на карте</h2>
    <div class="gs-rmap__canvas" id="gsResortMap" role="region" aria-label="Карта санаториев"></div>
    <ul class="gs-rmap__list">
        @foreach ($rmPoints as $rmI => $rmP)
            <li><span class="gs-rmap__num">{{ $rmI + 1 }}</span> <a href="{{ $rmP['url'] }}">{{ $rmP['name'] }}</a></li>
        @endforeach
    </ul>
</section>
<link rel="stylesheet" href="{{ asset('global/vendor/leaflet/leaflet.css') }}">
<style>
.gs-rmap__canvas{width:100%;height:420px;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;background:#eef2f6;z-index:1}
.gs-rmap__list{list-style:none;margin:14px 0 0;padding:0;display:flex;flex-wrap:wrap;gap:8px 20px}
.gs-rmap__list li{display:flex;align-items:flex-start;gap:8px;font-size:15px;line-height:1.4}
.gs-rmap__list a{color:#0f172a;font-weight:600}
.gs-rmap__num{flex:0 0 24px;display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:50%;background:#d4580a;color:#fff;font-size:12px;font-weight:800}
.gs-rmap-place{background:transparent;border:0;box-shadow:none;padding:0;font:600 12px/1.2 Poppins,Arial,sans-serif;color:#334155;text-shadow:0 0 3px #fff,0 0 3px #fff,0 0 3px #fff}
.gs-rmap-place::before{display:none}
.gs-rmap-name{background:#fff;border:1px solid #e2e8f0;border-radius:6px;font:700 12px/1.2 Poppins,Arial,sans-serif;color:#0f172a;padding:3px 7px;box-shadow:0 1px 4px rgba(15,23,42,.15)}
@media (max-width:767px){.gs-rmap__canvas{height:320px}}
</style>
<script src="{{ asset('global/vendor/leaflet/leaflet.js') }}" defer></script>
<script>
(function () {
    var points = @json($rmPoints), places = @json($rmPlaces);
    function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
    function init() {
        var el = document.getElementById('gsResortMap');
        if (!el || !window.L || el._gsInit) return;
        el._gsInit = true;
        var map = L.map(el, { scrollWheelZoom: false });
        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}', {
            attribution: 'Карта &copy; Esri, HERE, Garmin, &copy; участники OpenStreetMap', maxZoom: 16
        }).addTo(map);
        places.forEach(function (p) {
            L.tooltip({ permanent: true, direction: 'center', className: 'gs-rmap-place', interactive: false })
                .setLatLng([p[1], p[2]]).setContent(esc(p[0])).addTo(map);
        });
        var bounds = [];
        points.forEach(function (p, i) {
            var svg = '<svg xmlns="http://www.w3.org/2000/svg" width="34" height="34" viewBox="0 0 34 34"><circle cx="17" cy="17" r="15" fill="#d4580a" stroke="#fff" stroke-width="2.5"/>' +
                '<text x="17" y="22" text-anchor="middle" font-family="Poppins,Arial,sans-serif" font-size="13" font-weight="bold" fill="#fff">' + (i + 1) + '</text></svg>';
            var icon = L.divIcon({ html: svg, className: '', iconSize: [34, 34], iconAnchor: [17, 17], popupAnchor: [0, -18] });
            L.marker([p.lat, p.lng], { icon: icon, title: p.name, keyboard: true }).addTo(map)
                .bindTooltip(esc(p.name), { direction: 'top', offset: [0, -16], className: 'gs-rmap-name' })
                .bindPopup('<div style="font-family:Poppins,sans-serif;min-width:170px"><b style="font-size:13px">' + esc(p.name) + '</b>' +
                    (p.addr ? '<br><span style="font-size:12px;color:#64748b">' + esc(p.addr) + '</span>' : '') +
                    '<br><a href="' + esc(p.url) + '" style="display:inline-block;margin-top:6px;font-size:13px;font-weight:700;color:#1a9e87">Подробнее →</a></div>');
            bounds.push([p.lat, p.lng]);
        });
        map.fitBounds(bounds, { padding: [50, 50], maxZoom: 13 });
    }
    function start() {
        var el = document.getElementById('gsResortMap');
        if (!el) return;
        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (es) { if (es[0].isIntersecting) { io.disconnect(); init(); } }, { rootMargin: '300px' });
            io.observe(el);
        } else { init(); }
    }
    if (document.readyState === 'complete') start(); else window.addEventListener('load', start);
})();
</script>
@endif
