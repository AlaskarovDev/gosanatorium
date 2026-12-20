@extends('admin.master_layout')
@section('title')
    <title>Каталог Грузии</title>
@endsection

@section('body-header')
    <h3 class="crancy-header__title m-0">🇬🇪 Каталог Грузии</h3>
    <p class="crancy-header__text">Manage Content >> Каталог Грузии</p>
@endsection
@section('body-content')
    <style>
        .gca-hint { color:#6c757d; font-size:13px; margin-top:4px; display:block; }
        .gca-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:24px; }
        .gca-table { width:100%; border-collapse:collapse; font-size:14px; }
        .gca-table th, .gca-table td { padding:10px 12px; border-bottom:1px solid #eef2f7; text-align:left; vertical-align:top; }
        .gca-table th { font-size:12px; text-transform:uppercase; color:#64748b; letter-spacing:.3px; }
        .gca-seg { display:inline-block; padding:2px 10px; border-radius:999px; font-size:12px; font-weight:600; background:#f1f5f9; color:#334155; }
        .gca-seg--econom { background:#e0f2fe; color:#075985; } .gca-seg--comfort { background:#dcfce7; color:#166534; } .gca-seg--premium { background:#fef3c7; color:#92400e; }
        .gca-ok { color:#166534; font-weight:600; } .gca-no { color:#b91c1c; font-size:13px; }
        .gca-steps { margin:10px 0 0; padding-left:18px; color:#475569; font-size:13px; line-height:1.6; }
    </style>
    <section class="crancy-adashboard crancy-show">
        <div class="container container__bscreen">
            <div class="row"><div class="col-12"><div class="crancy-body"><div class="crancy-dsinner">
                @if ($errors->any())
                    <div class="alert alert-danger mg-top-30">{{ $errors->first() }}</div>
                @endif

                <div class="gca-grid mg-top-30">
                    {{-- 1. Template --}}
                    <div class="crancy-product-card" id="template">
                        <h4 class="crancy-product-card__title">Создать по шаблону «Санаторий в Грузии»</h4>
                        <span class="gca-hint">Создаётся черновик со всеми блоками страницы. Опубликовать (Status) можно, когда заполнены обязательные блоки — список виден на странице редактирования.</span>
                        <form method="POST" action="{{ route('admin.georgia-catalog.sanatorium') }}">
                            @csrf
                            <div class="crancy__item-form--group mg-top-form-20">
                                <label class="crancy__item-label">Название санатория *</label>
                                <input class="crancy__item-input" type="text" name="title" maxlength="255" required value="{{ old('title') }}" placeholder="напр. Санаторий Имерети 4★">
                            </div>
                            <div class="crancy__item-form--group mg-top-form-20">
                                <label class="crancy__item-label">Курорт *</label>
                                <select class="crancy__item-input" name="destination_id" required>
                                    @foreach ($destinations as $d)
                                        <option value="{{ $d->id }}" @selected((int) old('destination_id') === (int) $d->id)>{{ $d->name }}{{ $d->status ? '' : ' (скрыт)' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="crancy-btn mg-top-25">Создать по шаблону</button>
                        </form>
                        <ol class="gca-steps">
                            <li>Описание: замените тексты «[Заполните: …]».</li>
                            <li>Фото (от 5), номера: цена, м², кровати, вид — в Features.</li>
                            <li>Питание, направления лечения, процедуры, противопоказания, координаты.</li>
                            <li>По желанию: сезоны, видео, PDF-прайс, способы оплаты.</li>
                            <li>Включите Status — страница опубликуется.</li>
                        </ol>
                    </div>

                    {{-- 2. New resort --}}
                    <div class="crancy-product-card" id="resort">
                        <h4 class="crancy-product-card__title">Новый курорт Грузии</h4>
                        <span class="gca-hint">Страница /hotels/{курорт}-gruziya в макете курортов Грузии. Сразу появляется в меню «Санатории», на странице «Санатории Грузии» и в фильтре поиска.</span>
                        <form method="POST" action="{{ route('admin.georgia-catalog.resort') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="crancy__item-form--group mg-top-form-20">
                                <label class="crancy__item-label">Название курорта (рус.) *</label>
                                <input class="crancy__item-input" type="text" name="name" maxlength="100" required value="{{ old('name') }}" placeholder="напр. Абастумани">
                            </div>
                            <div class="crancy__item-form--group mg-top-form-20">
                                <label class="crancy__item-label">Адрес латиницей *</label>
                                <input class="crancy__item-input" type="text" name="slug_base" maxlength="80" required value="{{ old('slug_base') }}" placeholder="abastumani">
                                <span class="gca-hint">Будет: /ru/hotels/<b>abastumani</b>-gruziya</span>
                            </div>
                            <div class="crancy__item-form--group mg-top-form-20">
                                <label class="crancy__item-label">Фото курорта *</label>
                                <input class="crancy__item-input" type="file" name="image" accept="image/*" required>
                            </div>
                            <div class="crancy__item-form--group mg-top-form-20">
                                <label class="crancy__item-label">Вводный текст (необязательно)</label>
                                <textarea class="crancy__item-input" name="intro_text" rows="3" style="height:auto">{{ old('intro_text') }}</textarea>
                            </div>
                            <button type="submit" class="crancy-btn mg-top-25">Создать курорт</button>
                        </form>
                    </div>

                    {{-- 3. Segment thresholds --}}
                    <div class="crancy-product-card" id="segments">
                        <h4 class="crancy-product-card__title">Ценовые сегменты</h4>
                        <span class="gca-hint">По цене «от» с человека за ночь при 2 гостях (цена «за номер» делится на 2). Для всех санаториев сайта. Вручную — в редактировании санатория, поле «Ценовой сегмент».</span>
                        <form method="POST" action="{{ route('admin.georgia-catalog.segments') }}">
                            @csrf
                            @method('PUT')
                            <div class="crancy__item-form--group mg-top-form-20">
                                <label class="crancy__item-label">Эконом — до, $</label>
                                <input class="crancy__item-input" type="number" step="0.01" min="1" name="econom_max" value="{{ old('econom_max', $thresholds['econom_max']) }}" required>
                            </div>
                            <div class="crancy__item-form--group mg-top-form-20">
                                <label class="crancy__item-label">Комфорт — до, $ (выше — Премиум)</label>
                                <input class="crancy__item-input" type="number" step="0.01" min="1" name="comfort_max" value="{{ old('comfort_max', $thresholds['comfort_max']) }}" required>
                            </div>
                            <button type="submit" class="crancy-btn mg-top-25">Сохранить пороги</button>
                        </form>
                        @unless ($columnReady)
                            <p class="gca-no mg-top-25">Ручной выбор сегмента станет доступен после обновления базы данных.</p>
                        @endunless
                    </div>
                </div>

                {{-- 4. Georgian sanatoriums --}}
                <div class="crancy-product-card mg-top-30">
                    <h4 class="crancy-product-card__title">Санатории Грузии ({{ $rows->count() }})</h4>
                    <div class="table-responsive mg-top-25">
                        <table class="gca-table">
                            <thead><tr><th>Санаторий</th><th>Курорт</th><th>Цена с чел./ночь</th><th>Сегмент</th><th>Шаблон</th><th>Статус</th></tr></thead>
                            <tbody>
                                @foreach ($rows as $r)
                                    @php $seg = $r['manual'] ?? $r['auto']; @endphp
                                    <tr>
                                        <td><a href="{{ route('admin.tourbooking.services.edit', ['service' => $r['service']->id, 'lang_code' => 'ru']) }}">{{ $r['title'] }}</a></td>
                                        <td>{{ $r['resort'] }}</td>
                                        <td>{{ $r['price'] !== null ? '$' . rtrim(rtrim(number_format($r['price'], 2, '.', ''), '0'), '.') : '—' }}</td>
                                        <td>@if ($seg)<span class="gca-seg gca-seg--{{ $seg }}">{{ \App\Support\PriceSegment::label($seg) }}</span> <small class="text-muted">{{ $r['manual'] ? 'вручную' : 'авто' }}</small>@else — @endif</td>
                                        <td>@if ($r['missing'] === [])<span class="gca-ok">✓ готово</span>@else<span class="gca-no" title="{{ implode('; ', $r['missing']) }}">не заполнено: {{ count($r['missing']) }}</span>@endif</td>
                                        <td>{{ $r['service']->status ? 'опубликован' : 'черновик' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div></div></div></div>
        </div>
    </section>
@endsection
