{{-- Tabs of the «Приведи друга» admin section --}}
@php
    $refTabs = [
        'admin.referral.rewards' => 'Бонусы',
        'admin.referral.redemptions' => 'Брони по рекомендации',
        'admin.referral.referrers' => 'Пригласившие',
        'admin.referral.percents' => 'Проценты по санаториям',
        'admin.referral.settings' => 'Настройки',
        'admin.referral.log' => 'Журнал',
    ];
@endphp
<style>
    .gsr-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 20px; }
    .gsr-tabs a { padding: 8px 14px; border-radius: 8px; background: #f1f5f9; color: #334155; font-weight: 600; text-decoration: none; }
    .gsr-tabs a.is-active { background: #1a9e87; color: #fff; }
    .gsr-badge { display: inline-block; border-radius: 8px; padding: 2px 8px; font-size: 12px; font-weight: 700; white-space: nowrap; }
    .gsr-badge--pending { background: #fef3c7; color: #92400e; } .gsr-badge--available { background: #dcfce7; color: #166534; }
    .gsr-badge--used { background: #e0e7ff; color: #3730a3; } .gsr-badge--paid_out { background: #cffafe; color: #155e75; }
    .gsr-badge--expired, .gsr-badge--canceled { background: #f1f5f9; color: #475569; } .gsr-badge--revoked, .gsr-badge--no { background: #fee2e2; color: #991b1b; }
    .gsr-badge--yes, .gsr-badge--completed { background: #dcfce7; color: #166534; } .gsr-badge--confirmed { background: #dbeafe; color: #1e40af; }
    .gsr-muted { color: #64748b; font-size: 13px; }
    .gsr-table td, .gsr-table th { vertical-align: middle; }
    .gsr-inline { display: inline-flex; gap: 6px; align-items: center; flex-wrap: wrap; }
    .gsr-btn-alt, .gsr-btn-alt:hover { background: #fff !important; color: #1a2540 !important; border: 1px solid #cbd5e1 !important; }
    .gsr-actions form { display: flex; flex-direction: column; gap: 4px; align-items: stretch; }
    .gsr-actions input[type=text] { min-width: 0 !important; width: 100%; height: 34px; font-size: 13px; }
    .gsr-inline input[type=text] { min-width: 180px; height: 36px; border: 1px solid #d5dee8; border-radius: 8px; padding: 0 10px; }
    .gsr-btn-sm { padding: 6px 12px !important; font-size: 13px !important; line-height: 1.3 !important; height: auto !important; }
    .gsr-card { background: #fff; border: 1px solid #e8eef4; border-radius: 12px; padding: 18px; margin-bottom: 18px; }
    .gsr-help { background: #f8fafc; border-left: 3px solid #1a9e87; padding: 10px 14px; border-radius: 6px; color: #334155; font-size: 14px; }
</style>
<div class="gsr-tabs">
    @foreach ($refTabs as $route => $label)
        <a href="{{ route($route) }}" class="{{ Route::is($route) || ($route === 'admin.referral.referrers' && Route::is('admin.referral.referrer')) ? 'is-active' : '' }}">{{ $label }}</a>
    @endforeach
    <a href="{{ url('/ru/privedi-druga') }}" target="_blank" rel="noopener" style="background:#fff;border:1px solid #e2e8f0">Страница программы ↗</a>
</div>
