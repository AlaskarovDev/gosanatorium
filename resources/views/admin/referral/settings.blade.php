@extends('admin.master_layout')
@section('title')<title>Приведи друга — настройки</title>@endsection
@section('body-header')
    <h3 class="crancy-header__title m-0">Приведи друга</h3>
    <p class="crancy-header__text">Настройки программы рекомендаций</p>
@endsection
@section('body-content')
@include('admin.referral._shell_start')
@php
    $num = fn ($k) => old($k, rtrim(rtrim(number_format((float) $s->$k, 2, '.', ''), '0'), '.'));
@endphp
<form method="POST" action="{{ route('admin.referral.settings.update') }}">
    @csrf @method('PUT')
    <div class="gsr-card">
        <h4 class="crancy-product-card__title mb-3">Общие</h4>
        <div class="row">
            @foreach ([
                'enabled' => 'Программа включена',
                'first_booking_only' => 'Учитывать только первое бронирование друга',
                'allow_promotions' => 'Давать бонус за брони с акциями (1+1, скидки санатория, «ночи в подарок»)',
                'manual_approval' => 'Ручное одобрение бонусов',
            ] as $k => $label)
                <div class="col-12 mb-2">
                    <label class="d-flex align-items-center gap-2" style="cursor:pointer">
                        <input type="checkbox" name="{{ $k }}" value="1" @checked(old($k, $s->$k)) style="width:20px;height:20px;accent-color:#1a9e87">
                        <span>{{ $label }}</span>
                    </label>
                </div>
            @endforeach
        </div>
    </div>
    <div class="gsr-card">
        <h4 class="crancy-product-card__title mb-3">Проценты и лимиты</h4>
        <div class="row">
            @foreach ([
                'percent_min' => ['Мин. процент санатория, %', '0.1', 'Санаторию можно поставить 0 (выключено) или значение от мин. до макс.'],
                'percent_max' => ['Макс. процент санатория, %', '0.1', ''],
                'default_percent' => ['Процент для новых санаториев, %', '0.1', ''],
                'cookie_days' => ['Срок cookie ссылки, дней', '1', 'Сколько дней после перехода по ссылке бронь засчитывается пригласившему.'],
                'validity_months' => ['Срок действия бонуса, месяцев', '1', ''],
                'yearly_limit' => ['Макс. друзей с бонусом на одного пригласившего в год', '1', '0 — без лимита.'],
                'max_share_percent' => ['Макс. доля стоимости одной брони, которую покрывают бонусы, %', '0.01', ''],
            ] as $k => [$label, $step, $hint])
                <div class="col-lg-4 col-md-6 col-12">
                    <div class="crancy__item-form--group mg-top-form-20">
                        <label class="crancy__item-label">{{ $label }}</label>
                        <input class="crancy__item-input" type="number" step="{{ $step }}" min="0" name="{{ $k }}" value="{{ $num($k) }}" required>
                        @if ($hint)<small class="gsr-muted d-block mt-1">{{ $hint }}</small>@endif
                        @error($k)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    <button type="submit" class="crancy-btn">Сохранить настройки</button>
</form>
@include('admin.referral._shell_end')
@endsection
