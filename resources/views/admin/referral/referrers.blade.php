@extends('admin.master_layout')
@section('title')<title>Приведи друга — пригласившие</title>@endsection
@section('body-header')
    <h3 class="crancy-header__title m-0">Пригласившие</h3>
    <p class="crancy-header__text">Коды рекомендаций, друзья и бонусы</p>
@endsection
@section('body-content')
@include('admin.referral._shell_start')
<div class="row">
    <div class="col-lg-8">
        <form method="GET" class="gsr-inline mb-3">
            <input type="text" name="q" value="{{ $q }}" placeholder="Код, имя, телефон, e-mail">
            <button class="crancy-btn gsr-btn-sm" type="submit">Найти</button>
            @if ($q !== '')<a href="{{ route('admin.referral.referrers') }}" class="gsr-muted">сбросить</a>@endif
        </form>
    </div>
    <div class="col-lg-4 text-lg-end mb-3">
        <button class="crancy-btn gsr-btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#refNewCode">+ Создать код вручную</button>
    </div>
</div>
<div class="collapse @if ($errors->any()) show @endif" id="refNewCode">
    <div class="gsr-card">
        <form method="POST" action="{{ route('admin.referral.referrers.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-3"><label class="crancy__item-label">Имя</label><input class="crancy__item-input" name="name" value="{{ old('name') }}" required></div>
            <div class="col-md-2"><label class="crancy__item-label">Страна</label>
                <select class="crancy__item-input" name="country">@foreach (\App\Services\Referral\ReferralService::COUNTRIES as $iso => [$cn, $dial])<option value="{{ $iso }}" @selected(old('country', 'RU') === $iso)>{{ $cn }} {{ $dial }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="crancy__item-label">Телефон</label><input class="crancy__item-input" name="phone" value="{{ old('phone') }}" required>@error('phone')<div class="text-danger small">{{ $message }}</div>@enderror</div>
            <div class="col-md-3"><label class="crancy__item-label">E-mail (необяз.)</label><input class="crancy__item-input" type="email" name="email" value="{{ old('email') }}"></div>
            <div class="col-md-1"><button class="crancy-btn" type="submit">Создать</button></div>
        </form>
    </div>
</div>
<div class="table-responsive">
    <table class="table align-middle gsr-table">
        <thead><tr><th>Код</th><th>Имя / контакты</th><th>Источник</th><th>Создан</th><th>Друзья<br><span class="gsr-muted">с бонусом / завершили</span></th><th>Бонусы<br><span class="gsr-muted">дост. / исп. / выпл. / истекли</span></th><th>Доступно</th><th></th></tr></thead>
        <tbody>
        @forelse ($codes as $c)
            <tr @unless ($c->is_active) style="opacity:.55" @endunless>
                <td><a href="{{ route('admin.referral.referrer', $c) }}"><b>{{ $c->code }}</b></a>@unless ($c->is_active)<br><span class="gsr-badge gsr-badge--no">неактивен</span>@endunless</td>
                <td>{{ $c->name ?: '—' }}<br><span class="gsr-muted">{{ $c->phone }}@if ($c->email)<br>{{ $c->email }}@endif</span></td>
                <td>{{ \App\Models\Referral\ReferralCode::SOURCES[$c->source] ?? $c->source }}</td>
                <td style="white-space:nowrap">{{ $c->created_at?->format('d.m.Y') }}</td>
                <td>{{ $c->friends_eligible }} / {{ $c->friends_completed }}</td>
                <td>{{ $c->rewards_available }} / {{ $c->rewards_used }} / {{ $c->rewards_paid }} / {{ $c->rewards_expired }}</td>
                <td><b>{{ \App\Services\Referral\ReferralNotifier::money((float) $c->available_usd) }}</b></td>
                <td style="white-space:nowrap">
                    <a href="{{ route('admin.referral.referrer', $c) }}" class="crancy-btn gsr-btn-sm gsr-btn-alt">Открыть</a>
                    <form method="POST" action="{{ route('admin.referral.referrers.toggle', $c) }}" style="display:inline" onsubmit="return confirm('{{ $c->is_active ? 'Деактивировать код ' . $c->code . '? Новые брони по нему не будут засчитываться.' : 'Включить код ' . $c->code . '?' }}')">
                        @csrf @method('PATCH')
                        <button class="crancy-btn gsr-btn-sm {{ $c->is_active ? 'crancy-btn__danger' : '' }}" type="submit">{{ $c->is_active ? 'Деактивировать' : 'Включить' }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center gsr-muted py-4">Кодов пока нет. Код создаётся автоматически при каждом бронировании и на странице программы.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $codes->links() }}
@include('admin.referral._shell_end')
@endsection
