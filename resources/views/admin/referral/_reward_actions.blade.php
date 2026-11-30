{{-- Approve / revoke / paid out for one bonus. Expects $r (ReferralReward). --}}
@if (in_array($r->status, ['pending', 'available'], true))
    <div class="d-flex flex-column gap-2 gsr-actions" style="max-width:230px">
        @if ($r->status === 'pending')
            <form method="POST" action="{{ route('admin.referral.rewards.approve', $r) }}">@csrf<button class="crancy-btn gsr-btn-sm" type="submit">Одобрить</button></form>
        @endif
        <form method="POST" action="{{ route('admin.referral.rewards.paid-out', $r) }}" class="gsr-inline" onsubmit="return this.comment.value.trim() !== '' || (alert('Добавьте комментарий'), false)">
            @csrf
            <input type="text" name="comment" placeholder="Комментарий (выплата)" maxlength="500">
            <button class="crancy-btn gsr-btn-sm gsr-btn-alt" type="submit">Выплачено</button>
        </form>
        <form method="POST" action="{{ route('admin.referral.rewards.revoke', $r) }}" class="gsr-inline" onsubmit="return this.comment.value.trim() !== '' ? confirm('Отозвать бонус?') : (alert('Добавьте комментарий'), false)">
            @csrf
            <input type="text" name="comment" placeholder="Причина отзыва" maxlength="500">
            <button class="crancy-btn gsr-btn-sm crancy-btn__danger" type="submit">Отозвать</button>
        </form>
    </div>
@else
    <span class="gsr-muted">—</span>
@endif
