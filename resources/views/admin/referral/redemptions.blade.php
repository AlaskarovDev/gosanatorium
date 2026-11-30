@extends('admin.master_layout')
@section('title')<title>Приведи друга — брони по рекомендации</title>@endsection
@section('body-header')
    <h3 class="crancy-header__title m-0">Брони по рекомендации</h3>
    <p class="crancy-header__text">Брони друзей с кодом рекомендации</p>
@endsection
@section('body-content')
@include('admin.referral._shell_start')
@php $money = fn ($v) => \App\Services\Referral\ReferralNotifier::money((float) $v); @endphp
<form method="GET" class="row g-2 align-items-end mb-3">
    <div class="col-md-2"><label class="crancy__item-label">С</label><input class="crancy__item-input" type="date" name="from" value="{{ request('from') }}"></div>
    <div class="col-md-2"><label class="crancy__item-label">По</label><input class="crancy__item-input" type="date" name="to" value="{{ request('to') }}"></div>
    <div class="col-md-2"><label class="crancy__item-label">Статус</label>
        <select class="crancy__item-input" name="status"><option value="">Все</option>@foreach (\App\Models\Referral\ReferralRedemption::STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="crancy__item-label">Санаторий</label>
        <select class="crancy__item-input" name="sanatorium"><option value="">Все</option>@foreach ($sanatoriums as $s)<option value="{{ $s->id }}" @selected((string) request('sanatorium') === (string) $s->id)>{{ $s->title }}</option>@endforeach</select></div>
    <div class="col-md-1"><label class="crancy__item-label">Бонус</label>
        <select class="crancy__item-input" name="eligible"><option value="">Все</option><option value="1" @selected(request('eligible') === '1')>Да</option><option value="0" @selected(request('eligible') === '0')>Нет</option></select></div>
    <div class="col-md-2 d-flex gap-2">
        <button class="crancy-btn" type="submit">Фильтр</button>
        <a class="crancy-btn gsr-btn-alt" href="{{ route('admin.referral.redemptions.export', request()->query()) }}">CSV</a>
    </div>
</form>
<div class="table-responsive">
    <table class="table align-middle gsr-table">
        <thead><tr><th>Дата</th><th>Бронь</th><th>Друг</th><th>Код / пригласивший</th><th>Санаторий</th><th>%</th><th>Бонус положен</th><th>Статус</th><th>Бонус</th></tr></thead>
        <tbody>
        @forelse ($rows as $r)
            <tr>
                <td style="white-space:nowrap">{{ $r->created_at?->format('d.m.Y H:i') }}</td>
                <td>@if ($r->booking)<a href="{{ route('admin.tourbooking.bookings.show', $r->booking_id) }}">#{{ $r->booking->booking_code }}</a><br><span class="gsr-muted">{{ $money($r->booking->total) }}</span>@else <span class="gsr-muted">удалена</span> @endif</td>
                <td>{{ $r->friend_name }}<br><span class="gsr-muted">{{ $r->friend_phone }}@if ($r->friend_email)<br>{{ $r->friend_email }}@endif</span></td>
                <td>@if ($r->code)<a href="{{ route('admin.referral.referrer', $r->code) }}"><b>{{ $r->code->code }}</b></a><br><span class="gsr-muted">{{ $r->code->name }}</span>@endif</td>
                <td>{{ $r->sanatorium?->title }}</td>
                <td>{{ \App\Services\Referral\ReferralService::formatPercent($r->percent_snapshot) }}%</td>
                <td>@if ($r->eligible)<span class="gsr-badge gsr-badge--yes">да</span>@else<span class="gsr-badge gsr-badge--no">нет</span><br><span class="gsr-muted">{{ \App\Services\Referral\ReferralService::REASONS[$r->ineligible_reason] ?? $r->ineligible_reason }}</span>@endif</td>
                <td><span class="gsr-badge gsr-badge--{{ $r->status }}">{{ \App\Models\Referral\ReferralRedemption::STATUSES[$r->status] ?? $r->status }}</span></td>
                <td>@if ($r->reward)<b>{{ $money($r->reward->amount_usd) }}</b><br><span class="gsr-badge gsr-badge--{{ $r->reward->status }}">{{ \App\Models\Referral\ReferralReward::STATUSES[$r->reward->status] ?? '' }}</span>@else <span class="gsr-muted">—</span> @endif</td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center gsr-muted py-4">Броней по рекомендации пока нет.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $rows->links() }}
@include('admin.referral._shell_end')
@endsection
