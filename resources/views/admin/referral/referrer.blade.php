@extends('admin.master_layout')
@section('title')<title>Код {{ $code->code }}</title>@endsection
@section('body-header')
    <h3 class="crancy-header__title m-0">Код {{ $code->code }}</h3>
    <p class="crancy-header__text">{{ $code->name }} · {{ $code->phone }}{{ $code->email ? ' · ' . $code->email : '' }}</p>
@endsection
@section('body-content')
@include('admin.referral._shell_start')
@php $money = fn ($v) => \App\Services\Referral\ReferralNotifier::money((float) $v); @endphp
<div class="gsr-card">
    <div class="row g-3">
        <div class="col-md-3"><div class="gsr-muted">Код</div><b style="font-size:20px;letter-spacing:1px">{{ $code->code }}</b> @unless ($code->is_active)<span class="gsr-badge gsr-badge--no">неактивен</span>@endunless</div>
        <div class="col-md-5"><div class="gsr-muted">Ссылка</div><span style="word-break:break-all">{{ $code->link() }}</span></div>
        <div class="col-md-2"><div class="gsr-muted">Источник</div>{{ \App\Models\Referral\ReferralCode::SOURCES[$code->source] ?? $code->source }}@if ($code->booking_id) · <a href="{{ route('admin.tourbooking.bookings.show', $code->booking_id) }}">бронь</a>@endif</div>
        <div class="col-md-2"><div class="gsr-muted">Доступно</div><b>{{ $money($code->rewards->filter(fn ($r) => $r->status === 'available' && (! $r->expires_at || $r->expires_at->isFuture()))->sum('amount_usd')) }}</b></div>
    </div>
</div>
<h4 class="crancy-product-card__title mb-2">Друзья</h4>
<div class="table-responsive mb-4">
    <table class="table align-middle gsr-table">
        <thead><tr><th>Дата</th><th>Бронь</th><th>Друг</th><th>Санаторий</th><th>%</th><th>Подходит</th><th>Статус</th></tr></thead>
        <tbody>
        @forelse ($code->redemptions->sortByDesc('id') as $r)
            <tr>
                <td>{{ $r->created_at?->format('d.m.Y') }}</td>
                <td>@if ($r->booking)<a href="{{ route('admin.tourbooking.bookings.show', $r->booking_id) }}">#{{ $r->booking->booking_code }}</a><br><span class="gsr-muted">{{ $money($r->booking->total) }}</span>@else — @endif</td>
                <td>{{ $r->friend_name }}<br><span class="gsr-muted">{{ $r->friend_phone }}</span></td>
                <td>{{ $r->sanatorium?->title }}</td>
                <td>{{ \App\Services\Referral\ReferralService::formatPercent($r->percent_snapshot) }}%</td>
                <td>@if ($r->eligible)<span class="gsr-badge gsr-badge--yes">да</span>@else<span class="gsr-badge gsr-badge--no">нет</span><br><span class="gsr-muted">{{ \App\Services\Referral\ReferralService::REASONS[$r->ineligible_reason] ?? $r->ineligible_reason }}</span>@endif</td>
                <td><span class="gsr-badge gsr-badge--{{ $r->status }}">{{ \App\Models\Referral\ReferralRedemption::STATUSES[$r->status] ?? $r->status }}</span></td>
            </tr>
        @empty
            <tr><td colspan="7" class="gsr-muted text-center">Пока никто не бронировал по этому коду.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<h4 class="crancy-product-card__title mb-2">Бонусы</h4>
<div class="table-responsive mb-4">
    <table class="table align-middle gsr-table">
        <thead><tr><th>#</th><th>Сумма</th><th>Расчёт</th><th>Статус</th><th>Действует до</th><th>Комментарий</th><th>Действия</th></tr></thead>
        <tbody>
        @forelse ($code->rewards->sortByDesc('id') as $r)
            <tr>
                <td>{{ $r->id }}</td>
                <td><b>{{ $money($r->amount_usd) }}</b></td>
                <td class="gsr-muted">@if ($r->percent > 0){{ $money($r->base_total_usd) }} × {{ \App\Services\Referral\ReferralService::formatPercent($r->percent) }}%@else вручную @endif</td>
                <td><span class="gsr-badge gsr-badge--{{ $r->status }}">{{ \App\Models\Referral\ReferralReward::STATUSES[$r->status] ?? $r->status }}</span>@if ($r->used_booking_id)<br><a class="gsr-muted" href="{{ route('admin.tourbooking.bookings.show', $r->used_booking_id) }}">в брони</a>@endif</td>
                <td>{{ $r->expires_at?->format('d.m.Y') }}</td>
                <td style="max-width:240px;white-space:pre-line">{{ $r->comment }}</td>
                <td>@include('admin.referral._reward_actions', ['r' => $r])</td>
            </tr>
        @empty
            <tr><td colspan="7" class="gsr-muted text-center">Бонусов пока нет.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@if ($logs->isNotEmpty())
    <h4 class="crancy-product-card__title mb-2">Журнал</h4>
    <ul class="gsr-muted">@foreach ($logs as $l)<li>{{ $l->created_at->format('d.m.Y H:i') }} · {{ $l->admin_name }} · {{ $l->action }} · {{ $l->details }}</li>@endforeach</ul>
@endif
@include('admin.referral._shell_end')
@endsection
