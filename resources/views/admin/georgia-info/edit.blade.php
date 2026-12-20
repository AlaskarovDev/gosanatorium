@extends('admin.master_layout')
@php
    $geoItems = old('items', $info['items']);
    while (count($geoItems) < count($info['items']) + 2) {
        $geoItems[] = ['icon' => '', 'lead' => '', 'text' => ''];
    }
    $geoFaq = $info['faq'];
    while (count($geoFaq) < 5) {
        $geoFaq[] = ['q' => '', 'items' => []];
    }
@endphp
@section('title')
    <title>Поездка в Грузию</title>
@endsection

@section('body-header')
    <h3 class="crancy-header__title m-0">Поездка в Грузию</h3>
    <p class="crancy-header__text">Manage Content >> Поездка в Грузию</p>
@endsection
@section('body-content')
    <style>
        textarea.crancy__item-input { height:auto; min-height:80px; padding-top:12px; padding-bottom:12px; line-height:1.5; }
        .geo-adm-hint { color:#6c757d; font-size:13px; margin-top:4px; display:block; }
        .geo-adm-box { border:1px solid #e5e7eb; border-radius:8px; padding:14px; margin-top:12px; background:#fafbfc; }
        .geo-adm-num { font-weight:700; color:#1a9e87; }
    </style>
    <section class="crancy-adashboard crancy-show">
        <div class="container container__bscreen">
            <div class="row">
                <div class="col-12">
                    <div class="crancy-body">
                        <div class="crancy-dsinner">
                            <form action="{{ route('admin.georgia-info.update') }}" method="POST">
                                @csrf
                                @method('PUT')
                                @if ($errors->any())
                                    <div class="alert alert-danger mg-top-30">{{ $errors->first() }}</div>
                                @endif

                                <div class="crancy-product-card mg-top-30">
                                    <h4 class="crancy-product-card__title">Блок «Поездка в Грузию»</h4>
                                    <span class="geo-adm-hint">Один блок для всех грузинских страниц: курорты Боржоми, Цхалтубо, Саирме (под списком санаториев), страницы грузинских санаториев (над «Частыми вопросами») и раздел «Грузия» на странице FAQ. Изменили здесь — поменялось везде.</span>
                                    <div class="crancy__item-form--group mg-top-form-20">
                                        <label class="crancy__item-label">Заголовок *</label>
                                        <input class="crancy__item-input" type="text" name="title" value="{{ old('title', $info['title']) }}" required maxlength="200">
                                    </div>
                                    @foreach ($geoItems as $i => $it)
                                        <div class="geo-adm-box">
                                            <div class="row">
                                                <div class="col-md-2">
                                                    <label class="crancy__item-label"><span class="geo-adm-num">Пункт {{ $i + 1 }}</span> · значок</label>
                                                    <input class="crancy__item-input" type="text" name="items[{{ $i }}][icon]" value="{{ $it['icon'] ?? '' }}" maxlength="16" placeholder="напр. 🩺">
                                                </div>
                                                <div class="col-md-10">
                                                    <label class="crancy__item-label">Начало жирным</label>
                                                    <input class="crancy__item-input" type="text" name="items[{{ $i }}][lead]" value="{{ $it['lead'] ?? '' }}" maxlength="200" placeholder="напр. Страховка обязательна.">
                                                </div>
                                                <div class="col-12 mg-top-form-20">
                                                    <label class="crancy__item-label">Текст</label>
                                                    <textarea class="crancy__item-input" name="items[{{ $i }}][text]" rows="3" maxlength="2000">{{ $it['text'] ?? '' }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                    <span class="geo-adm-hint">Пустой пункт не показывается. Чтобы удалить пункт, очистите оба поля.</span>
                                </div>

                                <div class="crancy-product-card mg-top-30">
                                    <h4 class="crancy-product-card__title">Строка рядом с ценой (страница санатория)</h4>
                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Текст *</label>
                                                <input class="crancy__item-input" type="text" name="price_note" value="{{ old('price_note', $info['price_note']) }}" required maxlength="300">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Текст ссылки на блок *</label>
                                                <input class="crancy__item-input" type="text" name="price_note_link" value="{{ old('price_note_link', $info['price_note_link']) }}" required maxlength="60">
                                            </div>
                                        </div>
                                    </div>
                                    <span class="geo-adm-hint">На сайте: «🛂 {{ $info['price_note'] }} — {{ $info['price_note_link'] }}».</span>
                                </div>

                                <div class="crancy-product-card mg-top-30">
                                    <h4 class="crancy-product-card__title">Способы оплаты при заселении</h4>
                                    <span class="geo-adm-hint">Показываются рядом с ценой на странице санатория. Пусто = «{{ \App\Support\GeorgiaInfo::PAYMENT_FALLBACK }}».</span>
                                    @foreach ($services as $s)
                                        <div class="crancy__item-form--group mg-top-form-20">
                                            <label class="crancy__item-label">{{ $s->translation->title ?? $s->title ?? $s->slug }} <a href="{{ url('/' . $s->slug) }}" target="_blank" rel="noopener" class="geo-adm-hint" style="display:inline">(на сайте)</a></label>
                                            <input class="crancy__item-input" type="text" name="payment[{{ $s->slug }}]" value="{{ old('payment.' . $s->slug, $info['payment'][$s->slug] ?? '') }}" maxlength="500" placeholder="{{ \App\Support\GeorgiaInfo::PAYMENT_FALLBACK }}">
                                        </div>
                                    @endforeach
                                </div>

                                <div class="crancy-product-card mg-top-30">
                                    <h4 class="crancy-product-card__title">Раздел на странице «Частые вопросы»</h4>
                                    <div class="crancy__item-form--group mg-top-form-20">
                                        <label class="crancy__item-label">Название раздела *</label>
                                        <input class="crancy__item-input" type="text" name="faq_title" value="{{ old('faq_title', $info['faq_title']) }}" required maxlength="100">
                                    </div>
                                    @foreach ($geoFaq as $i => $f)
                                        <div class="geo-adm-box">
                                            <div class="row">
                                                <div class="col-md-9">
                                                    <label class="crancy__item-label">Вопрос {{ $i + 1 }}</label>
                                                    <input class="crancy__item-input" type="text" name="faq[{{ $i }}][q]" value="{{ $f['q'] }}" maxlength="300">
                                                </div>
                                                <div class="col-md-3">
                                                    <label class="crancy__item-label">Ответ = пункты №</label>
                                                    <input class="crancy__item-input" type="text" name="faq[{{ $i }}][items]" value="{{ implode(', ', array_map(fn ($n) => $n + 1, $f['items'])) }}" maxlength="50" placeholder="напр. 3, 5">
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                    <span class="geo-adm-hint">Ответ собирается из пунктов блока выше (номера через запятую), поэтому тексты везде одинаковые. Пустой вопрос не показывается.</span>
                                </div>

                                <div class="mg-top-30">
                                    <button class="crancy-btn" type="submit">{{ __('translate.Update') }}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
