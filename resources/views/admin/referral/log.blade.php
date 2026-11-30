@extends('admin.master_layout')
@section('title')<title>Приведи друга — журнал</title>@endsection
@section('body-header')
    <h3 class="crancy-header__title m-0">Журнал программы</h3>
    <p class="crancy-header__text">Кто, когда и что изменил</p>
@endsection
@section('body-content')
@include('admin.referral._shell_start')
@php
    $actions = [
        'settings_updated' => 'Настройки', 'percents_updated' => 'Проценты санаториев', 'service_percent_updated' => 'Процент санатория',
        'code_created' => 'Код создан', 'code_deactivated' => 'Код деактивирован', 'code_activated' => 'Код включён',
        'reward_created' => 'Бонус начислен', 'reward_recalculated' => 'Бонус пересчитан', 'reward_approved' => 'Бонус одобрен',
        'reward_revoked' => 'Бонус отозван', 'reward_paid_out' => 'Выплачено', 'reward_manual' => 'Ручной бонус',
        'rewards_applied' => 'Бонус применён', 'rewards_expired' => 'Бонусы истекли', 'final_price_set' => 'Итоговая цена',
        'booking_completed' => 'Бронь завершена', 'redemptions_exported' => 'Экспорт CSV',
    ];
@endphp
<div class="table-responsive">
    <table class="table align-middle gsr-table">
        <thead><tr><th>Когда</th><th>Кто</th><th>Действие</th><th>Объект</th><th>Детали</th></tr></thead>
        <tbody>
        @forelse ($logs as $l)
            <tr>
                <td style="white-space:nowrap">{{ $l->created_at->format('d.m.Y H:i') }}</td>
                <td>{{ $l->admin_name ?: '—' }}</td>
                <td>{{ $actions[$l->action] ?? $l->action }}</td>
                <td class="gsr-muted">{{ $l->subject_type }}{{ $l->subject_id ? ' #' . $l->subject_id : '' }}</td>
                <td style="white-space:pre-line">{{ $l->details }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center gsr-muted py-4">Записей пока нет.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $logs->links() }}
@include('admin.referral._shell_end')
@endsection
