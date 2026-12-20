{{-- Template «Санаторий в Грузии»: state of every block; the page is published only when all required blocks are filled. --}}
@if (\App\Support\GeorgiaInfo::isGeorgianService($service))
    @php
        $gcItems = \App\Support\GeorgiaTemplate::checklist($service);
        $gcMissing = collect($gcItems)->filter(fn ($i) => $i['required'] && ! $i['ok']);
    @endphp
    <div class="crancy-product-card mg-top-30 gs-gc" id="georgia-template-checklist">
        <div class="gs-gc__head">
            <h4 class="crancy-product-card__title" style="margin:0">🇬🇪 Шаблон «Санаторий в Грузии»</h4>
            @if ($gcMissing->isEmpty())
                <span class="gs-gc__state gs-gc__state--ok">Все обязательные блоки заполнены{{ $service->status ? ' · опубликован' : ' — можно включить Status' }}</span>
            @else
                <span class="gs-gc__state gs-gc__state--no">Не заполнено обязательных блоков: {{ $gcMissing->count() }}{{ $service->status ? '' : ' — публикация недоступна' }}</span>
            @endif
        </div>
        <ul class="gs-gc__list">
            @foreach ($gcItems as $gcI)
                <li class="{{ $gcI['ok'] ? 'is-ok' : ($gcI['required'] ? 'is-no' : 'is-opt') }}">
                    <span class="gs-gc__mark" aria-hidden="true">{{ $gcI['ok'] ? '✓' : ($gcI['required'] ? '✗' : '○') }}</span>
                    <span><strong>{{ $gcI['label'] }}</strong>@unless ($gcI['required']) <em>(по желанию)</em>@endunless
                        @unless ($gcI['ok'])<small>{{ $gcI['hint'] }}</small>@endunless</span>
                </li>
            @endforeach
        </ul>
        <p class="gs-gc__note">Сегмент: <strong>{{ \App\Support\PriceSegment::label(\App\Support\PriceSegment::of($service)) ?: '— (нет цены)' }}</strong> · FAQ, отзывы, «Поездка в Грузию», «Как добраться» и кнопки GoTrip выводятся на странице автоматически.</p>
    </div>
    <style>
        .gs-gc { padding: 22px 24px; }
        .gs-gc__head { display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: center; justify-content: space-between; margin-bottom: 14px; }
        .gs-gc__state { font-size: 13px; font-weight: 600; padding: 4px 12px; border-radius: 999px; }
        .gs-gc__state--ok { background: #dcfce7; color: #166534; }
        .gs-gc__state--no { background: #fee2e2; color: #991b1b; }
        .gs-gc__list { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 8px 20px; }
        .gs-gc__list li { display: flex; gap: 10px; align-items: flex-start; font-size: 14px; line-height: 1.4; }
        .gs-gc__list small { display: block; color: #64748b; font-size: 12px; margin-top: 2px; }
        .gs-gc__list em { color: #94a3b8; font-style: normal; font-size: 12px; }
        .gs-gc__mark { flex: none; width: 22px; height: 22px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; }
        .is-ok .gs-gc__mark { background: #dcfce7; color: #166534; }
        .is-no .gs-gc__mark { background: #fee2e2; color: #b91c1c; }
        .is-opt .gs-gc__mark { background: #f1f5f9; color: #94a3b8; }
        .gs-gc__note { margin: 14px 0 0; font-size: 13px; color: #475569; }
    </style>
@endif
