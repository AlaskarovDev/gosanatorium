@extends('layout_inner_page')

@section('title')
    <title>{{ $seo_setting->seo_title }}</title>
    <meta name="title" content="{{ $seo_setting->seo_title }}" />
    <meta name="description" content="Статьи о санаторно-курортном лечении, Нафталане и Грузии. Советы по выбору санатория, подготовке к лечению и здоровому образу жизни." />
    {{-- Task 15: canonical is printed once by partials.canonical / SEOMeta --}}
@endsection

@section('front-content')
    <div class="bl-hero">
        <div class="bl-hero__inner">
            <h1 class="bl-hero__title">Блог GoSanatorium</h1>
            <p class="bl-hero__sub">Полезные статьи о лечении, выборе санатория и курортах СНГ</p>
        </div>
    </div>
    <div class="tg-blog-grid-area bl-page pt-60 pb-80">
        <div class="container">
            <div class="row">
                <div class="col-xl-9 col-lg-8">
                    <div class="tg-blog-grid-wrap bl-grid">
                        <div class="row">
                            @forelse ($blogs as $blog)
                                <div class="col-xl-6 col-lg-12 col-md-6 d-flex">
                                    <article class="bl-card">
                                        <a class="bl-card__thumb" href="{{ route('blog', $blog->slug) }}" tabindex="-1" aria-hidden="true">
                                            <img {!! img_attrs(safe_image($blog->image, $general_setting->not_found ?? null), $blog?->translate?->title, ['sizes' => '(max-width: 767px) 100vw, 420px']) !!}>
                                            @if ($blog->category?->name)
                                                <span class="bl-card__cat">{{ $blog->category->name }}</span>
                                            @endif
                                        </a>
                                        <div class="bl-card__body">
                                            <div class="bl-card__meta">
                                                <span>{{ $blog->created_at->format('d.m.Y') }}</span>
                                                <span aria-hidden="true">·</span>
                                                <span>{{ $blog->reading_minutes }} мин чтения</span>
                                            </div>
                                            <h2 class="bl-card__title">
                                                <a href="{{ route('blog', $blog->slug) }}">{{ $blog?->translate?->title }}</a>
                                            </h2>
                                            <p class="bl-card__text">{{ $blog?->translate?->short_description }}</p>
                                            <a href="{{ route('blog', $blog->slug) }}" class="bl-card__more">
                                                {{ __('translate.Read More') }}
                                                <svg width="16" height="12" viewBox="0 0 21 16" fill="none" aria-hidden="true"><path d="M0.995842 8.00001H19.9456M19.9456 8.00001L12.9707 1.02515M19.9456 8.00001L12.9707 14.9749" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                            </a>
                                        </div>
                                    </article>
                                </div>
                                @if ($loop->iteration == 4)
                                    <div class="col-12">
                                        <div class="bl-cta-banner">
                                            <div class="bl-cta-banner__wrap">
                                                <div class="bl-cta-banner__text">
                                                    <strong>Нужна консультация?</strong>
                                                    <span>Подберём санаторий под ваш диагноз — бесплатно</span>
                                                </div>
                                                <a href="https://wa.me/994519158894?text=Здравствуйте!%20Хочу%20подобрать%20санаторий." class="bl-cta-banner__btn" target="_blank" rel="noopener">Написать в WhatsApp</a>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <div class="col-12">
                                    <div class="courses_not_found_main">
                                        <div class="courses_not_found_thumb">
                                            <img src="{{ asset($general_setting->not_found ?? '') }}" alt="">
                                        </div>
                                        <div class="courses_not_found_text">
                                            <h3>{{ __('translate.OOPS! Blog not Found') }}</h3>
                                            <p>
                                                {{ __('translate.Oops! this information is not available for a moment') }}
                                            </p>

                                            <a href="{{ route('blogs') }}"
                                                class="td_btn td_style_1 td_radius_30 td_medium td_with_shadow">
                                                <span class="td_btn_in td_white_color td_accent_bg">
                                                    <span>{{ __('translate.Back to Blog') }}</span>
                                                    <svg width="19" height="20" viewBox="0 0 19 20" fill="none"
                                                        xmlns="http://www.w3.org/2000/svg">
                                                        <path d="M15.1575 4.34302L3.84375 15.6567" stroke="currentColor"
                                                            stroke-width="1.5" stroke-linecap="round"
                                                            stroke-linejoin="round"></path>
                                                        <path
                                                            d="M15.157 11.4142C15.157 11.4142 16.0887 5.2748 15.157 4.34311C14.2253 3.41142 8.08594 4.34314 8.08594 4.34314"
                                                            stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                            stroke-linejoin="round"></path>
                                                    </svg>
                                                </span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforelse
                        </div>
                        <div class="tg-pagenation-wrap text-center pt-30 mb-30">
                            <nav>
                                @if ($blogs->hasPages())
                                    {{ $blogs->onEachSide(1)->links('custom_pagination') }}
                                @endif
                            </nav>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-lg-4">
                    @include('components.common_blog_sidebar')
                </div>
            </div>
        </div>
    </div>
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Главная', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Блоги', 'item' => route('blogs')],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endsection
