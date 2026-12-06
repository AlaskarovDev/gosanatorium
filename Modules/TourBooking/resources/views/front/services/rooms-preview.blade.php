{{--
    Rooms right on the sanatorium page (photo, guests, area, bed, main amenities), like the big catalogues do.
    Prices depend on dates and guests, so they stay on the room selection page: every button leads there.
--}}
@php
    $rpRooms = $service->rooms()->where('status', true)->with(['media' => fn ($q) => $q->orderBy('display_order')])->get();
    $rpUrl = route('front.tourbooking.rooms.selection', $service->slug);
    $rpPlural = function ($n, $one, $few, $many) {
        $n = (int) $n;
        if ($n % 10 === 1 && $n % 100 !== 11) {
            return $one;
        }
        if ($n % 10 >= 2 && $n % 10 <= 4 && ($n % 100 < 10 || $n % 100 >= 20)) {
            return $few;
        }
        return $many;
    };
@endphp
@if($rpRooms->isNotEmpty())
@once
<style>
    .gs-rooms__head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .gs-rooms__count { font-size: 14px; color: var(--text-secondary); }
    .gs-rooms__note { margin: 4px 0 20px; font-size: 14px; color: var(--text-secondary); }
    .gs-rooms__list { display: grid; gap: 16px; }
    .gs-room { display: grid; grid-template-columns: 220px minmax(0, 1fr) auto; gap: 20px; align-items: start;
        padding: 12px; border: 1px solid var(--border); border-radius: var(--radius-lg); background: #fff;
        transition: border-color .2s ease, box-shadow .2s ease; }
    .gs-room:hover { border-color: #99d8cf; box-shadow: 0 6px 20px rgba(15, 95, 84, .08); }
    .gs-room__media { position: relative; display: block; aspect-ratio: 4 / 3; border-radius: var(--radius-md); overflow: hidden; background: var(--bg-tertiary); }
    .gs-room__media img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .gs-room__noimg { display: flex; width: 100%; height: 100%; align-items: center; justify-content: center; color: var(--text-muted); font-size: 32px; }
    .gs-room__photos { position: absolute; right: 8px; bottom: 8px; padding: 2px 8px; border-radius: 999px; background: rgba(15, 23, 42, .7); color: #fff; font-size: 12px; }
    .gs-room__name { font-family: 'DM Sans', sans-serif; font-size: 18px; font-weight: 700; margin: 0 0 8px; }
    .gs-room__name a { color: var(--text-primary); text-decoration: none; }
    .gs-room__name a:hover { color: #0f766e; }
    .gs-room__facts { display: flex; flex-wrap: wrap; gap: 6px 16px; list-style: none; margin: 0 0 12px; padding: 0; font-size: 14px; color: var(--text-secondary); }
    .gs-room__facts i { color: #0f766e; margin-right: 4px; }
    .gs-room__chips { display: flex; flex-wrap: wrap; gap: 6px; list-style: none; margin: 0; padding: 0; }
    .gs-room__chips li { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border: 1px solid var(--border); border-radius: 999px; font-size: 13px; color: var(--text-secondary); background: var(--bg-secondary); }
    .gs-room__chips li i { font-size: 10px; color: #0f766e; }
    .gs-room__chips .gs-room__more { color: #0f766e; font-weight: 600; background: #e6f4f1; border-color: #cde9e3; }
    .gs-room__cta { align-self: center; }
    .gs-room__btn { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; padding: 10px 18px; border-radius: var(--radius-md);
        background: #0f5f54; color: #fff; font-weight: 600; font-size: 15px; white-space: nowrap; text-decoration: none; transition: background .2s ease; }
    .gs-room__btn:hover, .gs-room__btn:focus-visible { background: #0b4a41; color: #fff; }
    @media (max-width: 991px) {
        .gs-room { grid-template-columns: 180px minmax(0, 1fr); }
        .gs-room__cta { grid-column: 1 / -1; }
        .gs-room__btn { width: 100%; justify-content: center; }
    }
    @media (max-width: 575px) {
        .gs-room { grid-template-columns: 1fr; gap: 12px; }
        .gs-room__media { aspect-ratio: 16 / 9; }
    }
    .gs-rooms__list:not(.is-open) .gs-room--extra { display: none; }
    .gs-rooms__toggle { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; min-height: 44px; margin-top: 16px;
        padding: 10px 18px; border: 1px solid #cde9e3; border-radius: var(--radius-md); background: #e6f4f1; color: #0f5f54;
        font-weight: 600; font-size: 15px; cursor: pointer; transition: background .2s ease; }
    .gs-rooms__toggle:hover, .gs-rooms__toggle:focus-visible { background: #d4ede8; }
    .gs-rooms__toggle i { transition: transform .2s ease; }
    .gs-rooms__toggle[aria-expanded="true"] i { transform: rotate(180deg); }
    @media (prefers-reduced-motion: reduce) { .gs-room, .gs-room__btn, .gs-rooms__toggle, .gs-rooms__toggle i { transition: none; } }
</style>
@endonce
    <div class="card gs-rooms" data-aos="fade-up" id="section-rooms">
        <div class="card__icon"><i class="fa-solid fa-bed"></i></div>
        <div class="gs-rooms__head">
            <h2 class="card__title">Номера</h2>
            <span class="gs-rooms__count">{{ $rpRooms->count() }} {{ $rpPlural($rpRooms->count(), 'категория', 'категории', 'категорий') }}</span>
        </div>
        <p class="gs-rooms__note">Цена зависит от дат и числа гостей: выберите номер, укажите даты, и мы сразу покажем стоимость.</p>
        <div class="gs-rooms__list" id="gs-rooms-list">
            @foreach($rpRooms as $rpRoom)
                @php
                    $rpImgs = $rpRoom->media->where('media_type', 'image');
                    $rpImg = $rpImgs->firstWhere('is_thumbnail', true) ?? $rpImgs->first();
                    $rpPath = $rpImg->file_path ?? ($rpRoom->getAttributes()['thumbnail'] ?? null);
                    $rpFeatures = array_values(array_filter(array_map(
                        fn ($f) => is_string($f) ? trim($f) : '',
                        is_array($rpRoom->features_list) ? $rpRoom->features_list : []
                    )));
                    // area and guests are already in the facts line; long admin sentences are cut so the card stays short
                    $rpFeatures = array_values(array_filter($rpFeatures, fn ($f) => ! preg_match('/^(площадь|area)\b|\bгост(ь|я|ей)\b/iu', $f)));
                    $rpGuests = (int) ($rpRoom->max_guests ?: 0);
                    $rpBed = $rpRoom->bed_type ? \Modules\TourBooking\App\Models\Room::bedTypeLabel($rpRoom->bed_type) : '';
                @endphp
                <article class="gs-room{{ $loop->index >= 2 ? ' gs-room--extra' : '' }}">
                    <a href="{{ $rpUrl }}" class="gs-room__media" tabindex="-1" aria-hidden="true">
                        @if($rpPath)
                            <img {!! img_attrs($rpPath, $rpRoom->name, ['sizes' => '(max-width: 767px) 100vw, 240px']) !!}>
                        @else
                            <span class="gs-room__noimg"><i class="fa-solid fa-bed"></i></span>
                        @endif
                        @if($rpImgs->count() > 1)
                            <span class="gs-room__photos"><i class="fa-regular fa-images"></i> {{ $rpImgs->count() }}</span>
                        @endif
                    </a>
                    <div class="gs-room__body">
                        <h3 class="gs-room__name"><a href="{{ $rpUrl }}">{{ $rpRoom->name }}</a></h3>
                        <ul class="gs-room__facts">
                            @if($rpGuests > 0)
                                <li><i class="fa-solid fa-user-group"></i> до {{ $rpGuests }} {{ $rpPlural($rpGuests, 'гостя', 'гостей', 'гостей') }}</li>
                            @endif
                            @if((int) $rpRoom->room_size > 0)
                                <li><i class="fa-solid fa-ruler-combined"></i> {{ (int) $rpRoom->room_size }} м²</li>
                            @endif
                            @if($rpBed !== '')
                                <li><i class="fa-solid fa-bed"></i> {{ $rpBed }}</li>
                            @endif
                        </ul>
                        @if(count($rpFeatures))
                            <ul class="gs-room__chips">
                                @foreach(array_slice($rpFeatures, 0, 4) as $rpF)
                                    <li title="{{ $rpF }}"><i class="fa-solid fa-check"></i>{{ \Illuminate\Support\Str::limit($rpF, 34) }}</li>
                                @endforeach
                                @if(count($rpFeatures) > 4)
                                    <li class="gs-room__more">ещё {{ count($rpFeatures) - 4 }}</li>
                                @endif
                            </ul>
                        @endif
                    </div>
                    <div class="gs-room__cta">
                        <a href="{{ $rpUrl }}" class="gs-room__btn">Цены и даты <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </article>
            @endforeach
        </div>
        @if($rpRooms->count() > 2)
            <button type="button" class="gs-rooms__toggle" aria-controls="gs-rooms-list" aria-expanded="false"
                    data-more="Показать все номера ({{ $rpRooms->count() }})" data-less="Свернуть"
                    onclick="var l=document.getElementById('gs-rooms-list'),o=l.classList.toggle('is-open');this.setAttribute('aria-expanded',o);this.querySelector('span').textContent=o?this.dataset.less:this.dataset.more;if(!o)l.closest('.gs-rooms').scrollIntoView({block:'start'});">
                <span>Показать все номера ({{ $rpRooms->count() }})</span> <i class="fa-solid fa-chevron-down"></i>
            </button>
        @endif
    </div>
@endif
