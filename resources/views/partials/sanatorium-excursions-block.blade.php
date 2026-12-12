{{-- «Экскурсии рядом» on a sanatorium page. Param: $service. Matched by destination/location, then slug. --}}
@php
    $gxNear = \App\Support\Excursions::nearby(trim(($service->destination?->name ?? '') . ' ' . ($service->location ?? '')));
    if (! $gxNear) {
        $gxNear = \App\Support\Excursions::nearby((string) $service->slug);
    }
@endphp
@if ($gxNear)
@include('pages.excursions._style')
<section class="gx gx-near">
    <div class="gx-wrap">
        <div class="gx-sec__head">
            <div>
                <h2>Экскурсии рядом</h2>
                <p>Однодневные поездки, которые можно совместить с лечением.</p>
            </div>
            <a class="gx-card__more" href="{{ localize_front_url('/ekskursii') }}">Все экскурсии →</a>
        </div>
        <div class="gx-grid">
            @foreach ($gxNear as $eSlug => $e)
                @include('pages.excursions._card', ['e' => $e, 'eSlug' => $eSlug])
            @endforeach
        </div>
    </div>
</section>
@endif
