@php $__ru = app()->getLocale() === 'ru'; @endphp
@if ($allServices->count() > 0)
    <div class="tg-listing-grid-item gsv-grid-wrap">
        <div @class(['row list-card gsv-row', 'list-card-open' => $isListView == 'true'])>
            @foreach ($allServices as $key => $service)
                @php
                    $__url = route('front.tourbooking.services.show', ['slug' => $service?->slug]);
                    $__title = $service?->translation?->title;
                    $__from = \Modules\TourBooking\App\Services\FromPrice::for($service);
                    $__revCount = (int) ($service?->active_reviews_count ?? 0);
                    $__revAvg = $service?->active_reviews_avg_rating;
                    $__location = cleanLocation($service?->location);
                @endphp
                <div class="col-xxl-4 col-xl-6 col-lg-6 col-md-6 tg-grid-full gsv-col">
                    <article class="tg-listing-card-item gsv-card">
                        <div class="gsv-card__media">
                            <a href="{{ $__url }}" class="gsv-card__img" aria-label="{{ $__title }}">
                                <img {!! img_attrs($service?->thumbnail?->file_path, \App\Helpers\ResponsiveImage::serviceAlt($service, $service?->thumbnail?->caption), ['sizes' => '(max-width: 575px) 100vw, (max-width: 991px) 50vw, 400px']) !!}>
                            </a>

                            @include('tourbooking::front.services.badges', ['service' => $service, 'class' => 'gs-sbadges--overlay gsv-badges', 'limit' => 2])

                            @if ($service?->discount_price)
                                <span class="gsv-card__sale">{{ $__ru ? 'Скидка' : 'Sale' }}</span>
                            @endif

                            <button type="button" @class(['tg-listing-item-wishlist gsv-card__fav', 'active' => $service?->my_wishlist_exists == 1])
                                data-url="{{ route('user.wishlist.store') }}"
                                onclick="addToWishlist({{ $service->id }}, this, 'service')"
                                aria-label="{{ $__ru ? 'В избранное' : 'Add to wishlist' }}">
                                <svg width="18" height="16" viewBox="0 0 20 18" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                    <path d="M10.5167 16.3416C10.2334 16.4416 9.76675 16.4416 9.48341 16.3416C7.06675 15.5166 1.66675 12.075 1.66675 6.24165C1.66675 3.66665 3.74175 1.58331 6.30008 1.58331C7.81675 1.58331 9.15841 2.31665 10.0001 3.44998C10.8417 2.31665 12.1917 1.58331 13.7001 1.58331C16.2584 1.58331 18.3334 3.66665 18.3334 6.24165C18.3334 12.075 12.9334 15.5166 10.5167 16.3416Z"
                                        stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>
                        </div>

                        <div class="gsv-card__body">
                            @if ($__location)
                                <div class="gsv-card__loc" title="{{ $__location }}">
                                    <svg width="12" height="15" viewBox="0 0 13 16" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                        <path d="M12.3329 6.7071C12.3329 11.2324 6.55512 15.1111 6.55512 15.1111C6.55512 15.1111 0.777344 11.2324 0.777344 6.7071C0.777344 5.16402 1.38607 3.68414 2.46962 2.59302C3.55316 1.5019 5.02276 0.888916 6.55512 0.888916C8.08748 0.888916 9.55708 1.5019 10.6406 2.59302C11.7242 3.68414 12.3329 5.16402 12.3329 6.7071Z" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" />
                                        <path d="M6.55512 8.64649C7.61878 8.64649 8.48105 7.7782 8.48105 6.7071C8.48105 5.636 7.61878 4.7677 6.55512 4.7677C5.49146 4.7677 4.6292 5.636 4.6292 6.7071C4.6292 7.7782 5.49146 8.64649 6.55512 8.64649Z" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <span>{{ $__location }}</span>
                                </div>
                            @endif

                            <h3 class="gsv-card__title">
                                <a href="{{ $__url }}">{{ $__title }}</a>
                            </h3>

                            <div class="gsv-card__rating">
                                @if ($__revCount > 0 && $__revAvg !== null)
                                    <span class="gsv-card__score">{{ number_format((float) $__revAvg, 1) }}</span>
                                    <span class="gsv-card__stars" aria-hidden="true">
                                        @foreach (range(1, 5) as $star)
                                            <i class="fa-solid fa-star @if (round((float) $__revAvg) >= $star) is-on @endif"></i>
                                        @endforeach
                                    </span>
                                    <span class="gsv-card__reviews">{{ $__ru ? \Modules\TourBooking\App\Models\Review::countLabel($__revCount) : $__revCount . ' ' . ($__revCount === 1 ? 'review' : 'reviews') }}</span>
                                @else
                                    <span class="gsv-card__reviews">{{ $__ru ? 'Пока без отзывов' : 'No reviews yet' }}</span>
                                @endif
                            </div>

                            <div class="gsv-card__footer">
                                <div class="gsv-card__price">
                                    @if ($__from)
                                        <span class="gsv-card__price-from">{{ $__ru ? 'от' : 'from' }}</span>
                                        <span class="gsv-card__price-val">{!! currency_span($__from) !!}</span>
                                        <span class="gsv-card__price-note">{{ \Modules\TourBooking\App\Services\FromPrice::shortLabel($service) }}</span>
                                    @else
                                        <span class="gsv-card__price-val gsv-card__price-val--ask">{{ $__ru ? 'Цена по запросу' : 'Price on request' }}</span>
                                    @endif
                                </div>
                                <a class="gsv-card__cta" href="{{ $__url }}">
                                    {{ $__ru ? 'Подробнее' : 'View details' }}
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </a>
                            </div>

                            <div class="gsv-card__tools">
                                <button type="button" class="gs-compare-btn gsv-compare" data-slug="{{ $service->slug }}" data-title="{{ $__title }}" aria-pressed="false" title="Сравнить цены, лечение, процедуры, питание и трансфер (до 3 санаториев)"><span class="gs-compare-box"></span><span class="gs-compare-label">Сравнить</span></button>
                            </div>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        <div class="gsv-pagination">
            @include('components.front.custom-pagination', ['items' => $allServices])
        </div>
    </div>
@else
    <div class="gsv-empty">
        <div class="gsv-empty__icon" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="2"/><path d="m20 20-3.5-3.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        </div>
        <h3 class="gsv-empty__title">{{ $__ru ? 'Ничего не найдено' : 'Nothing found' }}</h3>
        <p class="gsv-empty__text">{{ $__ru ? 'Попробуйте изменить фильтры или напишите нам — подберём санаторий бесплатно.' : 'Try changing the filters or contact us — we will find a sanatorium for free.' }}</p>
    </div>
@endif
