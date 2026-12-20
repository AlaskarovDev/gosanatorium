{{-- Catalog list: wide sanatorium card (photo | name, location, treatment, features | rating, price, buttons). Stacks on mobile. --}}
<div class="gsrow-list">
@foreach ($allServices as $service)
    @php
        $gsUrl = route('front.tourbooking.services.show', ['slug' => $service?->slug]);
        $gsTitle = gs_display_title($service?->translation?->title);
        $gsCount = (int) ($service?->active_reviews_count ?? 0);
        $gsRating = (float) ($service?->active_reviews_avg_rating ?? 0);
        $gsRaw = \Modules\TourBooking\App\Services\FromPrice::for($service);
        $gsStars = (int) ($service->stars ?? 0);
        $gsWord = $gsRating >= 4.8 ? 'Превосходно' : ($gsRating >= 4.5 ? 'Отлично' : ($gsRating >= 4.0 ? 'Очень хорошо' : ($gsRating >= 3.5 ? 'Хорошо' : 'Оценка гостей')));
        $gsTreat = $service->relationLoaded('diseases') ? $service->diseases->filter(fn ($d) => (bool) ($d->is_active ?? true))->values() : collect();
        $gsFeat = [];
        if ($service->doctor_exam_included) { $gsFeat[] = ['fa-user-doctor', 'Осмотр врача включён']; }
        if ((int) $service->procedures_per_day > 0) { $gsFeat[] = ['fa-spa', (int) $service->procedures_per_day . ' ' . trans_choice('процедура|процедуры|процедур', (int) $service->procedures_per_day, [], 'ru') . ' в день']; }
        if ($service->meals_included) { $gsFeat[] = ['fa-utensils', 'Питание включено']; }
        if ($service->tests_included) { $gsFeat[] = ['fa-vial', 'Анализы включены']; }
        if ($service->pool_indoor) { $gsFeat[] = ['fa-person-swimming', 'Крытый бассейн']; }
        if ($service->pool_outdoor) { $gsFeat[] = ['fa-umbrella-beach', 'Открытый бассейн']; }
        if ($service->has_spa) { $gsFeat[] = ['fa-hot-tub-person', 'SPA-центр']; }
        if ($service->free_transfer) { $gsFeat[] = ['fa-van-shuttle', 'Бесплатный трансфер']; }
        if ((float) $service->airport_distance_km > 0) { $gsFeat[] = ['fa-plane-arrival', rtrim(rtrim(number_format((float) $service->airport_distance_km, 1, '.', ''), '0'), '.') . ' км до аэропорта']; }
        $gsFeat = array_slice($gsFeat, 0, 6);
    @endphp
    <article class="gsrow type-{{ $service->service_type_id }}">
        <div class="gsrow__media">
            <a href="{{ $gsUrl }}" tabindex="-1" aria-hidden="true">
                <img class="gsrow__img" src="{{ asset($service?->thumbnail?->file_path) }}" alt="{{ $service?->thumbnail?->caption ?? $gsTitle }}" loading="lazy">
            </a>
            @include('tourbooking::front.services.badges', ['service' => $service, 'class' => 'gs-sbadges--overlay', 'limit' => 2])
            <div class="tg-listing-item-wishlist gscard-fav gs-fav-btn" role="button" tabindex="0" aria-pressed="false" aria-label="В избранное" title="В избранное" data-slug="{{ $service->slug }}" data-title="{{ $gsTitle }}">
                <a href="javascript:void(0)" tabindex="-1">
                    <svg width="20" height="18" viewBox="0 0 20 18" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M10.5167 16.3416C10.2334 16.4416 9.76675 16.4416 9.48341 16.3416C7.06675 15.5166 1.66675 12.075 1.66675 6.24165C1.66675 3.66665 3.74175 1.58331 6.30008 1.58331C7.81675 1.58331 9.15841 2.31665 10.0001 3.44998C10.8417 2.31665 12.1917 1.58331 13.7001 1.58331C16.2584 1.58331 18.3334 3.66665 18.3334 6.24165C18.3334 12.075 12.9334 15.5166 10.5167 16.3416Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" /></svg>
                </a>
            </div>
        </div>

        <div class="gsrow__body">
            <h2 class="gsrow__title"><a href="{{ $gsUrl }}">{{ $gsTitle }}</a></h2>
            <div class="gsrow__meta">
                @include('partials.price-segment-badge', ['service' => $service])
                @if ($gsStars > 0)
                    <span class="gsrow__hstars" aria-label="{{ $gsStars }} звезд{{ $gsStars === 1 ? 'а' : ($gsStars < 5 ? 'ы' : '') }}">@for ($gsI = 0; $gsI < $gsStars; $gsI++)<i class="fa-solid fa-star" aria-hidden="true"></i>@endfor</span>
                @endif
                @if ($gsAddr = gscardAddress($service))
                    <span class="gsrow__addr"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> {{ $gsAddr }}</span>
                @endif
            </div>

            @if ($gsTreat->isNotEmpty())
                <div class="gsrow__treat">
                    <span class="gsrow__treat-label">Лечение:</span>
                    @foreach ($gsTreat->take(3) as $gsD)
                        <span class="gsrow__tag">{{ $gsD->name }}</span>
                    @endforeach
                    @if ($gsTreat->count() > 3)
                        <a class="gsrow__tag gsrow__tag--more" href="{{ $gsUrl }}">+{{ $gsTreat->count() - 3 }}</a>
                    @endif
                </div>
            @endif

            @if (count($gsFeat))
                <ul class="gsrow__feat">
                    @foreach ($gsFeat as [$gsIcon, $gsText])
                        <li><i class="fa-solid {{ $gsIcon }}" aria-hidden="true"></i> {{ $gsText }}</li>
                    @endforeach
                </ul>
            @endif

            <div class="gsrow__tools">
                <div class="gs-compare-wrap"><button type="button" class="gs-compare-btn" data-slug="{{ $service->slug }}" data-title="{{ $gsTitle }}" aria-pressed="false" title="Сравнить цены, лечение, процедуры, питание и трансфер (до 3 санаториев)"><span class="gs-compare-box"></span><span class="gs-compare-label">Сравнить</span></button></div>
            </div>
        </div>

        <aside class="gsrow__side">
            @if ($gsCount > 0)
                <div class="gsrow__score">
                    <span class="gsrow__score-num">{{ number_format($gsRating, 1) }}</span>
                    <span class="gsrow__score-txt"><strong>{{ $gsWord }}</strong><span>{{ gscardReviewsLabel($gsCount) }}</span></span>
                </div>
            @endif
            <div class="gsrow__price">
                @if ($gsRaw)
                    <div class="gsrow__price-num"><span>от</span> {!! currency_span($gsRaw) !!}</div>
                    <div class="gsrow__price-per">{{ \Modules\TourBooking\App\Services\FromPrice::shortLabel($service) }}</div>
                @else
                    <div class="gsrow__price-per">Цена по запросу</div>
                @endif
            </div>
            <div class="gsrow__cta">
                <a class="gsrow__btn" href="{{ route('front.tourbooking.rooms.selection', $service->slug) }}" rel="nofollow">Выбрать номер</a>
                <a class="gsrow__more" href="{{ $gsUrl }}">Подробнее о санатории</a>
            </div>
        </aside>
    </article>
