@extends('admin.master_layout')
@section('title')
    <title>{{ __('translate.Bookings list') }}</title>
@endsection

@section('body-header')
    <h3 class="crancy-header__title m-0">{{ __('translate.Bookings list') }}</h3>
    <p class="crancy-header__text">{{ __('translate.Dashboard') }} >> {{ __('translate.Bookings list') }}</p>
@endsection

@php
    $statusFilter = $statusFilter ?? null;
    $statusCounts = collect($statusCounts ?? []);
    $search = $search ?? '';
    $statusMeta = [
        'pending' => ['label' => __('translate.Pending'), 'class' => 'is-pending'],
        'success' => ['label' => __('translate.Success'), 'class' => 'is-success'],
        'confirmed' => ['label' => __('translate.Confirmed'), 'class' => 'is-confirmed'],
        'completed' => ['label' => __('translate.Completed'), 'class' => 'is-completed'],
        'cancelled' => ['label' => __('translate.Cancelled'), 'class' => 'is-cancelled'],
    ];
    $paymentMeta = [
        'success' => ['label' => __('translate.Paid'), 'class' => 'is-confirmed'],
        'completed' => ['label' => __('translate.Paid'), 'class' => 'is-confirmed'],
        'pending' => ['label' => __('translate.Pending'), 'class' => 'is-pending'],
    ];
    $tabUrl = function ($status) use ($search) {
        $params = array_filter(['status' => $status, 'q' => $search !== '' ? $search : null]);
        return route('admin.tourbooking.bookings.index', $params);
    };
@endphp

