@php
    $theme1_service_type = serviceTypeTab();
    $theme1_destinations = destinations();
    
    // Get all active services for autocomplete
    $autocomplete_services = \Modules\TourBooking\App\Models\Service::where('status', true)
        ->with(['translation:id,service_id,title', 'destination:id,name'])
        ->orderBy('is_featured', 'desc')
        ->orderBy('is_popular', 'desc')
        ->limit(50)
        ->get()
        ->map(function($service) {
            return [
                'id' => $service->id,
                'title' => $service->translation?->title ?? 'N/A',
                'location' => $service->destination?->name ?? $service->location ?? '',
                'slug' => $service->slug,
                'url' => route('front.tourbooking.services.show', ['slug' => $service->slug]),
                'service_type_id' => $service->service_type_id,
                'destination_id' => $service->destination_id,
            ];
        });
    
    // Get all active destinations for autocomplete
    $autocomplete_destinations = \Modules\TourBooking\App\Models\Destination::where('status', true)
        ->orderBy('is_featured', 'desc')
        ->orderBy('name', 'asc')
        ->get()
        ->map(function($dest) {
            return [
                'id' => $dest->id,
                'name' => $dest->name,
                'country' => $dest->country ?? ''
            ];
        });
    
    // All active sanatoriums/hotels for the transfer destination dropdown
    $transfer_sanatoriums = \Modules\TourBooking\App\Models\Service::where('status', true)
        ->with(['translation:id,service_id,title', 'destination:id,name'])
        ->get()
        ->map(fn($s) => ['name' => $s->translation?->title ?? '', 'location' => $s->destination?->name ?? ''])
        ->filter(fn($s) => $s['name'] !== '')
        ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
        ->values();

    // ===== Transfer marşrutlarını al =====
    $transfer_routes = [];
    if (class_exists(\Modules\TourBooking\App\Models\TransferRoute::class)) {
        $transfer_routes = \Modules\TourBooking\App\Models\TransferRoute::where('status', true)
            ->orderBy('display_order', 'asc')
            ->get()
            ->map(function($route) {
                return [
                    'id' => $route->id,
                    'name' => $route->from_location . ' → ' . $route->to_location,
                    'from' => $route->from_location,
                    'to' => $route->to_location,
                    'price' => $route->base_price,
                    'duration' => $route->duration_minutes
                ];
            });
    }
    
    // Transfer service type ID-sini tap
    $transfer_type_ids = \Modules\TourBooking\App\Models\ServiceType::where('status', true)
        ->where(function($q) {
            $q->where('slug', 'like', '%transfer%')
              ->orWhere('name', 'like', '%transfer%')
              ->orWhere('name', 'like', '%Трансфер%');
        })
        ->pluck('id')
        ->toArray();
@endphp

