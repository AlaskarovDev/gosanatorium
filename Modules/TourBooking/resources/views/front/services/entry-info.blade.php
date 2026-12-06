{{-- «Условия заезда»: check-in/out, children and documents for entry (by country of the resort) --}}
@php
    $gseCountryText = mb_strtolower(trim(($service->destination?->country ?? '') . ' ' . ($service->destination?->name ?? '')));
    $gseCountry = str_contains($gseCountryText, 'груз') || str_contains($gseCountryText, 'georgia') ? 'Грузию'
        : (str_contains($gseCountryText, 'азерб') || str_contains($gseCountryText, 'azerb') ? 'Азербайджан' : null);
    $gseFacts = array_values(array_filter([
        filled($service->check_in_time) ? ['Заезд', 'с ' . $service->check_in_time] : null,
        filled($service->check_out_time) ? ['Выезд', 'до ' . $service->check_out_time] : null,
        $service->child_min_age !== null
            ? ['Дети', (int) $service->child_min_age === 0 ? 'принимаются' : 'принимаются с ' . (int) $service->child_min_age . ' ' . trans_choice('года|лет|лет', (int) $service->child_min_age, [], 'ru')]
            : null,
        ['Оплата', 'без предоплаты, при заезде'],
    ]));
@endphp
@if (! empty($gseSidebar))
<div class="sidebar-included gse-card gse-card--side" data-aos="fade-left" data-aos-delay="185" id="section-entry">
    <div class="sidebar-included__header">
        <div class="sidebar-included__icon" style="background: linear-gradient(135deg, #ecfdf5 0%, #ccfbf1 100%);">
            <i class="fa-regular fa-passport" style="color: #0d9488;"></i>
        </div>
        <h2 class="gs-h5 sidebar-included__title">Условия заезда и документы</h2>
    </div>
@else
<div class="card gse-card" data-aos="fade-up" id="section-entry">
    <div class="card__icon"><i class="fa-regular fa-passport"></i></div>
    <h2 class="card__title">Условия заезда и документы</h2>
@endif
    <div class="gse-grid">
        <dl class="gse-facts">
            @foreach ($gseFacts as [$gseK, $gseV])
                <div><dt>{{ $gseK }}</dt><dd>{{ $gseV }}</dd></div>
            @endforeach
        </dl>
        <div class="gse-docs">
            <p class="gse-docs__title">Что взять с собой</p>
            <ul>
                <li>Загранпаспорт{{ $gseCountry ? ': для въезда в ' . $gseCountry . ' внутренний паспорт не подходит' : '' }}.</li>
                <li>Подтверждение брони (пришлём после подтверждения).</li>
                <li>Медицинские выписки и свежие анализы, если есть: врачу будет проще назначить лечение.</li>
                <li>На ребёнка: его загранпаспорт и, если едет не с обоими родителями, нотариальное согласие.</li>
            </ul>
            <p class="gse-docs__note">Гражданам России, Казахстана и большинства стран СНГ виза не нужна. Правила въезда могут меняться, сверьте их перед поездкой. <a href="{{ localize_front_url('/putevoditel/dokumenty-v-sanatoriy') }}">Подробнее о документах →</a></p>
        </div>
    </div>
</div>
@once
@push('style_section')
<style>
.gse-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.6fr);gap:20px 28px;align-items:start}
.gse-facts{margin:0;display:grid;gap:10px}
.gse-facts div{display:flex;justify-content:space-between;gap:12px;padding:10px 14px;border-radius:10px;background:#f8fafc;border:1px solid #e2e8f0}
.gse-facts dt{font-weight:600;color:#64748b;font-size:14px;margin:0}
.gse-facts dd{margin:0;color:#0f172a;font-size:14px;font-weight:600;text-align:right}
.gse-docs__title{font-weight:700;color:#0f172a;margin:0 0 8px;font-size:16px}
.gse-docs ul{margin:0 0 10px;padding-left:20px}
.gse-docs li{list-style:disc;font-size:15px;line-height:1.6;color:#334155;margin-bottom:4px}
.gse-docs__note{font-size:14px;line-height:1.6;color:#64748b;margin:0}
.gse-docs__note a{color:#1a9e87;font-weight:600}
@media (max-width:767px){.gse-grid{grid-template-columns:1fr}}
.gse-card--side .gse-grid{grid-template-columns:1fr;gap:16px}
.gse-card--side .sidebar-included__title{margin:0}
.gse-card--side .gse-docs li{font-size:14px}
.gse-card--side .gse-docs__note{font-size:13px}
</style>
@endpush
@endonce