@endforeach
</div>
@push('style_section')
<style>
    .gsrow-list { display: flex; flex-direction: column; gap: 18px; }
    .gsrow { display: grid; grid-template-columns: 280px minmax(0, 1fr) 210px; background: #fff; border: 1px solid #e6edf3; border-radius: 16px; overflow: hidden; box-shadow: 0 2px 12px rgba(16, 42, 67, .06); transition: box-shadow .2s ease, border-color .2s ease; }
    .gsrow:hover { box-shadow: 0 10px 30px rgba(16, 42, 67, .12); border-color: #d3e3ec; }
    .gsrow__media { position: relative; min-height: 230px; background: #eef3f6; }
    .gsrow__media .gs-sbadges--overlay { max-width: calc(100% - 64px); }
    .gsrow__media > a { position: absolute; inset: 0; display: block; }
    .gsrow__img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .35s ease; }
    .gsrow:hover .gsrow__img { transform: scale(1.03); }
    .gsrow .gscard-fav { position: absolute; top: 12px; right: 12px; width: 36px; height: 36px; border-radius: 50%; background: #fff; display: flex; align-items: center; justify-content: center; color: #94a3b8; z-index: 3; box-shadow: 0 1px 6px rgba(0,0,0,.14); cursor: pointer; }
    .gsrow .gscard-fav a { color: inherit; display: flex; align-items: center; justify-content: center; width: 100%; height: 100%; }
    .gsrow .gscard-fav:hover, .gsrow .gscard-fav.active { color: #ef4444; }
    .gsrow .gscard-fav.active svg path, .gsrow .gscard-fav:hover svg path { fill: #ef4444; }
    .gsrow__body { padding: 18px 20px; display: flex; flex-direction: column; gap: 10px; min-width: 0; }
    .gsrow__title { font-size: 19px; font-weight: 700; line-height: 1.3; color: #1a2540; margin: 0; text-transform: none; }
    .gsrow__title a { color: inherit; }
    .gsrow__title a:hover { color: #1a9e87; }
    .gsrow__meta { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 12px; font-size: 14px; color: #64748b; }
    .gsrow__hstars { color: #f59e0b; font-size: 12px; letter-spacing: 1px; }
    .gsrow__addr i { color: #1a9e87; margin-right: 3px; }
    .gsrow__treat { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .gsrow__treat-label { font-size: 13px; font-weight: 700; color: #1a2540; margin-right: 2px; }
    .gsrow__tag { display: inline-block; padding: 4px 10px; border-radius: 999px; background: #e8f6f3; color: #12715f; font-size: 12.5px; font-weight: 600; line-height: 1.35; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    a.gsrow__tag--more { background: #f1f5f9; color: #475569; }
    .gsrow__feat { list-style: none; margin: 2px 0 0; padding: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px 16px; }
    .gsrow__feat li { font-size: 13.5px; color: #334155; display: flex; align-items: center; gap: 8px; min-width: 0; }
    .gsrow__feat i { width: 16px; text-align: center; color: #1a9e87; font-size: 13px; flex: none; }
    .gsrow__tools { margin-top: auto; padding-top: 4px; display: flex; align-items: center; gap: 12px; }
    .gsrow__tools .gs-compare-wrap { margin: 0; }
    .gsrow__side { border-left: 1px solid #eef2f6; background: #fafcfd; padding: 18px 16px; display: flex; flex-direction: column; gap: 14px; }
    .gsrow__score { display: flex; align-items: center; gap: 10px; }
    .gsrow__score-num { flex: none; min-width: 44px; height: 40px; padding: 0 6px; border-radius: 10px 10px 10px 2px; background: #1a9e87; color: #fff; font-weight: 800; font-size: 17px; display: flex; align-items: center; justify-content: center; }
    .gsrow__score-txt { display: flex; flex-direction: column; line-height: 1.25; font-size: 12.5px; color: #64748b; }
    .gsrow__score-txt strong { font-size: 14px; color: #1a2540; }
    .gsrow__price { margin-top: auto; }
    .gsrow__price-num { font-size: 26px; font-weight: 800; color: #1a2540; line-height: 1.1; white-space: nowrap; }
    .gsrow__price-num > span:first-child { font-size: 14px; font-weight: 600; color: #64748b; margin-right: 2px; }
    .gsrow__price-per { font-size: 12.5px; color: #64748b; margin-top: 3px; }
    .gsrow__cta { display: flex; flex-direction: column; gap: 8px; }
    .gsrow__btn { display: flex; align-items: center; justify-content: center; min-height: 44px; border-radius: 10px; background: #1a9e87; color: #fff; font-weight: 700; font-size: 14.5px; text-align: center; padding: 0 12px; }
    .gsrow__btn:hover { background: #158573; color: #fff; }
    .gsrow__more { text-align: center; font-size: 13.5px; font-weight: 600; color: #1a9e87; text-decoration: underline; text-underline-offset: 3px; }
    .gsrow__more:hover { color: #158573; }
    @media (max-width: 1399px) {
        .gsrow { grid-template-columns: 250px minmax(0, 1fr) 200px; }
    }
    @media (max-width: 1199px) {
        .gsrow { grid-template-columns: 240px minmax(0, 1fr); }
        .gsrow__side { grid-column: 1 / -1; border-left: 0; border-top: 1px solid #eef2f6; flex-direction: row; flex-wrap: wrap; align-items: center; gap: 12px 18px; padding: 14px 18px; }
        .gsrow__price { margin-top: 0; margin-left: auto; text-align: right; }
        .gsrow__cta { flex-direction: row; align-items: center; gap: 14px; }
        .gsrow__btn { padding: 0 18px; }
    }
    @media (max-width: 600px) {
        .gsrow { grid-template-columns: minmax(0, 1fr); }
        .gsrow__media { min-height: 0; aspect-ratio: 16 / 10; }
        .gsrow__body { padding: 14px 16px 10px; gap: 8px; }
        .gsrow__title { font-size: 17px; }
        .gsrow__feat { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px 10px; }
        .gsrow__feat li { font-size: 13px; align-items: flex-start; }
        .gsrow__feat i { margin-top: 2px; }
        .gsrow__side { padding: 12px 16px 16px; display: grid; grid-template-columns: minmax(0, 1fr) auto; }
        .gsrow__score { grid-column: 1 / -1; }
        .gsrow__price { margin: 0; text-align: left; }
        .gsrow__price-num { font-size: 22px; }
        .gsrow__cta { flex-direction: column; align-items: stretch; gap: 6px; }
        .gsrow__more { font-size: 13px; }
    }
    @media (prefers-reduced-motion: reduce) { .gsrow, .gsrow__img { transition: none; } .gsrow:hover .gsrow__img { transform: none; } }
</style>
@endpush
@push('js_section')
<script src="{{ asset('frontend/assets/js/cart.js') }}?v={{ @filemtime(public_path('frontend/assets/js/cart.js')) }}"></script>
@endpush