@section('body-content')
    <style>
        .gsb { --gsb-accent: #0f766e; --gsb-line: #e8eef4; --gsb-muted: #64748b; --gsb-ink: #1a2540; }
        .gsb-card { background: #fff; border-radius: 16px; padding: 24px; }
        .gsb-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px 16px; margin-bottom: 16px; }
        .gsb-head h4 { margin: 0; font-size: 20px; font-weight: 700; color: var(--gsb-ink); }
        .gsb-head h4 small { font-size: 14px; font-weight: 500; color: var(--gsb-muted); margin-left: 6px; }
        .gsb-search { display: flex; gap: 8px; flex: 1 1 320px; max-width: 460px; }
        .gsb-search input { flex: 1 1 auto; width: auto; min-width: 0; margin: 0; height: 42px; border: 1px solid var(--gsb-line); border-radius: 10px; padding: 0 14px; font-size: 14px; color: var(--gsb-ink); background: #f8fafc; }
        .gsb-search input:focus { outline: none; border-color: var(--gsb-accent); background: #fff; box-shadow: 0 0 0 3px rgba(15, 118, 110, .12); }
        .gsb-search button, .gsb-search a { height: 42px; border-radius: 10px; padding: 0 16px; font-size: 14px; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; }
        .gsb-search button, .gsb-search a { flex: 0 0 auto; width: auto; margin: 0; }
        .gsb-search button { border: 0; background: var(--gsb-accent); color: #fff; }
        .gsb-search a { border: 1px solid var(--gsb-line); color: var(--gsb-muted); background: #fff; }
        .gsb-tabs { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 4px; margin-bottom: 16px; scrollbar-width: thin; }
        .gsb-tab { flex: 0 0 auto; display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 999px; border: 1px solid var(--gsb-line); color: var(--gsb-muted); font-size: 14px; font-weight: 500; background: #fff; transition: background-color .15s, color .15s, border-color .15s; }
        .gsb-tab:hover { color: var(--gsb-ink); border-color: #cbd5e1; }
        .gsb-tab.active { background: var(--gsb-accent); border-color: var(--gsb-accent); color: #fff; }
        .gsb-tab span { min-width: 22px; padding: 1px 7px; border-radius: 999px; background: #f1f5f9; color: var(--gsb-ink); font-size: 12px; text-align: center; font-variant-numeric: tabular-nums; }
        .gsb-tab.active span { background: rgba(255, 255, 255, .22); color: #fff; }

        .gsb-table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .gsb-table th { padding: 10px 12px; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; color: var(--gsb-muted); background: #f8fafc; border-bottom: 1px solid var(--gsb-line); white-space: nowrap; }
        .gsb-table th:first-child { border-radius: 10px 0 0 10px; }
        .gsb-table th:last-child { border-radius: 0 10px 10px 0; text-align: right; }
        .gsb-table td { padding: 14px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; font-size: 14px; color: var(--gsb-ink); }
        .gsb-table tbody tr:hover td { background: #fafcfd; }
        .gsb-code { font-weight: 700; font-variant-numeric: tabular-nums; color: var(--gsb-ink); }
        .gsb-code:hover { color: var(--gsb-accent); }
        .gsb-sub { display: block; margin-top: 2px; font-size: 12px; color: var(--gsb-muted); line-height: 1.4; }
        .gsb-name { font-weight: 600; overflow-wrap: break-word; hyphens: auto; }
        .gsb-table td:nth-child(2) { min-width: 160px; }
        .gsb-service { max-width: 260px; overflow-wrap: anywhere; }
        .gsb-amount { font-weight: 700; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .gsb-due { color: #b45309; }
        .gsb-badges { display: flex; flex-wrap: wrap; gap: 4px; }
        .gsb-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; line-height: 1.5; white-space: nowrap; background: #f1f5f9; color: #475569; }
        .gsb-badge.is-pending { background: #fef3c7; color: #92400e; }
        .gsb-badge.is-success { background: #e0f2fe; color: #075985; }
        .gsb-badge.is-confirmed { background: #dcfce7; color: #166534; }
        .gsb-badge.is-completed { background: #ccfbf1; color: #115e59; }
        .gsb-badge.is-cancelled { background: #fee2e2; color: #991b1b; }
        .gsb-badge--soft { background: transparent; border: 1px solid var(--gsb-line); color: var(--gsb-muted); font-weight: 500; }
        .gsb-actions { display: flex; justify-content: flex-end; gap: 6px; }
        .gsb-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 36px; min-width: 36px; padding: 0 12px; border-radius: 9px; border: 1px solid var(--gsb-line); background: #fff; color: var(--gsb-ink); font-size: 13px; font-weight: 500; white-space: nowrap; transition: background-color .15s, color .15s, border-color .15s; }
        .gsb-btn:hover { border-color: var(--gsb-accent); color: var(--gsb-accent); }
        .gsb-btn--danger { color: #b91c1c; padding: 0; }
        .gsb-btn--danger:hover { background: #fef2f2; border-color: #fecaca; color: #b91c1c; }
        .gsb-empty { padding: 48px 16px; text-align: center; color: var(--gsb-muted); }
        .gsb-empty i { display: block; font-size: 32px; margin-bottom: 10px; color: #cbd5e1; }
        .gsb-pager { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-top: 20px; font-size: 14px; color: var(--gsb-muted); }
        .gsb-pager nav { overflow-x: auto; max-width: 100%; }
        .gsb-pager .pagination { margin: 0; flex-wrap: wrap; }

        @media (max-width: 991.98px) {
            .gsb-card { padding: 16px; border-radius: 12px; }
            .gsb-search { max-width: none; flex-basis: 100%; }
            .gsb-table thead { display: none; }
            .gsb-table, .gsb-table tbody, .gsb-table tr, .gsb-table td { display: block; width: 100%; }
            .gsb-table tr { border: 1px solid var(--gsb-line); border-radius: 12px; padding: 12px 14px; margin-bottom: 12px; }
            .gsb-table tbody tr:hover td { background: transparent; }
            .gsb-table td { display: grid; grid-template-columns: 110px minmax(0, 1fr); gap: 10px; align-items: start; padding: 7px 0; border-bottom: 1px dashed #eef2f6; }
            .gsb-table td::before { content: attr(data-label); font-size: 12px; font-weight: 600; color: var(--gsb-muted); padding-top: 1px; }
            .gsb-table td.gsb-td-top { grid-template-columns: minmax(0, 1fr) auto; align-items: center; padding-top: 0; }
            .gsb-table td.gsb-td-top::before { display: none; }
            .gsb-table td.gsb-td-actions { grid-template-columns: 1fr; border-bottom: 0; padding-bottom: 0; padding-top: 12px; }
            .gsb-table td.gsb-td-actions::before { display: none; }
            .gsb-actions { justify-content: stretch; }
            .gsb-actions .gsb-btn:first-child { flex: 1; }
            .gsb-service { max-width: none; }
            .gsb-hide-mobile { display: none !important; }
        }
        @media (min-width: 992px) { .gsb-show-mobile { display: none !important; } }
    </style>

    <section class="crancy-adashboard crancy-show">
        <div class="container container__bscreen">
            <div class="row">
                <div class="col-12">
                    <div class="crancy-body">
                        <div class="crancy-dsinner">
                            <div class="gsb gsb-card mg-top-30">

                                <div class="gsb-head">
                                    <h4>{{ __('translate.Bookings list') }} <small>{{ $bookings->total() }}</small></h4>
                                    <form class="gsb-search" method="GET" action="{{ route('admin.tourbooking.bookings.index') }}" role="search">
                                        @if ($statusFilter)
                                            <input type="hidden" name="status" value="{{ $statusFilter }}">
                                        @endif
                                        <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('translate.Booking Code') }}, {{ __('translate.Name') }}, {{ __('translate.Phone') }}" aria-label="{{ __('translate.Search') }}">
                                        <button type="submit"><i class="fas fa-search"></i> <span class="gsb-hide-mobile">{{ __('translate.Search') }}</span></button>
                                        @if ($search !== '')
                                            <a href="{{ route('admin.tourbooking.bookings.index', array_filter(['status' => $statusFilter])) }}" aria-label="{{ __('translate.Close') }}"><i class="fas fa-times"></i></a>
                                        @endif
                                    </form>
                                </div>

                                <nav class="gsb-tabs" aria-label="{{ __('translate.Status') }}">
                                    <a href="{{ $tabUrl(null) }}" class="gsb-tab {{ $statusFilter ? '' : 'active' }}">
                                        {{ __('translate.All') }} <span>{{ $statusCounts->sum() }}</span>
                                    </a>
                                    @foreach ($statusMeta as $key => $meta)
                                        @if ($statusCounts->get($key) || $statusFilter === $key || $key !== 'success')
                                            <a href="{{ $tabUrl($key) }}" class="gsb-tab {{ $statusFilter === $key ? 'active' : '' }}">
                                                {{ $meta['label'] }} <span>{{ (int) $statusCounts->get($key, 0) }}</span>
                                            </a>
                                        @endif
                                    @endforeach
                                </nav>

                                @if ($bookings->count())
                                    <table class="gsb-table">
                                        <thead>
                                            <tr>
                                                <th>{{ __('translate.Booking Code') }}</th>
                                                <th>{{ __('translate.Guest') }}</th>
                                                <th>{{ __('translate.Service Title') }}</th>
                                                <th>{{ __('translate.Dates') }}</th>
                                                <th>{{ __('translate.Total Amount') }}</th>
                                                <th>{{ __('translate.Status') }}</th>
                                                <th>{{ __('translate.Action') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($bookings as $booking)
                                                @php
                                                    $st = $statusMeta[$booking->booking_status] ?? ['label' => ucfirst((string) $booking->booking_status), 'class' => ''];
                                                    $pay = $paymentMeta[$booking->payment_status] ?? ['label' => ucfirst((string) $booking->payment_status), 'class' => ''];
                                                    $in = $booking->check_in_date ? \Carbon\Carbon::parse($booking->check_in_date) : null;
                                                    $out = $booking->check_out_date ? \Carbon\Carbon::parse($booking->check_out_date) : null;
                                                    $guestsCount = (int) $booking->adults + (int) $booking->children;
                                                @endphp
                                                <tr>
                                                    <td class="gsb-td-top" data-label="{{ __('translate.Booking Code') }}">
                                                        <div>
                                                            <a href="{{ route('admin.tourbooking.bookings.show', $booking) }}" class="gsb-code">#{{ $booking->booking_code ?? 'N/A' }}</a>
                                                            <span class="gsb-sub">{{ $booking->created_at?->format('d.m.Y H:i') }}</span>
                                                        </div>
                                                        <span class="gsb-badge {{ $st['class'] }} gsb-show-mobile">{{ $st['label'] }}</span>
                                                    </td>
                                                    <td data-label="{{ __('translate.Guest') }}">
                                                        <div>
                                                            <span class="gsb-name">{{ $booking->customer_name ?: ($booking->user->name ?? '—') }}</span>
                                                            @if ($booking->customer_phone)
                                                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $booking->customer_phone) }}" class="gsb-sub">{{ $booking->customer_phone }}</a>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td data-label="{{ __('translate.Service Title') }}">
                                                        <div class="gsb-service">
                                                            {{ Str::limit($booking->service->title ?? '—', 60) }}
                                                            @if ($booking->service?->location)
                                                                <span class="gsb-sub"><i class="fas fa-map-marker-alt"></i> {{ Str::limit($booking->service->location, 40) }}</span>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td data-label="{{ __('translate.Dates') }}">
                                                        <div>
                                                            @if ($in)
                                                                <span style="white-space:nowrap">{{ $in->format('d.m.Y') }}@if ($out) – {{ $out->format('d.m.Y') }}@endif</span>
                                                            @else
                                                                —
                                                            @endif
                                                            <span class="gsb-sub">
                                                                @if ($in && $out && $out->gt($in)){{ $in->diffInDays($out) }} {{ __('translate.nights') }} · @endif
                                                                <i class="fas fa-user"></i> {{ $guestsCount }}
                                                            </span>
                                                        </div>
                                                    </td>
                                                    <td data-label="{{ __('translate.Total Amount') }}">
                                                        <div>
                                                            <span class="gsb-amount">{{ currency($booking->total) }}</span>
                                                            @if ($booking->due_amount > 0)
                                                                <span class="gsb-sub gsb-due">{{ __('translate.Due Amount') }}: {{ currency($booking->due_amount) }}</span>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td data-label="{{ __('translate.Status') }}">
                                                        <div class="gsb-badges">
                                                            <span class="gsb-badge {{ $st['class'] }} gsb-hide-mobile">{{ $st['label'] }}</span>
                                                            @if ($booking->payment_status)
                                                                <span class="gsb-badge gsb-badge--soft" title="{{ __('translate.Payment Status') }}"><i class="fas fa-credit-card"></i> {{ $pay['label'] }}</span>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td class="gsb-td-actions" data-label="{{ __('translate.Action') }}">
                                                        <div class="gsb-actions">
                                                            <a href="{{ route('admin.tourbooking.bookings.show', $booking) }}" class="gsb-btn">
                                                                <i class="fas fa-eye"></i> {{ __('translate.Details') }}
                                                            </a>
                                                            <a onclick="itemDeleteConfrimation({{ $booking->id }})" href="javascript:;"
                                                                data-bs-toggle="modal" data-bs-target="#exampleModal"
                                                                class="gsb-btn gsb-btn--danger" title="{{ __('translate.Delete') }}" aria-label="{{ __('translate.Delete') }}">
                                                                <i class="fas fa-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @else
                                    <div class="gsb-empty">
                                        <i class="far fa-calendar-times"></i>
                                        {{ __('translate.No Data Found') }}
                                    </div>
                                @endif

                                @if ($bookings->hasPages() || $bookings->total())
                                    <div class="gsb-pager">
                                        <span>{{ $bookings->firstItem() ?? 0 }}–{{ $bookings->lastItem() ?? 0 }} / {{ $bookings->total() }}</span>
                                        @if ($bookings->hasPages())
                                            {{ $bookings->onEachSide(1)->links('pagination::bootstrap-4') }}
                                        @endif
                                    </div>
                                @endif

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">{{ __('translate.Delete Confirmation') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>{{ __('translate.Are you realy want to delete this item?') }}</p>
                </div>
                <div class="modal-footer">
                    <form
                        id="item_delect_confirmation" class="delet_modal_form" method="POST">
                        @csrf
                        @method('DELETE')

                        <button type="button" class="btn btn-secondary"
                            data-bs-dismiss="modal">{{ __('translate.Close') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('translate.Yes, Delete') }}</button>

                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js_section')
    <script>
        "use strict"

        function itemDeleteConfrimation(id) {
            $("#item_delect_confirmation").attr("action", '{{ url('admin/tourbooking/bookings') }}' + "/" + id)
        }

    </script>
@endpush
