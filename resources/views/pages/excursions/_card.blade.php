{{-- One excursion card. Params: $e (excursion array), $eSlug. --}}
@php $eC = \App\Support\Excursions::COUNTRIES[$e['country']]; @endphp
<a class="gx-card" href="{{ localize_front_url('/ekskursii/' . $eSlug) }}" data-country="{{ $e['country'] }}">
    <div class="gx-card__media">
        <img src="{{ \App\Support\Excursions::img($e['image'], true) }}" alt="{{ $e['title'] }}" loading="lazy" width="720" height="480">
        <span class="gx-badge gx-badge--time">⏱ {{ \App\Support\Excursions::hours($e['hours']) }}</span>
        <span class="gx-badge gx-badge--country">{{ $eC['flag'] }} {{ $eC['name'] }}</span>
    </div>
    <div class="gx-card__body">
        <p class="gx-card__city">{{ $e['city'] }}</p>
        <h3 class="gx-card__title">{{ $e['title'] }}</h3>
        <p class="gx-card__text">{{ $e['tagline'] }}</p>
        <div class="gx-card__foot">
            <span class="gx-card__start">Выезд: <b>{{ $e['start'] }}</b></span>
            <span class="gx-card__more">Подробнее →</span>
        </div>
    </div>
</a>
