@extends('admin.master_layout')
@section('title')<title>Приведи друга — бонусы</title>@endsection
@section('body-header')
    <h3 class="crancy-header__title m-0">Бонусы</h3>
    <p class="crancy-header__text">Одобрение, отзыв, выплата и ручные бонусы</p>
@endsection
@section('body-content')
@include('admin.referral._shell_start')
@php $money = fn ($v) => \App\Services\Referral\ReferralNotifier::money((float) $v); @endphp
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('admin.referral.rewards') }}" class="crancy-btn gsr-btn-sm {{ $status ? 'gsr-btn-alt' : '' }}">Все</a>
    @foreach (\App\Models\Referral\ReferralReward::STATUSES as $k => $l)
        <a href="{{ route('admin.referral.rewards', ['status' => $k]) }}" class="crancy-btn gsr-btn-sm {{ $status === $k ? '' : 'gsr-btn-alt' }}">{{ $l }} ({{ $counts[$k] ?? 0 }})</a>
    @endforeach
    <button class="crancy-btn gsr-btn-sm ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#refManual">+ Ручной бонус</button>
</div>
<div class="collapse @if ($errors->any()) show @endif" id="refManual">
    <div class="gsr-card">
        <form method="POST" action="{{ route('admin.referral.rewards.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-4"><label class="crancy__item-label">Код пригласившего</label>
                <select class="crancy__item-input" name="referral_code_id" required><option value="">—</option>@foreach ($codes as $c)<option value="{{ $c->id }}" @selected((string) old('referral_code_id') === (string) $c->id)>{{ $c->code }} · {{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="crancy__item-label">Сумма, USD</label><input class="crancy__item-input" type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required></div>
            <div class="col-md-4"><label class="crancy__item-label">Комментарий</label><input class="crancy__item-input" name="comment" value="{{ old('comment') }}" maxlength="500" required></div>
            <div class="col-md-2"><button class="crancy-btn" type="submit">Создать</button></div>
            @if ($errors->any())<div class="col-12 text-danger small">{{ implode(' ', $errors->all()) }}</div>@endif
        </form>
    </div>
</div>
<div class="table-responsive">
    <table class="table align-middle gsr-table">
        <thead><tr><th>#</th><th>Пригласивший</th><th>Бронь друга</th><th>Сумма</th><th>Расчёт</th><th>Статус</th><th>До</th><th>Комментарий</th><th style="min-width:200px">Действия</th></tr></thead>
        <tbody>
        @forelse ($rewards as $r)
            <tr>
                <td>{{ $r->id }}</td>
                <td>@if ($r->code)<a href="{{ route('admin.referral.referrer', $r->code) }}"><b>{{ $r->code->code }}</b></a><br><span class="gsr-muted">{{ $r->code->name }}</span>@endif</td>
                <td>@if ($r->redemption?->booking)<a href="{{ route('admin.tourbooking.bookings.show', $r->redemption->booking_id) }}">#{{ $r->redemption->booking->booking_code }}</a><br><span class="gsr-muted">{{ $r->redemption->friend_name }} · {{ $r->redemption->sanatorium?->title }}</span>@else <span class="gsr-muted">вручную</span> @endif</td>
                <td><b>{{ $money($r->amount_usd) }}</b></td>
                <td class="gsr-muted" style="white-space:nowrap">@if ($r->percent > 0){{ $money($r->base_total_usd) }} × {{ \App\Services\Referral\ReferralService::formatPercent($r->percent) }}%@else — @endif</td>
                <td><span class="gsr-badge gsr-badge--{{ $r->status }}">{{ \App\Models\Referral\ReferralReward::STATUSES[$r->status] ?? $r->status }}</span>@if ($r->used_booking_id)<br><a class="gsr-muted" href="{{ route('admin.tourbooking.bookings.show', $r->used_booking_id) }}">в брони</a>@endif</td>
                <td style="white-space:nowrap">{{ $r->expires_at?->format('d.m.Y') }}</td>
                <td style="max-width:220px;white-space:pre-line">{{ $r->comment }}</td>
                <td>@include('admin.referral._reward_actions', ['r' => $r])</td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center gsr-muted py-4">Бонусов пока нет. Бонус появляется, когда бронь друга получает статус «Завершено».</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $rewards->links() }}
@include('admin.referral._shell_end')
@endsection
