@extends('admin.master_layout')
@php
    $isEdit = $slug !== null;
    $exProgram = old('program', $ex['program']);
    if (! $exProgram) {
        $exProgram = [['h' => '', 't' => '']];
    }
@endphp
@section('title')
    <title>Экскурсии</title>
@endsection

@section('body-header')
    <h3 class="crancy-header__title m-0">Экскурсии</h3>
    <p class="crancy-header__text">Manage Content >> Экскурсии >> {{ $isEdit ? 'Изменить' : 'Добавить' }}</p>
@endsection
@section('body-content')
    <style>
        textarea.crancy__item-input { height:auto; min-height:90px; padding-top:12px; padding-bottom:12px; line-height:1.5; }
        .gx-adm-steprow { display:flex; gap:8px; align-items:center; }
        .gx-adm-steprow input { flex:1 1 auto; min-width:0; }
        .gx-adm-steprow .gx-step-del { flex:0 0 40px; width:40px; height:40px; padding:0; }
        .gx-adm-hint { color:#6c757d; font-size:13px; margin-top:4px; display:block; }
        .gx-adm-step { border:1px solid #e5e7eb; border-radius:8px; padding:14px; margin-top:12px; background:#fafbfc; }
        .gx-adm-gal { display:flex; flex-wrap:wrap; gap:12px; margin-bottom:10px; }
        .gx-adm-gal label { display:flex; flex-direction:column; align-items:center; gap:4px; font-size:13px; }
        .gx-adm-gal img { width:120px; height:80px; object-fit:cover; border-radius:6px; }
    </style>
    <section class="crancy-adashboard crancy-show">
        <div class="container container__bscreen">
            <div class="row">
                <div class="col-12">
                    <div class="crancy-body">
                        <div class="crancy-dsinner">
                            <form action="{{ $isEdit ? route('admin.excursions.update', $slug) : route('admin.excursions.store') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                @if ($isEdit)
                                    @method('PUT')
                                @endif
                                @if ($errors->any())
                                    <div class="alert alert-danger mg-top-30">{{ $errors->first() }}</div>
                                @endif
                                <div class="crancy-product-card mg-top-30">
                                    <div class="create_new_btn_inline_box">
                                        <h4 class="crancy-product-card__title">{{ $isEdit ? 'Изменить экскурсию' : 'Новая экскурсия' }}</h4>
                                        <div>
                                            @if ($isEdit)
                                                <a href="{{ url('/ekskursii/' . $slug) }}" target="_blank" rel="noopener" class="crancy-btn" style="background:#6c757d;color:#fff;"><i class="fa fa-eye"></i> На сайте</a>
                                            @endif
                                            <a href="{{ route('admin.excursions.index') }}" class="crancy-btn"><i class="fa fa-list"></i> К списку</a>
                                        </div>
                                    </div>

                                    <div class="row mg-top-30">
                                        <div class="col-md-8">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Название *</label>
                                                <input class="crancy__item-input" type="text" name="title" value="{{ old('title', $ex['title']) }}" required maxlength="200">
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Адрес страницы (slug)</label>
                                                <input class="crancy__item-input" type="text" name="slug" value="{{ old('slug', $slug) }}" maxlength="100" placeholder="создастся из названия">
                                                <span class="gx-adm-hint">/ekskursii/<b>{{ $slug ?? '…' }}</b>. Если поменять, старая ссылка перестанет работать.</span>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Страна *</label>
                                                <select class="form-select crancy__item-input" name="country">
                                                    @foreach (\App\Support\Excursions::COUNTRIES as $cKey => $c)
                                                        <option value="{{ $cKey }}" @selected(old('country', $ex['country']) === $cKey)>{{ $c['flag'] }} {{ $c['name'] }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Город *</label>
                                                <input class="crancy__item-input" type="text" name="city" value="{{ old('city', $ex['city']) }}" required maxlength="100">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Выезд из *</label>
                                                <input class="crancy__item-input" type="text" name="start" value="{{ old('start', $ex['start']) }}" required maxlength="100" placeholder="напр. Нафталан">
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Длительность, часов *</label>
                                                <input class="crancy__item-input" type="number" min="1" max="240" name="hours" value="{{ old('hours', $ex['hours']) }}" required>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Цена</label>
                                                <input class="crancy__item-input" type="text" name="price" value="{{ old('price', $ex['price']) }}" maxlength="100" placeholder="напр. от 60 ₼">
                                                <span class="gx-adm-hint">Пусто = «Цена по запросу».</span>
                                            </div>
                                        </div>
                                        <div class="col-md-8">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Кому подходит</label>
                                                <input class="crancy__item-input" type="text" name="for" value="{{ old('for', $ex['for']) }}" maxlength="300">
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Короткое описание (на карточке)</label>
                                                <input class="crancy__item-input" type="text" name="tagline" value="{{ old('tagline', $ex['tagline']) }}" maxlength="300">
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Вступление (вверху страницы)</label>
                                                <textarea class="crancy__item-input" name="lead" rows="3" maxlength="3000">{{ old('lead', $ex['lead']) }}</textarea>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Главное на маршруте</label>
                                                <textarea class="crancy__item-input" name="highlights" rows="5" maxlength="5000">{{ old('highlights', implode("\n", $ex['highlights'])) }}</textarea>
                                                <span class="gx-adm-hint">Каждый пункт с новой строки.</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Советы / важно знать</label>
                                                <textarea class="crancy__item-input" name="tips" rows="5" maxlength="5000">{{ old('tips', implode("\n", $ex['tips'])) }}</textarea>
                                                <span class="gx-adm-hint">Каждый совет с новой строки.</span>
                                            </div>
                                        </div>

                                        <div class="col-md-12">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Программа по шагам</label>
                                                <div id="gx-steps">
                                                    @foreach (array_values($exProgram) as $i => $p)
                                                        <div class="gx-adm-step">
                                                            <div class="gx-adm-steprow">
                                                                <input class="crancy__item-input" type="text" name="program[{{ $i }}][h]" value="{{ $p['h'] ?? '' }}" maxlength="200" placeholder="Место / этап">
                                                                <button type="button" class="btn btn-sm btn-outline-danger gx-step-del" title="Удалить шаг">✕</button>
                                                            </div>
                                                            <textarea class="crancy__item-input mt-2" name="program[{{ $i }}][t]" rows="2" maxlength="3000" placeholder="Описание">{{ $p['t'] ?? '' }}</textarea>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="gx-step-add"><i class="fa fa-plus"></i> Добавить шаг</button>
                                            </div>
                                        </div>

                                        <div class="col-md-12">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Главное фото</label>
                                                @if ($ex['image'] !== '')
                                                    <div class="mb-2"><img src="{{ \App\Support\Excursions::img($ex['image'], true) }}" alt="" style="width:180px;height:120px;object-fit:cover;border-radius:6px;"></div>
                                                @endif
                                                <input class="crancy__item-input" type="file" name="image" accept="image/jpeg,image/png,image/webp">
                                                <span class="gx-adm-hint">{{ $ex['image'] !== '' ? 'Выберите файл, чтобы заменить фото.' : '' }} JPG, PNG или WEBP до 5 МБ, лучше горизонтальное.</span>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Галерея</label>
                                                @if ($ex['gallery'])
                                                    <div class="gx-adm-gal">
                                                        @foreach ($ex['gallery'] as $g)
                                                            <label>
                                                                <img src="{{ \App\Support\Excursions::img($g, true) }}" alt="">
                                                                <span><input type="checkbox" name="gallery_keep[]" value="{{ $g }}" checked> оставить</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                    <span class="gx-adm-hint mb-2">Снимите галочку, чтобы убрать фото из галереи.</span>
                                                @endif
                                                <input class="crancy__item-input" type="file" name="gallery_new[]" multiple accept="image/jpeg,image/png,image/webp">
                                                <span class="gx-adm-hint">Можно выбрать несколько фото сразу, они добавятся в конец галереи.</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Авторы фото (подпись под галереей)</label>
                                                <textarea class="crancy__item-input" name="credits" rows="2" maxlength="3000">{{ old('credits', implode("\n", $ex['credits'])) }}</textarea>
                                                <span class="gx-adm-hint">Каждая подпись с новой строки. Можно оставить пустым.</span>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <label class="crancy__item-label">Показывать на страницах санаториев</label>
                                                <input class="crancy__item-input" type="text" name="match" value="{{ old('match', implode(', ', $ex['match'])) }}" maxlength="500" placeholder="naftalan, baku, borjomi">
                                                <span class="gx-adm-hint">Ключевые слова через запятую: naftalan, baku, borjomi, sairme, tskaltubo, likani, kutaisi, prometheus… Экскурсия появится на страницах санаториев, где есть это слово.</span>
                                            </div>
                                        </div>
                                        <div class="col-md-12">
                                            <div class="crancy__item-form--group mg-top-form-20">
                                                <input type="hidden" name="active" value="0">
                                                <label><input type="checkbox" name="active" value="1" @checked(old('active', $ex['active']))> Показывать на сайте</label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mg-top-30">
                                        <button type="submit" class="crancy-btn">{{ $isEdit ? 'Сохранить изменения' : 'Добавить экскурсию' }}</button>
                                        <a href="{{ route('admin.excursions.index') }}" class="crancy-btn crancy-btn__danger">Отмена</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('js_section')
    <script>
        (function () {
            var box = document.getElementById('gx-steps');
            var n = box.children.length;
            document.getElementById('gx-step-add').addEventListener('click', function () {
                var d = document.createElement('div');
                d.className = 'gx-adm-step';
                d.innerHTML = '<div class="gx-adm-steprow"><input class="crancy__item-input" type="text" name="program[' + n + '][h]" maxlength="200" placeholder="Место / этап">'
                    + '<button type="button" class="btn btn-sm btn-outline-danger gx-step-del" title="Удалить шаг">✕</button></div>'
                    + '<textarea class="crancy__item-input mt-2" name="program[' + n + '][t]" rows="2" maxlength="3000" placeholder="Описание"></textarea>';
                box.appendChild(d);
                n++;
            });
            box.addEventListener('click', function (e) {
                var b = e.target.closest('.gx-step-del');
                if (b) { b.closest('.gx-adm-step').remove(); }
            });
        })();
    </script>
@endpush
