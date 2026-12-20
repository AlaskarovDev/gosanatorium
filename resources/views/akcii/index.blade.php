@extends('layout_inner_page')

@section('title')
    <title>Акции и скидки в санаториях | GoSanatorium.com</title>
    <meta name="title" content="Акции и скидки в санаториях | GoSanatorium.com">
    <meta name="description" content="Выгодные предложения для вашего отдыха и лечения в санаториях. Специальные акции и скидки на GoSanatorium.com">
@endsection

@push('style_section')
<style>
    .gsspecials-hero { background: linear-gradient(135deg, #1a9e87 0%, #2ec4a9 50%, #17b09a 100%) !important; padding: 80px 20px 48px !important; text-align: center !important; color: #ffffff !important; }
    .gsspecials-hero h1 { color: #ffffff !important; font-size: 36px !important; font-weight: 700 !important; margin: 0 0 12px !important; }
    .gsspecials-hero p { color: #ffffff !important; opacity: 0.92 !important; font-size: 18px !important; line-height: 1.5 !important; max-width: 640px !important; margin: 0 auto !important; }
    .gsspecials-count { display: inline-block !important; margin-top: 18px !important; padding: 6px 14px !important; border-radius: 20px !important; background: rgba(255,255,255,.18) !important; font-size: 14px !important; font-weight: 600 !important; }
    .fakcii-section { background: #ffffff !important; padding: 48px 0 64px !important; }
    .fakcii-empty { text-align: center !important; color: #6b7280 !important; }
    .fakcii-pagination { margin-top: 40px !important; display: flex !important; justify-content: center !important; align-items: center !important; gap: 8px !important; flex-wrap: wrap !important; }
    .fakcii-pg { display: inline-flex !important; align-items: center !important; justify-content: center !important; min-width: 44px !important; height: 44px !important; padding: 0 12px !important; border: 1px solid #d1e7e4 !important; border-radius: 10px !important; background: #fff !important; color: #0f5c52 !important; font-size: 16px !important; font-weight: 600 !important; line-height: 1 !important; text-decoration: none !important; transition: background .15s, color .15s, border-color .15s !important; }
    a.fakcii-pg:hover { background: #f4faf9 !important; border-color: #0f766e !important; }
    .fakcii-pg--active { background: #0f766e !important; border-color: #0f766e !important; color: #fff !important; }
    .fakcii-pg--off { color: #c4cfcd !important; cursor: default !important; }
    .fakcii-help { margin-top: 56px !important; background: #f4faf9 !important; border-radius: 16px !important; padding: 32px !important; }
    .fakcii-help h2 { font-size: 22px !important; font-weight: 700 !important; color: #1f2937 !important; margin: 0 0 20px !important; }
    .fakcii-steps { display: grid !important; grid-template-columns: repeat(3, 1fr) !important; gap: 20px !important; margin: 0 0 24px !important; padding: 0 !important; list-style: none !important; counter-reset: fstep; }
    .fakcii-steps li { counter-increment: fstep; display: flex !important; gap: 12px !important; color: #374151 !important; font-size: 15px !important; line-height: 1.5 !important; }
    .fakcii-steps li::before { content: counter(fstep); flex: 0 0 32px; height: 32px; border-radius: 50%; background: #1a9e87; color: #fff; font-weight: 700; display: flex; align-items: center; justify-content: center; }
    .fakcii-steps b { display: block; color: #1f2937; }
    .fakcii-help-cta { display: inline-flex !important; align-items: center !important; gap: 8px !important; background: #25d366 !important; color: #fff !important; padding: 12px 22px !important; border-radius: 10px !important; font-weight: 600 !important; text-decoration: none !important; }
    .fakcii-help-cta:hover { background: #1da851 !important; color: #fff !important; }
    .fakcii-tabs { display: flex !important; flex-wrap: wrap !important; gap: 8px !important; margin: 0 0 28px !important; }
    .fakcii-tab { display: inline-flex !important; align-items: center !important; gap: 6px !important; min-height: 40px !important; padding: 0 16px !important; border: 1px solid #d1e7e4 !important; border-radius: 999px !important; background: #fff !important; color: #0f5c52 !important; font-size: 15px !important; font-weight: 600 !important; text-decoration: none !important; }
    a.fakcii-tab:hover { background: #f4faf9 !important; border-color: #0f766e !important; }
    .fakcii-tab--active { background: #0f766e !important; border-color: #0f766e !important; color: #fff !important; }
    .fakcii-tab small { font-size: 13px !important; opacity: .75 !important; font-weight: 600 !important; }
    @media (max-width: 767px) { .gsspecials-hero { padding: 80px 16px 32px !important; } .gsspecials-hero h1 { font-size: 28px !important; } .gsspecials-hero p { font-size: 16px !important; } .fakcii-section { padding: 32px 0 48px !important; } .fakcii-steps { grid-template-columns: 1fr !important; } .fakcii-help { padding: 24px 20px !important; margin-top: 40px !important; } }
</style>
@endpush

@section('front-content')

    <div class="gsspecials-hero">
        <h1>Акции и скидки в санаториях</h1>
        <p>Скидки и ночи в подарок в санаториях Нафталана и Грузии. Срок действия указан на каждой карточке.</p>
        @if (!$placeholders && $akcii->total())
            @php $n = $akcii->total(); $w = ($n % 100 >= 11 && $n % 100 <= 14) ? 'акций' : ($n % 10 === 1 ? 'акция' : (($n % 10 >= 2 && $n % 10 <= 4) ? 'акции' : 'акций')); @endphp
            <span class="gsspecials-count">Сейчас {{ $n % 10 === 1 && $n % 100 !== 11 ? 'действует' : 'действуют' }} {{ $n }} {{ $w }}</span>
        @endif
    </div>

@include('partials.page_crumbs', ['crumbs' => \App\Support\Breadcrumbs::promo()])
    <section class="fakcii-section">
        <div class="container">
            @if (($countryCounts['ge'] ?? 0) && ($countryCounts['az'] ?? 0))
                <nav class="fakcii-tabs" aria-label="Страна">
                    @foreach ([null => 'Все', 'ge' => '🇬🇪 Грузия', 'az' => '🇦🇿 Азербайджан'] as $tabKey => $tabLabel)
                        @php $tabN = $tabKey ? ($countryCounts[$tabKey] ?? 0) : $countryCounts->sum(); @endphp
                        @if (($country ?? null) === ($tabKey ?: null))
                            <span class="fakcii-tab fakcii-tab--active" aria-current="page">{{ $tabLabel }} <small>{{ $tabN }}</small></span>
                        @else
                            <a class="fakcii-tab" href="{{ url('/akcii') . ($tabKey ? '?country=' . $tabKey : '') }}">{{ $tabLabel }} <small>{{ $tabN }}</small></a>
                        @endif
                    @endforeach
                </nav>
            @endif
            @php $gspItems = collect($placeholders ?? $akcii->getCollection())->filter(fn ($i) => !empty($i->image ?: ($i->service?->thumbnail?->file_path))); @endphp
            @if ($gspItems->count())
                <div class="gsp-track gsp-track--grid gsp-track--page">
                    @foreach ($gspItems as $item)
                        @include('partials.akcii-card', ['item' => $item])
                    @endforeach
                </div>
                @if (!$placeholders && $akcii->hasPages())
                    <nav class="fakcii-pagination" aria-label="Страницы акций">
                        @if ($akcii->onFirstPage())
                            <span class="fakcii-pg fakcii-pg--off" aria-hidden="true">&lsaquo;</span>
                        @else
                            <a class="fakcii-pg" href="{{ $akcii->previousPageUrl() }}" rel="prev" aria-label="Назад">&lsaquo;</a>
                        @endif
                        @foreach (range(1, $akcii->lastPage()) as $pg)
                            @if ($pg == $akcii->currentPage())
                                <span class="fakcii-pg fakcii-pg--active" aria-current="page">{{ $pg }}</span>
                            @else
                                <a class="fakcii-pg" href="{{ $akcii->url($pg) }}">{{ $pg }}</a>
                            @endif
                        @endforeach
                        @if ($akcii->hasMorePages())
                            <a class="fakcii-pg" href="{{ $akcii->nextPageUrl() }}" rel="next" aria-label="Вперёд">&rsaquo;</a>
                        @else
                            <span class="fakcii-pg fakcii-pg--off" aria-hidden="true">&rsaquo;</span>
                        @endif
                    </nav>
                @endif
            @else
                <p class="fakcii-empty">Пока нет активных акций.</p>
            @endif

            <div class="fakcii-help">
                <h2>Как забронировать по акции</h2>
                <ol class="fakcii-steps">
                    <li><span><b>Выберите акцию</b>Откройте условия и проверьте сроки и минимальное число ночей.</span></li>
                    <li><span><b>Напишите нам</b>Менеджер проверит свободные номера на ваши даты и рассчитает цену со скидкой.</span></li>
                    <li><span><b>Без предоплаты</b>Бронирование бесплатное, оплата при заселении в санаторий.</span></li>
                </ol>
                <a class="fakcii-help-cta" href="https://wa.me/994519158894" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i> Написать в WhatsApp</a>
            </div>
        </div>
    </section>
@endsection

@push('js_section')
    @include('partials.akcii-script')
@endpush
