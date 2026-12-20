@extends('admin.master_layout')
@php
    $ghFaq = old('faq', $hub['faq']);
    while (count($ghFaq) < max(10, count($hub['faq']) + 2)) {
        $ghFaq[] = ['q' => '', 'a' => ''];
    }
    $ghResorts = ['borjomi' => 'Боржоми', 'tskaltubo' => 'Цхалтубо', 'sairme' => 'Саирме'];
@endphp
@section('title')
    <title>Страница Грузии</title>
@endsection

@section('body-header')
    <h3 class="crancy-header__title m-0">Страница Грузии</h3>
    <p class="crancy-header__text">Manage Content >> Страница Грузии</p>
@endsection
@section('body-content')
    <style>
        textarea.crancy__item-input { height:auto; min-height:80px; padding-top:12px; padding-bottom:12px; line-height:1.5; }
        .geo-adm-hint { color:#6c757d; font-size:13px; margin-top:4px; display:block; }
        .geo-adm-box { border:1px solid #e5e7eb; border-radius:8px; padding:14px; margin-top:12px; background:#fafbfc; }
    </style>
    <section class="crancy-adashboard crancy-show">
        <div class="container container__bscreen">
            <div class="row">
                <div class="col-12">
                    <div class="crancy-body">
                        <div class="crancy-dsinner">
                            <form action="{{ route('admin.georgia-hub.update') }}" method="POST">
                                @csrf
                                @method('PUT')
                                @if ($errors->any())
                                    <div class="alert alert-danger mg-top-30">{{ $errors->first() }}</div>
                                @endif

                                <div class="crancy-product-card mg-top-30">
                                    <h4 class="crancy-product-card__title">Страница «Санатории Грузии» <a href="{{ localize_front_url(georgiaHubUrl()) }}" target="_blank" rel="noopener" class="geo-adm-hint" style="display:inline">(открыть на сайте)</a></h4>
                                    <span class="geo-adm-hint">Плитки курортов, таблица сравнения, цены, акции, трансферы, блок «Поездка в Грузию» и отзывы собираются автоматически из каталога. Новый грузинский санаторий появится на странице сам. Здесь — только тексты.</span>
                                    <div class="crancy__item-form--group mg-top-form-20">
                                        <label class="crancy__item-label">Заголовок H1 *</label>
                                        <input class="crancy__item-input" type="text" name="h1" value="{{ old('h1', $hub['h1']) }}" required maxlength="200">
                                    </div>
                                    <div class="crancy__item-form--group mg-top-form-20">
                                        <label class="crancy__item-label">Подзаголовок *</label>
                                        <input class="crancy__item-input" type="text" name="subtitle" value="{{ old('subtitle', $hub['subtitle']) }}" required maxlength="300">
                                    </div>
                                    <div class="crancy__item-form--group mg-top-form-20">
                                        <label class="crancy__item-label">Вводный текст над плитками (HTML, необязательно)</label>
                                        <textarea class="crancy__item-input" name="intro" rows="4">{{ old('intro', $hub['intro']) }}</textarea>
                                    </div>
                                </div>

                                <div class="crancy-product-card mg-top-30">
                                    <h4 class="crancy-product-card__title">Плитки курортов: одна строка о профиле</h4>
                                    <span class="geo-adm-hint">Пусто — строка составляется автоматически из направлений лечения санаториев курорта.</span>
                                    @foreach ($ghResorts as $key => $name)
                                        <div class="crancy__item-form--group mg-top-form-20">
                                            <label class="crancy__item-label">{{ $name }}</label>
                                            <input class="crancy__item-input" type="text" name="profiles[{{ $key }}]" value="{{ old('profiles.' . $key, $hub['profiles'][$key] ?? '') }}" maxlength="200" placeholder="напр. Минеральные воды, лечение ЖКТ">
                                        </div>
                                    @endforeach
                                </div>

                                <div class="crancy-product-card mg-top-30">
                                    <h4 class="crancy-product-card__title">«Как добраться» (над трансферами)</h4>
                                    <span class="geo-adm-hint">HTML, необязательно. Пусто — показываются только трансферы из аэропортов.</span>
                                    <div class="crancy__item-form--group mg-top-form-20">
                                        <textarea class="crancy__item-input" name="travel" rows="5">{{ old('travel', $hub['travel']) }}</textarea>
                                    </div>
                                </div>

                                <div class="crancy-product-card mg-top-30">
                                    <h4 class="crancy-product-card__title">Текстовый блок</h4>
                                    <div class="crancy__item-form--group mg-top-form-20">
                                        <label class="crancy__item-label">Заголовок блока *</label>
                                        <input class="crancy__item-input" type="text" name="text_title" value="{{ old('text_title', $hub['text_title']) }}" required maxlength="200">
                                    </div>
                                    <div class="crancy__item-form--group mg-top-form-20">
                                        <label class="crancy__item-label">Текст (HTML: &lt;p&gt;, &lt;h3&gt;, &lt;ul&gt;…; пусто — блок не показывается)</label>
                                        <textarea class="crancy__item-input" name="text" rows="10">{{ old('text', $hub['text']) }}</textarea>
                                    </div>
                                </div>

                                <div class="crancy-product-card mg-top-30">
                                    <h4 class="crancy-product-card__title">Частые вопросы</h4>
                                    <span class="geo-adm-hint">Пустой вопрос или ответ не показывается. После сохранения появятся 2 новых пустых поля.</span>
                                    @foreach ($ghFaq as $i => $f)
                                        <div class="geo-adm-box">
                                            <label class="crancy__item-label">Вопрос {{ $i + 1 }}</label>
                                            <input class="crancy__item-input" type="text" name="faq[{{ $i }}][q]" value="{{ $f['q'] ?? '' }}" maxlength="300">
                                            <label class="crancy__item-label mg-top-form-20">Ответ</label>
                                            <textarea class="crancy__item-input" name="faq[{{ $i }}][a]" rows="3" maxlength="3000">{{ $f['a'] ?? '' }}</textarea>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="crancy-product-card mg-top-30">
                                    <h4 class="crancy-product-card__title">Форма заявки</h4>
                                    <span class="geo-adm-hint">Заявки попадают в «Заявки» и в Telegram-группу. Чтобы заявки по Грузии приходили ещё и Рамилю, укажите его Telegram ID в «Company facts» → «Заявки по Грузии».</span>
                                    <div class="crancy__item-form--group mg-top-form-20">
                                        <label class="crancy__item-label">Заголовок формы *</label>
                                        <input class="crancy__item-input" type="text" name="lead_title" value="{{ old('lead_title', $hub['lead_title']) }}" required maxlength="200">
                                    </div>
                                    <div class="crancy__item-form--group mg-top-form-20">
                                        <label class="crancy__item-label">Текст под заголовком</label>
                                        <input class="crancy__item-input" type="text" name="lead_sub" value="{{ old('lead_sub', $hub['lead_sub']) }}" maxlength="500">
                                    </div>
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
