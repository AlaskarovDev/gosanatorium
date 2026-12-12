{{-- Home: «Экскурсии» (moved here from the header on request). 3 tours per country. --}}
@php
    $gxHome = [];
    $gxPer = [];
    foreach (\App\Support\Excursions::all() as $eSlug => $e) {
        if (($gxPer[$e['country']] ?? 0) < 3) {
            $gxHome[$eSlug] = $e;
            $gxPer[$e['country']] = ($gxPer[$e['country']] ?? 0) + 1;
        }
    }
@endphp
@if ($gxHome)
@include('pages.excursions._style')
<section class="gx gx-near gx-home" id="ekskursii">
    <div class="gx-wrap">
        <div class="gx-sec__head">
            <div>
                <h2>Экскурсии</h2>
                <p>Однодневные поездки по Азербайджану и Грузии, которые можно совместить с лечением.</p>
            </div>
            <a class="gx-card__more" href="{{ localize_front_url('/ekskursii') }}">Все экскурсии →</a>
        </div>
        <div class="gx-grid">
            @foreach ($gxHome as $eSlug => $e)
                @include('pages.excursions._card', ['e' => $e, 'eSlug' => $eSlug])
            @endforeach
        </div>
    </div>
</section>
@endif