@if ($theme1_service_type->count() > 0)
    <!-- tg-booking-form-area-start -->
    <style>
        .tg-booking-form-tabs {
            padding-top: 10px !important;
            padding-bottom: 6px !important;
            margin-bottom: 24px !important;
        }
        .tg-booking-form-tabs .nav-links {
            padding-bottom: 16px !important;
            padding-top: 8px !important;
        }
    </style>
    <div class="tg-booking-form-area tg-booking-form-space pb-105">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="tg-booking-form-wrap">
                        <div class="tg-booking-form-tabs">
                            <div class="nav nav-tab justify-content-center" id="nav-tab" role="tablist">
                                @foreach ($theme1_service_type as $key => $service_type)
                                    <button @class(['nav-links', 'active' => $loop->first])
                                        id="service_type-{{ $service_type->id }}-tab" data-bs-toggle="tab"
                                        data-bs-target="#service_type-{{ $service_type->id }}" type="button"
                                        role="tab" aria-controls="service_type-{{ $service_type->id }}"
                                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                        data-service-type-id="{{ $service_type->id }}"
                                        data-is-transfer="{{ in_array($service_type->id, $transfer_type_ids) ? 'true' : 'false' }}">
                                        <span class="borders"></span>
                                        <span class="icon">
                                            @if ($service_type->image)
                                                <img width="19" height="12" src="{{ asset($service_type->image) }}" alt="">
                                            @elseif ($service_type->icon)
                                                <i class="{{ $service_type->icon }}"></i>
                                            @else
                                                @if(in_array($service_type->id, $transfer_type_ids))
                                                    <i class="fa-solid fa-bus"></i>
                                                @else
                                                    <i class="fa-solid fa-bed"></i>
                                                @endif
                                            @endif
                                        </span>
                                        <span>{{ $service_type->name }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                        <div class="tab-content" id="nav-tabContent">
                            @foreach ($theme1_service_type as $key => $service_type)
                                @php
                                    $isTransferType = in_array($service_type->id, $transfer_type_ids);
                                @endphp
                                <div @class(['tab-pane fade', 'show active' => $loop->first]) id="service_type-{{ $service_type->id }}"
                                    role="tabpanel" aria-labelledby="service_type-{{ $service_type->id }}-tab"
                                    tabindex="0">
                                    <div class="tg-booking-form-item">
                                        
                                        @if($isTransferType)
                                            {{-- ==================== TRANSFER FORM ==================== --}}
<form x-data="transferBookingForm()" x-init="initForm()" @submit.prevent="submitForm" class="gstrf-form" novalidate>
<style>
.gstrf-card{background:#fff !important;border-radius:16px !important;box-shadow:0 4px 24px rgba(0,0,0,0.10) !important;padding:28px 32px !important;text-align:left}
.gstrf-dir{display:flex !important;gap:10px;margin-bottom:18px;flex-wrap:wrap}
.gstrf-dir-btn{border:1.5px solid #ddd !important;background:transparent !important;color:#666 !important;border-radius:50px !important;padding:8px 20px !important;font-size:14px !important;font-weight:400 !important;cursor:pointer;line-height:1.3}
.gstrf-dir-btn.active{border:2px solid #1a9e87 !important;color:#1a9e87 !important;background:transparent !important;font-weight:500 !important}
.gstrf-row{display:grid !important;grid-template-columns:1fr 40px 1fr !important;align-items:end !important;gap:0 !important;margin-bottom:14px}
.gstrf-row-3{grid-template-columns:1fr 1fr 1fr !important;gap:16px !important;align-items:start !important}
.gstrf-field{min-width:0;position:relative}
.gstrf-label{display:block;font-size:12px !important;font-weight:400 !important;color:#8a8a8a !important;margin:0 0 6px !important;line-height:16px !important;height:16px;text-transform:none !important;letter-spacing:0.3px !important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.gstrf-form input.gstrf-input{display:block !important;width:100% !important;border:1px solid #e3e3e3 !important;border-radius:10px !important;padding:0 40px 0 16px !important;margin:0 !important;font-size:15px !important;background:#fff !important;height:52px !important;line-height:50px !important;color:#222 !important;outline:none !important;box-sizing:border-box !important;box-shadow:none !important;cursor:text}
.gstrf-form input.gstrf-input::placeholder{color:#9a9a9a !important;opacity:1}
.gstrf-form input.gstrf-input[readonly]{cursor:pointer}
.gstrf-form input.gstrf-input:focus{border-color:#1a9e87 !important;box-shadow:0 0 0 3px rgba(26,158,135,0.12) !important}
.gstrf-form .gstrf-err input.gstrf-input{border-color:#e05252 !important}
.gstrf-form input[type="time"].gstrf-input{padding-right:12px !important}
.gstrf-form input[type="time"].gstrf-input::-webkit-calendar-picker-indicator{opacity:.55;cursor:pointer}
.gstrf-swap{width:40px !important;height:52px !important;border:none !important;background:transparent !important;color:#1a9e87 !important;font-size:18px !important;cursor:pointer;padding:0 !important;line-height:1;border-radius:0 !important}
.gstrf-icon-wrap{position:relative}
.gstrf-icon-wrap .gstrf-icon{position:absolute;right:14px;top:50%;transform:translateY(-50%);pointer-events:none;color:#888;font-size:14px}
.gstrf-pax{display:flex !important;align-items:center;justify-content:space-between;border:1px solid #e3e3e3 !important;border-radius:10px !important;padding:0 10px !important;height:52px !important;box-sizing:border-box !important;font-size:15px !important;background:#fff !important}
.gstrf-pax button{width:34px;height:34px;border-radius:50% !important;border:1px solid #1a9e87 !important;background:#fff !important;color:#1a9e87 !important;font-size:18px;line-height:1;cursor:pointer;padding:0 !important}
.gstrf-pax button:disabled{opacity:.35;cursor:default}
.gstrf-pax span{font-size:15px;font-weight:600;color:#222}
.gstrf-msg{font-size:12px;color:#e05252;margin-top:5px;line-height:1.3}
.gstrf-help{text-align:center;font-size:13px !important;color:#777 !important;margin:2px 0 0;line-height:1.45}
.gstrf-help b{color:#1a9e87;font-weight:600}
.gstrf-submit{display:block;width:100% !important;margin-top:16px;border:0 !important;border-radius:12px !important;height:54px !important;padding:0 20px !important;font-size:16px !important;font-weight:600 !important;letter-spacing:0.2px !important;color:#fff !important;cursor:pointer;background:linear-gradient(135deg,#1a9e87,#2ec4a9) !important}
.gstrf-submit.gstrf-wa{background:linear-gradient(135deg,#1fa855,#25d366) !important}
.gstrf-dd{position:absolute;left:0;right:0;top:100%;z-index:50;background:#fff;border:1px solid #e0e0e0;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.1);max-height:260px;overflow:auto;margin-top:4px}
.gstrf-dd div{padding:10px 14px;cursor:pointer;font-size:14px;color:#333;line-height:1.35}
.gstrf-dd div small{display:block;color:#888;font-size:12px}
.gstrf-dd div:hover{background:#f2faf8;color:#1a9e87}
.gstrf-dd .gstrf-dd-h{font-size:11px;color:#999;text-transform:uppercase;letter-spacing:.5px;cursor:default;padding:8px 14px 4px}
.gstrf-dd .gstrf-dd-h:hover{background:#fff;color:#999}
@media (max-width:767px){.gstrf-row,.gstrf-row-3{grid-template-columns:1fr !important;gap:12px !important}.gstrf-swap{justify-self:center;height:32px !important;transform:rotate(90deg)}.gstrf-card{padding:20px 16px !important}}
</style>
<div class="gstrf-card">
    <div class="gstrf-dir">
        <button type="button" class="gstrf-dir-btn" :class="{active: direction==='from'}" @click="setDirection('from')">Из аэропорта</button>
        <button type="button" class="gstrf-dir-btn" :class="{active: direction==='to'}" @click="setDirection('to')">До аэропорта</button>
    </div>

    <div class="gstrf-row">
        {{-- Left: airport (from) or place (to) --}}
        <div class="gstrf-field" x-ref="leftWrap" :class="{'gstrf-err': errors.left}">
            <label class="gstrf-label" x-text="direction==='from' ? 'Аэропорт прилёта' : 'Откуда забрать'">Аэропорт прилёта</label>
            <input type="text" class="gstrf-input" x-model="leftValue" autocomplete="off"
                   @input="leftOpen = true; errors.left = ''" @focus="leftOpen = true" @keydown.escape="leftOpen = false"
                   :placeholder="direction==='from' ? 'Например, Гянджа (GNJ)' : 'Санаторий, отель или адрес'">
            <div class="gstrf-dd" x-show="leftOpen && listFor('left').length" x-cloak>
                <template x-for="o in listFor('left')" :key="o.key">
                    <div :class="o.header ? 'gstrf-dd-h' : ''" @mousedown.prevent="o.header || pick('left', o)">
                        <span x-text="o.label"></span>
                        <small x-show="o.sub" x-text="o.sub"></small>
                    </div>
                </template>
            </div>
            <div class="gstrf-msg" x-show="errors.left" x-text="errors.left" x-cloak></div>
        </div>
        <button type="button" class="gstrf-swap" @click="swapDirection()" aria-label="Поменять направление">⇄</button>
        {{-- Right: place (from) or airport (to) --}}
        <div class="gstrf-field" x-ref="rightWrap" :class="{'gstrf-err': errors.right}">
            <label class="gstrf-label" x-text="direction==='from' ? 'Куда отвезти' : 'Аэропорт вылета'">Куда отвезти</label>
            <input type="text" class="gstrf-input" x-model="rightValue" autocomplete="off"
                   @input="rightOpen = true; errors.right = ''" @focus="rightOpen = true" @keydown.escape="rightOpen = false"
                   :placeholder="direction==='from' ? 'Санаторий, отель или адрес' : 'Например, Баку (GYD)'">
            <div class="gstrf-dd" x-show="rightOpen && listFor('right').length" x-cloak>
                <template x-for="o in listFor('right')" :key="o.key">
                    <div :class="o.header ? 'gstrf-dd-h' : ''" @mousedown.prevent="o.header || pick('right', o)">
                        <span x-text="o.label"></span>
                        <small x-show="o.sub" x-text="o.sub"></small>
                    </div>
                </template>
            </div>
            <div class="gstrf-msg" x-show="errors.right" x-text="errors.right" x-cloak></div>
        </div>
    </div>

    <div class="gstrf-row gstrf-row-3">
        <div class="gstrf-field" :class="{'gstrf-err': errors.date}">
            <label class="gstrf-label" x-text="direction==='from' ? 'Дата встречи' : 'Дата поездки'">Дата встречи</label>
            <div class="gstrf-icon-wrap">
                <input type="text" id="transferDatePicker-{{ $service_type->id }}" class="gstrf-input gstrf-date"
                       placeholder="Выберите дату" readonly>
                <span class="gstrf-icon"><i class="fa-regular fa-calendar"></i></span>
            </div>
            <div class="gstrf-msg" x-show="errors.date" x-text="errors.date" x-cloak></div>
        </div>
        <div class="gstrf-field">
            <label class="gstrf-label" x-text="direction==='from' ? 'Время прилёта' : 'Время подачи'">Время прилёта</label>
            <input type="time" class="gstrf-input" x-model="transfer_time" step="300">
        </div>
        <div class="gstrf-field">
            <label class="gstrf-label">Пассажиры · взрослые и дети</label>
            <div class="gstrf-pax">
                <button type="button" @click="decrementPassengers()" :disabled="passengers <= 1" aria-label="Меньше">−</button>
                <span x-text="passengers">1</span>
                <button type="button" @click="incrementPassengers()" :disabled="passengers >= 20" aria-label="Больше">+</button>
            </div>
        </div>
    </div>

    <p class="gstrf-help" x-show="!matchedRoute()">Встреча в аэропорту и поездка до санатория, отеля или указанного адреса.</p>
    <p class="gstrf-help" x-show="matchedRoute()" x-cloak>Маршрут: <b x-text="matchedRoute() ? matchedRoute().from + ' → ' + matchedRoute().to : ''"></b>. Далее выберите автомобиль.</p>
    <p class="gstrf-help" x-show="!matchedRoute() && leftValue && rightValue" x-cloak>Для этого направления цену подберёт консультант — заявка уйдёт в WhatsApp.</p>

    <button type="submit" class="gstrf-submit" :class="{'gstrf-wa': !matchedRoute() && leftValue && rightValue}"
            x-text="(!matchedRoute() && leftValue && rightValue) ? 'Запросить трансфер в WhatsApp →' : 'Подобрать трансфер →'">Подобрать трансфер →</button>
    {{-- Georgian airport routes: fixed prices or «Рассчитать трансфер» → GoTrip --}}
    @include('partials.georgia-transfers', ['gtClass' => 'gs-gt--home', 'gtTitle' => 'Трансферы в Грузии'])
</div>
</form>
                                            {{-- ==================== TRANSFER FORM END ==================== --}}
                                        @else
                                            {{-- ==================== SANATORIUM/HOTEL FORM ==================== --}}
                                            {{-- 06.12.2026: sanatoriy.com nümunəsi — Страна → Регион → Санаторий, ayrıca Дата заезда / Дата выезда,
                                                 Взрослые / Дети və enli "Найти санаторий" düyməsi, hamısı tək ağ kartda --}}
                                            @php $gs_ru = app()->getLocale() !== 'en'; @endphp
                                            <form x-data="gsSearchForm({{ $service_type->id }})" x-init="initForm()" @submit.prevent="submitForm" class="gsrch-form" novalidate>
                                                <div class="gsrch-card">
                                                    <div class="gsrch-grid gsrch-grid--3">
                                                        <label class="gsrch-field">
                                                            <span class="gsrch-label">{{ $gs_ru ? 'Страна' : 'Country' }}</span>
                                                            <span class="gsrch-control">
                                                                <svg class="gsrch-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                                                                <select class="gsrch-select" x-model="country" @change="onCountry()">
                                                                    <option value="">{{ $gs_ru ? 'Все' : 'All' }}</option>
                                                                    <template x-for="c in countries" :key="c"><option :value="c" x-text="c"></option></template>
                                                                </select>
                                                            </span>
                                                        </label>
                                                        <label class="gsrch-field">
                                                            <span class="gsrch-label">{{ $gs_ru ? 'Регион' : 'Region' }}</span>
                                                            <span class="gsrch-control">
                                                                <svg class="gsrch-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7l6-3 6 3 6-3v13l-6 3-6-3-6 3z"/><path d="M9 4v13M15 7v13"/></svg>
                                                                <select class="gsrch-select" x-model="region" @change="onRegion()">
                                                                    <option value="">{{ $gs_ru ? 'Все' : 'All' }}</option>
                                                                    <template x-for="r in regions()" :key="r.id"><option :value="String(r.id)" x-text="r.region"></option></template>
                                                                </select>
                                                            </span>
                                                        </label>
                                                        <label class="gsrch-field">
                                                            <span class="gsrch-label">{{ $gs_ru ? 'Санаторий' : 'Sanatorium' }}</span>
                                                            <span class="gsrch-control">
                                                                <svg class="gsrch-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="1.5"/><path d="M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1M10.5 21v-3h3v3"/></svg>
                                                                <select class="gsrch-select" x-model="serviceId">
                                                                    <option value="">{{ $gs_ru ? 'Все' : 'All' }}</option>
                                                                    <template x-for="s in sanatoriums()" :key="s.id"><option :value="String(s.id)" x-text="s.title"></option></template>
                                                                </select>
                                                            </span>
                                                        </label>
                                                    </div>
                                                    <div class="gsrch-grid gsrch-grid--4">
                                                        <label class="gsrch-field">
                                                            <span class="gsrch-label">{{ $gs_ru ? 'Дата заезда' : 'Check-in' }}</span>
                                                            <span class="gsrch-control">
                                                                <svg class="gsrch-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M8 3v4M16 3v4M3.5 10h17M8 14h2M14 14h2M8 17h2"/></svg>
                                                                <input type="text" class="gsrch-input gsrch-date-in" placeholder="{{ $gs_ru ? 'дд.мм.гггг' : 'dd.mm.yyyy' }}" readonly>
                                                            </span>
                                                        </label>
                                                        <label class="gsrch-field">
                                                            <span class="gsrch-label">{{ $gs_ru ? 'Дата выезда' : 'Check-out' }}</span>
                                                            <span class="gsrch-control">
                                                                <svg class="gsrch-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M8 3v4M16 3v4M3.5 10h17M8 14h2M14 14h2M8 17h2"/></svg>
                                                                <input type="text" class="gsrch-input gsrch-date-out" placeholder="{{ $gs_ru ? 'дд.мм.гггг' : 'dd.mm.yyyy' }}" readonly>
                                                            </span>
                                                        </label>
                                                        <label class="gsrch-field">
                                                            <span class="gsrch-label">{{ $gs_ru ? 'Гости' : 'Guests' }}</span>
                                                            <span class="gsrch-control">
                                                                <svg class="gsrch-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/></svg>
                                                                <select class="gsrch-select" x-model.number="adults" aria-label="{{ $gs_ru ? 'Взрослые' : 'Adults' }}">
                                                                    @for ($i = 1; $i <= 10; $i++)
                                                                        <option value="{{ $i }}">{{ $i }} {{ $gs_ru ? ($i === 1 ? 'Взрослый' : 'Взрослых') : ($i === 1 ? 'Adult' : 'Adults') }}</option>
                                                                    @endfor
                                                                </select>
                                                            </span>
                                                        </label>
                                                        <label class="gsrch-field">
                                                            <span class="gsrch-label gsrch-label--ghost" aria-hidden="true">&nbsp;</span>
                                                            <span class="gsrch-control">
                                                                <svg class="gsrch-ico" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="6" r="3"/><path d="M8 21v-6l-2-4 6 1 6-1-2 4v6M10 21v-4h4v4"/></svg>
                                                                <select class="gsrch-select" x-model.number="children" aria-label="{{ $gs_ru ? 'Дети' : 'Children' }}">
                                                                    @for ($i = 0; $i <= 6; $i++)
                                                                        <option value="{{ $i }}">{{ $i }} {{ $gs_ru ? ($i === 1 ? 'Ребёнок' : ($i >= 2 && $i <= 4 ? 'Ребёнка' : 'Детей')) : ($i === 1 ? 'Child' : 'Children') }}</option>
                                                                    @endfor
                                                                </select>
                                                            </span>
                                                        </label>
                                                    </div>
                                                    <button class="gsrch-submit" type="submit">
                                                        <svg width="20" height="20" viewBox="0 0 14 14" fill="none" aria-hidden="true"><path d="M13.2218 13.2222L10.5188 10.5192M12.1959 6.48705C12.1959 9.6402 9.63977 12.1963 6.48662 12.1963C3.33348 12.1963 0.777344 9.6402 0.777344 6.48705C0.777344 3.33391 3.33348 0.777771 6.48662 0.777771C9.63977 0.777771 12.1959 3.33391 12.1959 6.48705Z" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                                        <span>{{ $gs_ru ? 'Найти санаторий' : 'Find a sanatorium' }}</span>
                                                    </button>
                                                </div>
                                            </form>
                                            {{-- ==================== SANATORIUM/HOTEL FORM END ==================== --}}
                                        @endif
                                        
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- tg-booking-form-area-end -->

    {{-- ========== STYLES ========== --}}
    <style>
        /* Alpine.js Cloak */
        [x-cloak] { display: none !important; }

        /* Form Layout */
        .tg-autocomplete-parent {
            flex: 1;
            min-width: 300px;
            max-width: 500px;
        }
        .tg-daterange-parent {
            flex: 0 0 280px;
        }

        /* ===== AUTOCOMPLETE INPUT ===== */
        .tg-autocomplete-field {
            position: relative;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            cursor: text;
            transition: border-color 0.2s ease;
        }
        .tg-autocomplete-field:hover {
            border-color: #008080;
        }
        .tg-autocomplete-field:focus-within {
            border-color: #008080;
            box-shadow: 0 0 0 2px rgba(0,128,128,0.1);
        }
        .tg-autocomplete-input {
            width: 100%;
            height: 46px;
            padding: 0 35px 0 15px;
            border: none;
            background: transparent;
            font-size: 14px;
            color: #333;
            outline: none;
        }
        .tg-autocomplete-input::placeholder {
            color: #999;
        }
        
        /* FIX: Arrow artıq tıklana bilən olmalıdır */
        .tg-autocomplete-arrow {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: auto;
            cursor: pointer;
            padding: 5px;
            transition: transform 0.2s ease;
        }
        .tg-autocomplete-arrow.open {
            transform: translateY(-50%) rotate(180deg);
        }

        /* ===== AUTOCOMPLETE DROPDOWN ===== */
        .tg-autocomplete-dropdown {
            position: absolute;
            top: calc(100% + 5px);
            left: 0;
            width: 480px;
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 4px;
            box-shadow: 0 6px 24px rgba(0,0,0,0.12);
            z-index: 99999;
            max-height: 380px;
            overflow: hidden;
        }
        
        /* Route dropdown width */
        .tg-route-dropdown {
            width: 400px;
        }

        /* Results Container with Scroll */
        .tg-ac-results {
            max-height: 360px;
            overflow-y: auto;
            overflow-x: hidden;
        }

        /* Scrollbar Styling */
        .tg-ac-results::-webkit-scrollbar {
            width: 8px;
        }
        .tg-ac-results::-webkit-scrollbar-track {
            background: #f5f5f5;
        }
        .tg-ac-results::-webkit-scrollbar-thumb {
            background: #ccc;
            border-radius: 4px;
        }
        .tg-ac-results::-webkit-scrollbar-thumb:hover {
            background: #aaa;
        }

        /* Section */
        .tg-ac-section {
            border-bottom: 1px solid #eee;
        }
        .tg-ac-section:last-child {
            border-bottom: none;
        }

        /* Section Header */
        .tg-ac-section-header {
            position: sticky;
            top: 0;
            background: #fff;
            padding: 12px 16px 8px;
            border-bottom: 2px solid #008080;
            z-index: 1;
        }
        .tg-ac-section-header span {
            color: #008080;
            font-size: 14px;
            font-weight: 600;
        }
        .tg-ac-section-header i {
            margin-right: 8px;
        }

        /* List */
        .tg-ac-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        /* Item */
        .tg-ac-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 16px;
            cursor: pointer;
            border-bottom: 1px solid #f5f5f5;
            transition: background 0.15s ease;
        }
        .tg-ac-item:last-child {
            border-bottom: none;
        }
        .tg-ac-item:hover,
        .tg-ac-item.highlighted {
            background: #f0f9f9;
        }

        /* Icon */
        .tg-ac-icon {
            flex-shrink: 0;
            width: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 2px;
        }
        .tg-ac-icon svg {
            width: 16px;
            height: 16px;
        }

        /* Info */
        .tg-ac-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
            overflow: hidden;
            flex: 1;
        }
        .tg-ac-name {
            font-size: 14px;
            font-weight: 500;
            color: #222;
            line-height: 1.3;
        }
        .tg-ac-location {
            font-size: 12px;
            color: #888;
        }

        /* No Results */
        .tg-ac-no-results {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 40px 20px;
            color: #999;
            font-size: 14px;
            text-align: center;
        }
        .tg-ac-no-results svg {
            opacity: 0.5;
        }
        .tg-ac-no-results-item {
            padding: 20px;
            text-align: center;
            color: #999;
        }

        /* ===== DATE FIELD ===== */
        .tg-date-field {
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 4px;
            display: flex;
            align-items: center;
            transition: border-color 0.2s ease;
        }
        .tg-date-field:hover {
            border-color: #008080;
        }
        .tg-date-field:focus-within {
            border-color: #008080;
            box-shadow: 0 0 0 2px rgba(0,128,128,0.1);
        }
        .daterange-picker,
        .single-date-picker {
            width: 100%;
            height: 46px;
            padding: 0 40px 0 15px;
            border: none;
            background: transparent;
            font-size: 14px;
            color: #333;
            cursor: pointer;
            outline: none;
        }
        .daterange-picker::placeholder,
        .single-date-picker::placeholder {
            color: #999;
        }
        .tg-date-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
        }

        /* ===== Flatpickr — təmiz və yığcam təqvim ===== */
        .flatpickr-calendar {
            width: auto !important;
            border-radius: 14px !important;
            box-shadow: 0 14px 44px rgba(0, 0, 0, 0.18) !important;
            border: none !important;
            padding: 8px !important;
        }
        /* Ölçünü yığcam et (mövcud tema CSS-i böyüdürdü) */
        .flatpickr-days,
        .flatpickr-rContainer { width: auto !important; }
        .dayContainer {
            width: 252px !important;
            min-width: 252px !important;
            max-width: 252px !important;
            padding: 0 !important;
        }
        .flatpickr-day {
            max-width: 36px !important;
            height: 34px !important;
            line-height: 34px !important;
            margin: 1px 0 !important;
            border: none !important;
            border-radius: 8px !important;
            font-size: 13px !important;
            color: #33373d;
        }
        .flatpickr-days { padding: 0 2px; }

        /* Başlıq / aylar */
        .flatpickr-months { padding-bottom: 4px; }
        .flatpickr-current-month { font-size: 15px !important; padding-top: 4px !important; }
        .flatpickr-current-month .cur-month,
        .flatpickr-current-month .numInputWrapper { font-weight: 600; }
        .flatpickr-weekday {
            color: #a0a4ab !important;
            font-size: 11px !important;
            font-weight: 600 !important;
        }
        .flatpickr-months .flatpickr-prev-month svg,
        .flatpickr-months .flatpickr-next-month svg { fill: var(--tg-theme-primary) !important; }

        /* Hover / bugün / seçilmiş */
        .flatpickr-day:hover,
        .flatpickr-day.prevMonthDay:hover,
        .flatpickr-day.nextMonthDay:hover { background: #f1ecfe !important; }
        .flatpickr-day.today {
            border: 1px solid var(--tg-theme-primary) !important;
            color: var(--tg-theme-primary);
        }
        .flatpickr-day.selected,
        .flatpickr-day.startRange,
        .flatpickr-day.endRange {
            background: var(--tg-theme-primary) !important;
            border-color: var(--tg-theme-primary) !important;
            color: #fff !important;
            box-shadow: none !important;
        }

        /* Aralıq — hamar, açıq bənövşəyi (səliqəsiz zolaqlar getsin) */
        .flatpickr-day.inRange {
            background: #efeafe !important;
            border-color: #efeafe !important;
            color: #33373d !important;
            box-shadow: -2px 0 0 #efeafe, 2px 0 0 #efeafe !important;
        }
        .flatpickr-day.startRange { border-radius: 8px 0 0 8px !important; }
        .flatpickr-day.endRange { border-radius: 0 8px 8px 0 !important; }
        .flatpickr-day.flatpickr-disabled,
        .flatpickr-day.prevMonthDay,
        .flatpickr-day.nextMonthDay { color: #cfd2d6 !important; }


        [x-cloak] { display: none !important; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1199px) {
            .tg-autocomplete-parent {
                flex: 1 1 100%;
                min-width: 200px;
                max-width: none;
            }
            .tg-daterange-parent {
                flex: 1 1 calc(50% - 10px);
                min-width: 200px;
                max-width: none;
            }
            .tg-autocomplete-dropdown,
            .tg-route-dropdown {
                width: 100%;
            }
        }
        @media (max-width: 767px) {
            .tg-booking-form-input-group {
                flex-direction: column;
            }
            .tg-autocomplete-parent,
            .tg-daterange-parent {
                flex: 1 1 100%;
                min-width: 100%;
                max-width: 100%;
                margin-right: 0 !important;
            }
            .tg-autocomplete-dropdown,
            .tg-route-dropdown {
                width: 100%;
                left: 0;
            }
            .tg-booking-form-search-btn {
                width: 100%;
            }
            .tg-booking-form-search-btn .bk-search-button {
                width: 100%;
            }
        }
    </style>

    {{-- ========== JAVASCRIPT DATA ========== --}}
    <script>
        window.autocompleteData = {
            destinations: @json($autocomplete_destinations),
            services: @json($autocomplete_services)
        };
        window.transferRoutesData = @json($transfer_routes);
        window.transferSanatoriumsData = @json($transfer_sanatoriums);
    </script>

    @push('js_section')
        {{-- 
            ╔══════════════════════════════════════════════════════════════╗
            ║  ƏSAS FIX: Alpine function-ları Alpine yüklənmədən ƏVVƏL   ║
            ║  təyin olunur. Dropdown bağlanması üçün manual              ║
            ║  document.addEventListener istifadə olunur.                 ║
            ║  @click.away / @click.outside TAMAMILƏ SİLİNİB.            ║
            ║  Dropdown item-larda @mousedown.prevent istifadə olunur     ║
            ║  ki, input blur olmadan seçim edilsin.                       ║
            ╚══════════════════════════════════════════════════════════════╝
        --}}
        <script>
            // ==================== SANATORIUM/HOTEL BOOKING FORM ====================
            function bookingForm(serviceTypeId) {
                return {
                    // Form Data
                    destination: '',
                    destination_id: '',
                    check_in: '',
                    check_out: '',
                    rooms: 1,
                    adults: 2,
                    children: 0,
                    activeServiceTypeId: serviceTypeId || null,

                    // Autocomplete Data
                    searchQuery: '',
                    showDropdown: false,
                    allDestinations: [],
                    allServices: [],
                    filteredDestinations: [],
                    filteredServices: [],
                    selectedService: null,
                    highlightedIndex: -1,

                    // ===== FIX: initForm - x-init ilə çağırılır =====
                    initForm() {
                        // Data-nı sinxron yüklə
                        this.allDestinations = window.autocompleteData?.destinations || [];
                        var allSvc = window.autocompleteData?.services || [];
                        // Filter services by active service type
                        if (this.activeServiceTypeId) {
                            this.allServices = allSvc.filter(s => s.service_type_id == this.activeServiceTypeId);
                        } else {
                            this.allServices = allSvc;
                        }
                        this.filteredDestinations = this.allDestinations;
                        this.filteredServices = this.allServices.slice(0, 10);
                        
                        // ===== FIX: Manual click outside handler =====
                        // Alpine direktivləri əvəzinə birbaşa document listener
                        const wrapper = this.$refs.autocompleteWrapper;
                        this._onDocClick = (e) => {
                            if (wrapper && !wrapper.contains(e.target)) {
                                this.showDropdown = false;
                            }
                        };
                        document.addEventListener('click', this._onDocClick, true);
                    },

                    // ===== FIX: Sadəcə aç, heç bir toggle/delay yox =====
                    openDropdown() {
                        this.highlightedIndex = -1;
                        
                        if (this.searchQuery.length === 0) {
                            this.filteredDestinations = this.allDestinations;
                            this.filteredServices = this.allServices.slice(0, 10);
                        }
                        
                        // Birbaşa aç - $nextTick yox, setTimeout yox
                        this.showDropdown = true;
                    },

                    // Filter results based on search
                    filterResults() {
                        this.highlightedIndex = -1;
                        this.showDropdown = true;
                        
                        const query = this.searchQuery.toLowerCase().trim();
                        
                        if (query.length === 0) {
                            this.filteredDestinations = this.allDestinations;
                            this.filteredServices = this.allServices.slice(0, 10);
                            return;
                        }
                        
                        this.filteredDestinations = this.allDestinations.filter(dest => 
                            dest.name.toLowerCase().includes(query) || 
                            (dest.country && dest.country.toLowerCase().includes(query))
                        ).slice(0, 5);
                        
                        this.filteredServices = this.allServices.filter(service => 
                            service.title.toLowerCase().includes(query) || 
                            (service.location && service.location.toLowerCase().includes(query))
                        ).slice(0, 15);
                    },

                    // Keyboard navigation
                    navigateDown() {
                        const totalItems = this.filteredDestinations.length + this.filteredServices.length;
                        if (this.highlightedIndex < totalItems - 1) {
                            this.highlightedIndex++;
                        }
                    },
                    navigateUp() {
                        if (this.highlightedIndex > 0) {
                            this.highlightedIndex--;
                        }
                    },
                    selectHighlighted() {
                        if (this.highlightedIndex < 0) return;
                        
                        if (this.highlightedIndex < this.filteredDestinations.length) {
                            const dest = this.filteredDestinations[this.highlightedIndex];
                            this.selectDestination(dest.id, dest.name);
                        } else {
                            const serviceIndex = this.highlightedIndex - this.filteredDestinations.length;
                            const service = this.filteredServices[serviceIndex];
                            this.selectService(service);
                        }
                    },

                    selectDestination(id, name) {
                        this.destination_id = id;
                        this.destination = name;
                        this.searchQuery = name;
                        this.showDropdown = false;
                        this.selectedService = null;
                    },
                    selectService(service) {
                        this.selectedService = service;
                        this.searchQuery = service.title;
                        this.destination = service.location;
                        this.showDropdown = false;
                    },

                    // Room/Guest Methods
                    incrementRooms() { if (this.rooms < 10) this.rooms++; },
                    decrementRooms() { if (this.rooms > 1) this.rooms--; },
                    incrementAdults() { if (this.adults < 20) this.adults++; },
                    decrementAdults() { if (this.adults > 1) this.adults--; },
                    incrementChildren() { if (this.children < 10) this.children++; },
                    decrementChildren() { if (this.children > 0) this.children--; },

                    resetFilters() {
                        this.searchQuery = ''; this.destination = ''; this.destination_id = ''; this.selectedService = null;
                        this.check_in = ''; this.check_out = '';
                        const dp = this.$refs.dateRangePicker;
                        if (dp && dp._flatpickr) { dp._flatpickr.clear(); } else if (dp) { dp.value = ''; }
                        // if we are on the listing page, drop the params from the URL as well
                        if (/\/sanatoriyi\/?$/.test(window.location.pathname) && window.location.search) {
                            window.location.href = window.location.pathname;
                        }
                    },

                    // Form Submit
                    submitForm() {
                        const params = new URLSearchParams();
                        if (this.destination) params.append('destination', this.destination);
                        if (this.destination_id) params.append('destination_id', this.destination_id);
                        if (this.check_in) params.append('check_in', this.check_in);
                        if (this.check_out) params.append('check_out', this.check_out);
                        if (this.rooms) params.append('rooms', this.rooms);
                        if (this.adults) params.append('adults', this.adults);
                        if (this.children) params.append('children', this.children);
                        if (this.activeServiceTypeId) params.append('service_type_ids[]', this.activeServiceTypeId);

                        const baseUrl = window.location.origin;
                        
                        if (this.selectedService && this.selectedService.url) {
                            window.location.href = this.selectedService.url + '?' + params.toString();
                            return;
                        }
                        if ((!this.destination && !this.destination_id)) {
                            const fp = new URLSearchParams();
                            if (this.destination_id) fp.append('destination_id', this.destination_id);
                            if (this.destination) fp.append('destination', this.destination);
                            if (this.check_in) fp.append('check_in', this.check_in);
                            if (this.check_out) fp.append('check_out', this.check_out);
                            const lm = window.location.pathname.match(/^\/(ru|az)(\/|$)/);
                            window.location.href = baseUrl + (lm ? '/' + lm[1] : '/ru') + '/sanatoriyi?' + fp.toString();
                            return;
                        }
                        window.location.href = baseUrl + '/tour-booking/services?' + params.toString();
                    }
                }
            }
            
            // ==================== HOME SEARCH CARD (Страна → Регион → Санаторий) ====================
            // Kurort adı "Нафталан - Азербайджан" / "Боржоми | Грузия" formatındadır: region + ölkə buradan çıxır.
            function gsSplitDestination(name) {
                const parts = (name || '').replace(/\s+/g, ' ').trim().split(/\s+[-–—|]\s+|\s*\|\s*/).filter(Boolean);
                return { region: parts[0] || name, country: parts.length > 1 ? parts[parts.length - 1] : '' };
            }
            window.gsPriorityCountry = @json(priorityCountry());
            function gsSearchForm(serviceTypeId) {
                return {
                    serviceTypeId: serviceTypeId || null,
                    country: '', region: '', serviceId: '',
                    check_in: '', check_out: '',
                    adults: 2, children: 0,
                    dests: [], services: [], countries: [],
                    initForm() {
                        const d = (window.autocompleteData && window.autocompleteData.destinations) || [];
                        this.dests = d.map(x => Object.assign({ id: x.id }, gsSplitDestination(x.name)));
                        const s = (window.autocompleteData && window.autocompleteData.services) || [];
                        this.services = s.filter(x => !this.serviceTypeId || x.service_type_id == this.serviceTypeId)
                            .slice().sort((a, b) => (a.title || '').localeCompare(b.title || '', 'ru'));
                        // Yalnız bu tab-da sanatoriyası olan kurortlar/ölkələr göstərilsin
                        const used = new Set(this.services.map(x => String(x.destination_id)));
                        if (used.size) this.dests = this.dests.filter(x => used.has(String(x.id)));
                        // Priority country (admin «Приоритетная страна», e.g. Грузия) first, then A→Z;
                        // regions: priority country's resorts first (Боржоми, Саирме, Цхалтубо), then the rest A→Z.
                        const pc = (window.gsPriorityCountry || '').toLowerCase();
                        const rank = c => (pc && (c || '').toLowerCase() === pc) ? 0 : 1;
                        this.dests.sort((a, b) => rank(a.country) - rank(b.country) || (a.region || '').localeCompare(b.region || '', 'ru'));
                        this.countries = [...new Set(this.dests.map(x => x.country).filter(Boolean))].sort((a, b) => rank(a) - rank(b) || a.localeCompare(b, 'ru'));
                        const self = this;
                        const inEl = this.$el.querySelector('.gsrch-date-in');
                        const outEl = this.$el.querySelector('.gsrch-date-out');
                        const boot = () => {
                            if (typeof flatpickr === 'undefined' || !inEl || inEl._flatpickr) return;
                            const base = { dateFormat: 'Y-m-d', altInput: true, altFormat: 'd.m.Y', altInputClass: 'gsrch-input', minDate: 'today', disableMobile: true, locale: { firstDayOfWeek: 1 } };
                            const out = flatpickr(outEl, Object.assign({}, base, {
                                onChange(dates, str) { self.check_out = str; },
                            }));
                            flatpickr(inEl, Object.assign({}, base, {
                                onChange(dates, str) {
                                    self.check_in = str;
                                    if (!dates[0]) return;
                                    const next = new Date(dates[0].getTime()); next.setDate(next.getDate() + 1);
                                    out.set('minDate', next);
                                    if (!out.selectedDates[0] || out.selectedDates[0] <= dates[0]) {
                                        out.clear(); self.check_out = '';
                                        setTimeout(() => out.open(), 0);
                                    }
                                },
                            }));
                        };
                        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
                        setTimeout(boot, 600);
                    },
                    regions() { return this.dests.filter(x => !this.country || x.country === this.country); },
                    sanatoriums() {
                        const ids = new Set(this.regions().map(x => String(x.id)));
                        return this.services.filter(s => this.region ? String(s.destination_id) === this.region : (!this.country || ids.has(String(s.destination_id))));
                    },
                    onCountry() { this.region = ''; this.serviceId = ''; },
                    onRegion() { this.serviceId = ''; },
                    submitForm() {
                        const p = new URLSearchParams();
                        if (this.check_in) p.append('check_in', this.check_in);
                        if (this.check_out) p.append('check_out', this.check_out);
                        p.append('adults', this.adults);
                        if (this.children) p.append('children', this.children);
                        const svc = this.services.find(s => String(s.id) === this.serviceId);
                        if (svc && svc.url) { window.location.href = svc.url + '?' + p.toString(); return; }
                        if (this.region) p.append('destination_id', this.region);
                        else if (this.country) p.append('country', this.country);
                        const lm = window.location.pathname.match(/^\/(ru|az|en)(\/|$)/);
                        window.location.href = window.location.origin + (lm ? '/' + lm[1] : '/ru') + '/sanatoriyi?' + p.toString();
                    }
                }
            }

            // ==================== TRANSFER BOOKING FORM ====================
            // Airports: known aliases so "Гянджа", "GNJ", "Баку", "GYD" find the airport routes.
            const GSTRF_AIRPORT_ALIASES = [
                { test: /ganja|g[яa]nd[жz]|гянджа|gəncə|gence|gnj/i, words: 'ganja гянджа gəncə gence gnj' },
                { test: /heydar|aliyev|гейдар|алиев|gyd|baku|баку/i, words: 'heydar aliyev гейдар алиев баку baku bakı gyd' },
            ];
            const GSTRF_WA = '994519158894';
            function gstrfNorm(v) { return (v || '').toString().toLowerCase().replace(/ё/g, 'е').replace(/\s+/g, ' ').trim(); }
            function gstrfAirportWords(name) {
                const a = GSTRF_AIRPORT_ALIASES.find(x => x.test.test(name));
                return gstrfNorm(name + ' ' + (a ? a.words : ''));
            }
            function gstrfAirportShort(name) {
                if (/ganja/i.test(name)) return 'Гянджа (GNJ)';
                if (/heydar|aliyev/i.test(name)) return 'Баку, аэропорт Гейдар Алиев (GYD)';
                return name;
            }

            function transferBookingForm() {
                return {
                    transfer_date: '',
                    transfer_time: '12:00',
                    passengers: 1,
                    direction: 'from',
                    leftValue: '',
                    rightValue: '',
                    leftOpen: false,
                    rightOpen: false,
                    errors: { left: '', right: '', date: '' },
                    allRoutes: [],
                    allSanatoriums: [],

                    initForm() {
                        this.allRoutes = (window.transferRoutesData || []).map(r => Object.assign({}, r, {
                            airportShort: gstrfAirportShort(r.from),
                            airportWords: gstrfAirportWords(r.from),
                        }));
                        this.allSanatoriums = window.transferSanatoriumsData || [];
                        this._onDocClick = (e) => {
                            if (this.$refs.leftWrap && !this.$refs.leftWrap.contains(e.target)) this.leftOpen = false;
                            if (this.$refs.rightWrap && !this.$refs.rightWrap.contains(e.target)) this.rightOpen = false;
                        };
                        document.addEventListener('click', this._onDocClick, true);
                        // Date picker: flatpickr writes the date straight into Alpine state (Alpine 3, no __x).
                        const self = this;
                        const el = this.$el.querySelector('.gstrf-date');
                        const boot = () => {
                            if (!el || el._flatpickr || typeof flatpickr === 'undefined') return;
                            flatpickr(el, {
                                dateFormat: 'Y-m-d', altInput: true, altFormat: 'd.m.Y', altInputClass: 'gstrf-input gstrf-date-alt',
                                minDate: 'today', disableMobile: true, locale: { firstDayOfWeek: 1 },
                                onChange(dates, str) { self.transfer_date = str; self.errors.date = ''; },
                            });
                        };
                        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
                        setTimeout(boot, 600);
                    },

                    isAirportSide(side) { return (side === 'left') === (this.direction === 'from'); },
                    airportText() { return this.direction === 'from' ? this.leftValue : this.rightValue; },
                    placeText() { return this.direction === 'from' ? this.rightValue : this.leftValue; },

                    airports() {
                        const seen = {}; const out = [];
                        this.allRoutes.forEach(r => { if (!seen[r.from]) { seen[r.from] = 1; out.push(r); } });
                        return out;
                    },
                    // Dropdown items for one field: airports on the airport side; cities + sanatoriums on the other side.
                    listFor(side) {
                        const q = gstrfNorm(side === 'left' ? this.leftValue : this.rightValue);
                        if (this.isAirportSide(side)) {
                            return this.airports()
                                .filter(r => !q || r.airportWords.includes(q) || gstrfNorm(r.airportShort).includes(q))
                                .map(r => ({ key: 'a' + r.id, label: r.airportShort, sub: r.from, value: r.airportShort }));
                        }
                        const ap = this.airportRoutes();
                        const cities = [];
                        ap.forEach(r => { if (!cities.includes(r.to)) cities.push(r.to); });
                        const out = [];
                        const cityItems = cities.filter(c => !q || gstrfNorm(c).includes(q))
                            .map(c => ({ key: 'c' + c, label: c, sub: 'Город / курорт', value: c }));
                        const sanItems = this.allSanatoriums
                            .filter(s => !q || gstrfNorm(s.name).includes(q) || gstrfNorm(s.location).includes(q))
                            .slice(0, 30)
                            .map(s => ({ key: 's' + s.name + s.location, label: s.name, sub: (s.location || '').replace(/\s*[-|]\s*/g, ', ').replace(/\s+/g, ' ').trim(), value: s.name }));
                        if (cityItems.length) out.push({ key: 'hc', header: true, label: 'Направления' }, ...cityItems);
                        if (sanItems.length) out.push({ key: 'hs', header: true, label: 'Санатории и отели' }, ...sanItems);
                        return out;
                    },
                    pick(side, o) {
                        if (side === 'left') { this.leftValue = o.value; this.leftOpen = false; this.errors.left = ''; }
                        else { this.rightValue = o.value; this.rightOpen = false; this.errors.right = ''; }
                    },

                    // Routes whose airport matches the airport field (all routes if it is empty).
                    airportRoutes() {
                        const q = gstrfNorm(this.airportText());
                        if (!q) return this.allRoutes;
                        return this.allRoutes.filter(r => r.airportWords.includes(q) || gstrfNorm(r.airportShort) === q || q.includes(gstrfNorm(r.from)));
                    },
                    // Route for airport + place: the place is a city of a route, a sanatorium in that city, or text containing the city.
                    matchedRoute() {
                        if (!gstrfNorm(this.airportText())) return null;
                        const place = gstrfNorm(this.placeText());
                        if (!place) return null;
                        const routes = this.airportRoutes();
                        const san = this.allSanatoriums.find(s => gstrfNorm(s.name) === place);
                        const hay = san ? place + ' ' + gstrfNorm(san.location) : place;
                        return routes.find(r => gstrfNorm(r.to) === place)
                            || routes.find(r => hay.includes(gstrfNorm(r.to)))
                            || null;
                    },

                    setDirection(d) {
                        if (d === this.direction) return;
                        this.swapDirection();
                    },
                    swapDirection() {
                        this.direction = this.direction === 'from' ? 'to' : 'from';
                        const tmp = this.leftValue; this.leftValue = this.rightValue; this.rightValue = tmp;
                        this.leftOpen = this.rightOpen = false;
                        this.errors = { left: '', right: '', date: '' };
                    },

                    incrementPassengers() { if (this.passengers < 20) this.passengers++; },
                    decrementPassengers() { if (this.passengers > 1) this.passengers--; },

                    submitForm() {
                        const airportSide = this.direction === 'from' ? 'left' : 'right';
                        const placeSide = airportSide === 'left' ? 'right' : 'left';
                        this.errors = { left: '', right: '', date: '' };
                        if (!gstrfNorm(this.airportText())) this.errors[airportSide] = 'Укажите аэропорт';
                        if (!gstrfNorm(this.placeText())) this.errors[placeSide] = 'Укажите санаторий, отель или адрес';
                        if (!this.transfer_date) this.errors.date = 'Выберите дату';
                        if (this.errors.left || this.errors.right || this.errors.date) return;

                        const route = this.matchedRoute();
                        const lm = window.location.pathname.match(/^\/(ru|az)(\/|$)/);
                        const lang = lm ? lm[1] : 'ru';
                        if (route) {
                            const params = new URLSearchParams({
                                route_id: route.id, transfer_date: this.transfer_date, passengers: this.passengers,
                                transfer_time: this.transfer_time || '', direction: this.direction, address: this.placeText(),
                            });
                            window.location.href = window.location.origin + '/' + lang + '/tour-booking/transfer/select-vehicle?' + params.toString();
                            return;
                        }
                        // No ready route for this direction: send the request to a consultant in WhatsApp.
                        const d = this.transfer_date.split('-').reverse().join('.');
                        const msg = 'Здравствуйте! Хочу заказать трансфер.\n'
                            + (this.direction === 'from' ? 'Из аэропорта: ' + this.leftValue + '\nКуда: ' + this.rightValue
                                                         : 'Откуда: ' + this.leftValue + '\nВ аэропорт: ' + this.rightValue)
                            + '\nДата: ' + d + (this.transfer_time ? ', ' + this.transfer_time : '')
                            + '\nПассажиров: ' + this.passengers;
                        window.open('https://wa.me/' + GSTRF_WA + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
                    }
                }
            }
        </script>

        {{-- Alpine.js - function təyinlərindən SONRA yüklənir --}}
        <script defer src="{{ asset('global/vendor/alpinejs/alpine.min.js') }}"></script>

        <script>
            (function($) {
                "use strict";
                $(document).ready(function() {
                    // Date Range Picker (for Sanatorium/Hotel)
                    $(".daterange-picker").flatpickr({
                        mode: "range",
                        showMonths: window.innerWidth < 768 ? 1 : 2,
                        dateFormat: "Y-m-d",
                        altInput: true,
                        altFormat: "D d.m.Y",
                        minDate: "today",
                        locale: {
                            firstDayOfWeek: 1,
                            rangeSeparator: ' - '
                        },
                        onChange: function(selectedDates, dateStr, instance) {
                            if (selectedDates.length === 2) {
                                const form = instance.element.closest('form');
                                if (form && form.__x) {
                                    const alpineData = form.__x.$data;
                                    alpineData.check_in = selectedDates[0].toISOString().split('T')[0];
                                    alpineData.check_out = selectedDates[1].toISOString().split('T')[0];
                                }
                            }
                        }
                    });
                    
                    // Single Date Picker (for Transfer)
                    $(".single-date-picker").flatpickr({
                        mode: "single",
                        dateFormat: "Y-m-d",
                        altInput: true,
                        altFormat: "d.m.Y",
                        minDate: "today",
                        locale: {
                            firstDayOfWeek: 1
                        },
                        onChange: function(selectedDates, dateStr, instance) {
                            if (selectedDates.length === 1) {
                                const form = instance.element.closest('form');
                                if (form && form.__x) {
                                    const alpineData = form.__x.$data;
                                    alpineData.transfer_date = dateStr;
                                }
                            }
                        }
                    });
                });
            })(jQuery);
        </script>
    @endpush
@endif