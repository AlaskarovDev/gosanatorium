@extends('admin.master_layout')
@section('title')<title>Приведи друга — проценты по санаториям</title>@endsection
@section('body-header')
    <h3 class="crancy-header__title m-0">Проценты по санаториям</h3>
    <p class="crancy-header__text">Бонус пригласившему, % от стоимости путёвки друга</p>
@endsection
@section('body-content')
@include('admin.referral._shell_start')
@php
    $fp = fn ($v) => \App\Services\Referral\ReferralService::formatPercent((float) $v);
    $fpIn = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, '.', ''), '0'), '.');
@endphp
<div class="gsr-help mb-3">Допустимо: <b>0</b> (программа выключена для санатория) или от <b>{{ $fp($s->percent_min) }}</b> до <b>{{ $fp($s->percent_max) }}</b>, один знак после запятой (3, 3.5, 4, 5). Изменение действует только на новые брони — у старых процент уже зафиксирован.</div>
@if ($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
<form method="POST" action="{{ route('admin.referral.percents.update') }}">
    @csrf @method('PUT')
    <div class="table-responsive">
        <table class="table align-middle gsr-table">
            <thead><tr><th>Санаторий</th><th>Статус</th><th style="width:180px">Бонус, %</th></tr></thead>
            <tbody>
            @foreach ($services as $svc)
                @php $key = 'percent.' . $svc->id; @endphp
                <tr>
                    <td><a href="{{ route('admin.tourbooking.services.edit', $svc->id) }}">{{ $svc->title }}</a></td>
                    <td>{!! $svc->status ? '<span class="gsr-badge gsr-badge--yes">Активен</span>' : '<span class="gsr-badge gsr-badge--expired">Скрыт</span>' !!}</td>
                    <td>
                        <input class="crancy__item-input @error($key) is-invalid @enderror" style="height:40px;max-width:140px" type="number" step="0.1" min="0" name="percent[{{ $svc->id }}]" value="{{ old($key, $fpIn($svc->referral_percent)) }}" required>
                        @error($key)<div class="text-danger small">{{ $message }}</div>@enderror
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <button type="submit" class="crancy-btn">Сохранить все</button>
</form>
@include('admin.referral._shell_end')
@endsection
