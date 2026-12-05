@extends('layout_inner_page')
@include('pages.guides._style')

@section('front-content')
@php $guidesUrl = localize_front_url('/putevoditel'); @endphp
<div class="ct-hero gsg-hero">
    <div class="ct-hero__inner">
        <h1 class="ct-hero__title">{{ $guide['h1'] }}</h1>
    </div>
</div>
<article class="gsg-wrap">
    <ol class="gsg-crumbs">
        <li><a href="{{ localize_front_url('/') }}">Главная</a></li>
        <li><a href="{{ $guidesUrl }}">Путеводитель</a></li>
        <li aria-current="page">{{ $guide['h1'] }}</li>
    </ol>
    <p class="gsg-lead">{{ $guide['lead'] }}</p>

    @foreach ($guide['sections'] as $sec)
        <section class="gsg-sec">
            <h2>{{ $sec['h'] }}</h2>
            {!! $sec['html'] !!}
        </section>
    @endforeach

    @if (count($guide['faq']))
        <div class="gsg-faq">
            <h2>Частые вопросы</h2>
            @foreach ($guide['faq'] as $item)
                <details><summary>{{ $item['q'] }}</summary><div class="gsg-a">{{ $item['a'] }}</div></details>
            @endforeach
        </div>
    @endif

    <div class="gsg-cta">
        <p>Подберём санаторий под ваш диагноз и даты, бесплатно.</p>
        <a class="gsg-btn" href="{{ localize_front_url('/sanatoriyi') }}">Выбрать санаторий</a>
    </div>

    <div class="gsg-more">
        <h2>Ещё в путеводителе</h2>
        <ul class="gsg-list">
            @foreach ($others as $oSlug => $o)
                <li><a href="{{ localize_front_url('/putevoditel/' . $oSlug) }}"><strong>{{ $o['h1'] }}</strong><span>{{ $o['description'] }}</span></a></li>
            @endforeach
        </ul>
    </div>
</article>
@foreach ([
    [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Главная', 'item' => \App\Support\StructuredData::abs(localize_front_url('/'))],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Путеводитель', 'item' => \App\Support\StructuredData::abs($guidesUrl)],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $guide['h1'], 'item' => url()->current()],
        ],
    ],
    [
        '@context' => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $guide['h1'],
        'description' => $guide['description'],
        'inLanguage' => 'ru',
        'mainEntityOfPage' => url()->current(),
        'publisher' => ['@type' => 'Organization', 'name' => 'GoSanatorium', 'url' => \App\Support\StructuredData::abs(localize_front_url('/'))],
    ],
    [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($i) => ['@type' => 'Question', 'name' => $i['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $i['a']]], $guide['faq']),
    ],
] as $schema)
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endforeach
@endsection
