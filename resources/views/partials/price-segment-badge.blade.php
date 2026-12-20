{{-- Price segment label «Эконом / Комфорт / Премиум» (App\Support\PriceSegment). Params: $service, $psClass (optional). --}}
@php $psKey = \App\Support\PriceSegment::of($service ?? null); @endphp
@if ($psKey)
    <span class="gs-seg gs-seg--{{ $psKey }} {{ $psClass ?? '' }}" title="{{ app()->getLocale() === 'ru' ? 'Ценовой сегмент' : 'Price segment' }}: {{ \App\Support\PriceSegment::rangeText($psKey) }} {{ app()->getLocale() === 'ru' ? 'с человека за ночь' : 'per person per night' }}">{{ \App\Support\PriceSegment::label($psKey) }}</span>
@endif
