@extends('layout_inner_page')
@include('pages.guides._style')

@section('front-content')
<div class="ct-hero gsg-hero">
    <div class="ct-hero__inner">
        <h1 class="ct-hero__title">Путеводитель туриста</h1>
        <p class="ct-hero__sub">Короткие практические советы перед поездкой в санаторий Нафталана, Баку или Грузии.</p>
    </div>
</div>
<div class="gsg-wrap">
    <ol class="gsg-crumbs">
        <li><a href="{{ localize_front_url('/') }}">Главная</a></li>
        <li aria-current="page">Путеводитель</li>
    </ol>
    <ul class="gsg-list">
        @foreach ($guides as $gSlug => $g)
            <li><a href="{{ localize_front_url('/putevoditel/' . $gSlug) }}"><strong>{{ $g['h1'] }}</strong><span>{{ $g['description'] }}</span></a></li>
        @endforeach
    </ul>
</div>
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Главная', 'item' => \App\Support\StructuredData::abs(localize_front_url('/'))],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Путеводитель', 'item' => url()->current()],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endsection
