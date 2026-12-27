@extends('admin.master_layout')
@section('title')
    <title>{{ __('translate.Booking Details') }}</title>
@endsection

@section('body-header')
    <h3 class="crancy-header__title m-0">{{ __('translate.Booking Details') }}</h3>
    <p class="crancy-header__text">{{ __('translate.Dashboard') }} >> {{ __('translate.Booking Details') }}</p>
@endsection

@section('body-content')
    @php
        $statusClass = [
            'pending' => 'is-pending',
            'success' => 'is-success',
            'confirmed' => 'is-confirmed',
            'completed' => 'is-completed',
            'cancelled' => 'is-cancelled',
        ][$booking->booking_status] ?? '';
        $statusLabel = [
            'pending' => __('translate.Pending'),
            'success' => __('translate.Success'),
            'confirmed' => __('translate.Confirmed'),
            'completed' => __('translate.Completed'),
            'cancelled' => __('translate.Cancelled'),
        ][$booking->booking_status] ?? ucfirst((string) $booking->booking_status);
        $paymentLabel = in_array($booking->payment_status, ['completed', 'success'], true)
            ? __('translate.Paid')
            : ($booking->payment_status === 'pending' ? __('translate.Pending') : ucfirst((string) $booking->payment_status));
        $paymentClass = in_array($booking->payment_status, ['completed', 'success'], true) ? 'is-confirmed' : 'is-pending';
        $rrSentAt = ($booking->meta_data ?? [])['review_requested_at'] ?? null;
        $rrCan = \Modules\TourBooking\App\Services\ReviewRequest::stayEnded($booking) && !$booking->is_reviewed;
    @endphp
    <style>
        .gsd { --gsd-accent: #0f766e; --gsd-line: #e8eef4; --gsd-muted: #64748b; --gsd-ink: #1a2540; color: var(--gsd-ink); }
        .gsd-card { background: #fff; border-radius: 16px; padding: 24px; border: 1px solid #eef2f6; }
        .gsd-top { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 16px; }
        .gsd-back { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: var(--gsd-muted); margin-bottom: 6px; }
        .gsd-back:hover { color: var(--gsd-accent); }
        .gsd-code { margin: 0; font-size: 24px; font-weight: 700; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
        .gsd-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; margin-top: 8px; font-size: 13px; color: var(--gsd-muted); }
        .gsd-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; line-height: 1.5; white-space: nowrap; background: #f1f5f9; color: #475569; }
        .gsd-badge.is-pending { background: #fef3c7; color: #92400e; }
        .gsd-badge.is-success { background: #e0f2fe; color: #075985; }
        .gsd-badge.is-confirmed { background: #dcfce7; color: #166534; }
        .gsd-badge.is-completed { background: #ccfbf1; color: #115e59; }
        .gsd-badge.is-cancelled { background: #fee2e2; color: #991b1b; }
        .gsd-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .gsd-actions form { display: contents; }
        .gsd-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; height: 40px; padding: 0 16px; border-radius: 10px; border: 1px solid var(--gsd-line); background: #fff; color: var(--gsd-ink); font-size: 14px; font-weight: 500; white-space: nowrap; transition: background-color .15s, color .15s, border-color .15s; }
        .gsd-btn:hover { border-color: var(--gsd-accent); color: var(--gsd-accent); }
        .gsd-btn--ok { background: var(--gsd-accent); border-color: var(--gsd-accent); color: #fff; }
        .gsd-btn--ok:hover { background: #115e59; color: #fff; }
        .gsd-btn--danger { color: #b91c1c; }
        .gsd-btn--danger:hover { background: #fef2f2; border-color: #fecaca; color: #b91c1c; }
        .gsd-sum { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-top: 20px; }
        .gsd-sum div { background: #f8fafc; border-radius: 12px; padding: 12px 14px; min-width: 0; }
        .gsd-sum span { display: block; font-size: 12px; color: var(--gsd-muted); margin-bottom: 2px; }
        .gsd-sum b { font-size: 17px; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
        .gsd-sum .gsd-due b { color: #b45309; }
        .gsd-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; margin-top: 16px; }
        .gsd-h { display: flex; align-items: center; gap: 8px; margin: 0 0 12px; font-size: 15px; font-weight: 700; }
        .gsd-h i { color: var(--gsd-accent); width: 16px; text-align: center; }
        .gsd-kv { margin: 0; }
        .gsd-kv > div { display: grid; grid-template-columns: minmax(96px, 40%) minmax(0, 1fr); gap: 10px; padding: 8px 0; border-top: 1px solid #f1f5f9; font-size: 14px; line-height: 1.45; }
        .gsd-kv > div:first-child { border-top: 0; padding-top: 0; }
        .gsd-kv dt { font-weight: 400; color: var(--gsd-muted); }
        .gsd-kv dd { margin: 0; overflow-wrap: anywhere; }
        .gsd-kv a { color: var(--gsd-ink); text-decoration: underline; text-decoration-color: #cbd5e1; text-underline-offset: 3px; }
        .gsd-kv a:hover { color: var(--gsd-accent); }
        .gsd-note { margin-top: 12px; padding: 10px 12px; border-radius: 10px; background: #fffbeb; font-size: 14px; white-space: pre-line; overflow-wrap: anywhere; }
        .gsd-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .gsd-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .gsd-table th, .gsd-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        .gsd-table thead th { font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; color: var(--gsd-muted); background: #f8fafc; }
        .gsd-table tfoot th { font-size: 15px; border-bottom: 0; border-top: 2px solid var(--gsd-line); }
        .gsd-num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .gsd .card { border-radius: 16px; overflow: hidden; }
        @media (max-width: 1199.98px) { .gsd-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 767.98px) {
            .gsd-card { padding: 16px; border-radius: 12px; }
            .gsd-code { font-size: 20px; }
            .gsd-actions { width: 100%; }
            .gsd-actions .gsd-btn, .gsd-actions form .gsd-btn { flex: 1 1 calc(50% - 4px); padding: 0 10px; }
            .gsd-sum { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .gsd-grid { grid-template-columns: 1fr; }
        }
    </style>

    <section class="crancy-adashboard crancy-show">
        <div class="container container__bscreen">
            <div class="row">
                <div class="col-12">
                    <div class="crancy-body">
                        <div class="crancy-dsinner gsd mg-top-30">

                            <div class="gsd-card">
                                <div class="gsd-top">
                                    <div>
                                        <a href="{{ route('admin.tourbooking.bookings.index') }}" class="gsd-back"><i class="fa fa-arrow-left"></i> {{ __('translate.Back') }}</a>
                                        <h4 class="gsd-code">#{{ $booking->booking_code }}</h4>
                                        <div class="gsd-meta">
                                            <span class="gsd-badge {{ $statusClass }}">{{ $statusLabel }}</span>
                                            <span class="gsd-badge {{ $paymentClass }}"><i class="fas fa-credit-card"></i> {{ $paymentLabel }}</span>
                                            @if ($booking->created_at)
                                                <span>{{ __('translate.Created') }}: {{ $booking->created_at->format('d.m.Y H:i') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="gsd-actions">
                                        @if ($booking->booking_status == 'pending' || $booking->booking_status == 'success')
                                            <a href="#" class="gsd-btn gsd-btn--ok" data-bs-toggle="modal" data-bs-target="#confirmModal">
                                                <i class="fa fa-check"></i> {{ __('translate.Confirm Booking') }}
                                            </a>
                                            <a href="#" class="gsd-btn gsd-btn--danger" data-bs-toggle="modal" data-bs-target="#cancelModal">
                                                <i class="fa fa-times"></i> {{ __('translate.Cancel Booking') }}
                                            </a>
                                        @endif
                                        @if ($rrCan)
                                            <form action="{{ route('admin.tourbooking.bookings.review-request', $booking->id) }}" method="POST"
                                                @if ($rrSentAt) onsubmit="return confirm('Запрос уже отправлен {{ \Carbon\Carbon::parse($rrSentAt)->format('d.m.Y') }}. Отправить ещё раз?')" @endif>
                                                @csrf
                                                <button type="submit" class="gsd-btn" title="{{ $rrSentAt ? 'Отправлено ' . \Carbon\Carbon::parse($rrSentAt)->format('d.m.Y H:i') : 'Письмо гостю со ссылкой на форму отзыва' }}">
                                                    <i class="fa fa-star"></i>
                                                    {{ $rrSentAt ? 'Запросить отзыв повторно' : 'Запросить отзыв' }}
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('admin.tourbooking.bookings.invoice', $booking->id) }}" class="gsd-btn" target="_blank">
                                            <i class="fa fa-file-invoice"></i> {{ __('translate.View Invoice') }}
                                        </a>
                                    </div>
                                </div>

                                <div class="gsd-sum">
                                    <div><span>{{ __('translate.Total Amount') }}</span><b>{{ currency($booking->total) }}</b></div>
                                    <div><span>{{ __('translate.Paid Amount') }}</span><b>{{ currency($booking->paid_amount) }}</b></div>
                                    <div class="{{ $booking->due_amount > 0 ? 'gsd-due' : '' }}"><span>{{ __('translate.Due Amount') }}</span><b>{{ currency(max(0, (float) $booking->due_amount)) }}</b></div>
                                    <div><span>{{ __('translate.Payment Method') }}</span><b>{{ $booking->payment_method ? ucfirst($booking->payment_method) : '—' }}</b></div>
                                </div>
                            </div>

                            <div class="gsd-grid">
                                <div class="gsd-card">
                                    <h5 class="gsd-h"><i class="fas fa-user"></i> {{ __('translate.Billed To') }}</h5>
                                    <dl class="gsd-kv">
                                        <div><dt>{{ __('translate.Name') }}</dt><dd>{{ $booking->customer_name ?: '—' }}</dd></div>
                                        <div><dt>{{ __('translate.Phone') }}</dt><dd>
                                            @if ($booking->customer_phone)
                                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $booking->customer_phone) }}">{{ $booking->customer_phone }}</a>
                                            @else — @endif
                                        </dd></div>
                                        <div><dt>{{ __('translate.Email') }}</dt><dd>
                                            @if ($booking->customer_email)
                                                <a href="mailto:{{ $booking->customer_email }}">{{ $booking->customer_email }}</a>
                                            @else — @endif
                                        </dd></div>
                                        <div><dt>{{ __('translate.Address') }}</dt><dd>{{ $booking->customer_address ?: '—' }}</dd></div>
                                    </dl>
                                    @if ($booking->customer_notes)
                                        <div class="gsd-note">{{ $booking->customer_notes }}</div>
                                    @endif
                                </div>

                                <div class="gsd-card">
                                    <h5 class="gsd-h"><i class="fas fa-hotel"></i> {{ __('translate.Service Information') }}</h5>
                                    <dl class="gsd-kv">
                                        <div><dt>{{ __('translate.Title') }}</dt><dd>{{ $booking->service->title ?? '—' }}</dd></div>
                                        @if ($booking->room)
                                            <div><dt>{{ __('translate.Room') }}</dt><dd>{{ $booking->room->name }}</dd></div>
                                        @endif
                                        <div><dt>{{ __('translate.Location') }}</dt><dd>{{ $booking?->service?->location ?: '—' }}</dd></div>
                                    </dl>
                                </div>

                                <div class="gsd-card">
                                    <h5 class="gsd-h"><i class="far fa-calendar-alt"></i> {{ __('translate.Booking Information') }}</h5>
                                    <dl class="gsd-kv">
                                        <div><dt>{{ __('translate.Check in Date') }}</dt><dd>
                                            {{ $booking->check_in_date ? date('d.m.Y', strtotime($booking->check_in_date)) : '—' }}
                                            @if ($booking->check_in_time) · {{ \Carbon\Carbon::parse($booking->check_in_time)->format('H:i') }} @endif
                                        </dd></div>
                                        @if ($booking->check_out_date)
                                            <div><dt>{{ __('translate.Check out Date') }}</dt><dd>
                                                {{ date('d.m.Y', strtotime($booking->check_out_date)) }}
                                                @if ($booking->check_out_time) · {{ \Carbon\Carbon::parse($booking->check_out_time)->format('H:i') }} @endif
                                            </dd></div>
                                        @endif
                                        @if ($booking->nights)
                                            <div><dt>{{ __('translate.Nights') }}</dt><dd>{{ $booking->nights }}</dd></div>
                                        @endif
                                        <div><dt>{{ __('translate.Adults') }}</dt><dd>{{ (int) $booking->adults }}</dd></div>
                                        <div><dt>{{ __('translate.Children') }}</dt><dd>{{ (int) $booking->children }}</dd></div>
                                        @if ($booking->infants > 0)
                                            <div><dt>{{ __('translate.Infants') }}</dt><dd>{{ (int) $booking->infants }}</dd></div>
                                        @endif
                                    </dl>
                                </div>
                            </div>

                            @include('admin.referral._booking_block')

                            <div class="gsd-card mt-4">
                                <h5 class="gsd-h"><i class="fas fa-receipt"></i> {{ __('translate.Price Details') }}</h5>
                                <div class="gsd-table-wrap">
                                    <table class="gsd-table">
                                        <thead>
                                            <tr>
                                                <th>{{ __('translate.Description') }}</th>
                                                <th class="gsd-num">{{ __('translate.Amount') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @if ($booking->is_per_person == 1)
                                                <tr>
                                                    <td>{{ __('translate.Adult Price') }} ({{ $booking->adult_price }} × {{ $booking->adults }} {{ __('translate.Adults') }})</td>
                                                    <td class="gsd-num">{{ currency($booking->adult_price * $booking->adults) }}</td>
                                                </tr>
                                                <tr>
                                                    <td>{{ __('translate.Child Price') }} ({{ $booking->child_price }} × {{ $booking->children }} {{ __('translate.Child') }})</td>
                                                    <td class="gsd-num">{{ currency($booking->child_price * $booking->children) }}</td>
                                                </tr>
                                                <tr>
                                                    <td>{{ __('translate.Extra charges') }}</td>
                                                    <td class="gsd-num">{{ currency($booking->extra_charges) }}</td>
                                                </tr>
                                            @else
                                                <tr>
                                                    <td>{{ __('translate.Service Price') }}</td>
                                                    <td class="gsd-num">{{ currency($booking->service_price) }}</td>
                                                </tr>
                                            @endif
                                            @if ($booking->infants > 0 && ($booking->service->infant_price ?? 0) > 0)
                                                <tr>
                                                    <td>{{ __('translate.Infant Price') }} × {{ $booking->infants }} {{ __('translate.Infants') }}</td>
                                                    <td class="gsd-num">{{ currency($booking->service->infant_price * $booking->infants) }}</td>
                                                </tr>
                                            @endif
                                            @if ($booking->tax > 0)
                                                <tr>
                                                    <td>{{ __('translate.Tax') }} ({{ $booking->tax_percentage }}%)</td>
                                                    <td class="gsd-num">{{ currency($booking->tax) }}</td>
                                                </tr>
                                            @endif
                                        </tbody>
                                        <tfoot>
                                            <tr>
                                                <th>{{ __('translate.Total') }}</th>
                                                <th class="gsd-num">{{ currency($booking->total) }}</th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>

                            @if ($extra_services->count() > 0)
                                <div class="gsd-card mt-4">
                                    <h5 class="gsd-h"><i class="fas fa-plus-circle"></i> {{ __('translate.Extra Services List') }}</h5>
                                    <div class="gsd-table-wrap">
                                        <table class="gsd-table">
                                            <tbody>
                                                @foreach ($extra_services as $extra)
                                                    <tr>
                                                        <td>{{ $extra->name }} <span class="text-muted">({{ Str::title(str_replace('_', ' ', $extra->price_type)) }})</span></td>
                                                        <td class="gsd-num">{{ currency($extra->price) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif

                            @if (!empty($bookingExtras) && $bookingExtras->count() > 0)
                                @php
                                    $nightsCount = $booking->nights ?: 1;
                                    $extrasTotal = collect($bookingExtras)->sum(fn($e) => (float)($e['amount_per_night'] ?? 0)) * $nightsCount;
                                @endphp
                                <div class="gsd-card mt-4">
                                    <h5 class="gsd-h"><i class="fa fa-list-check"></i> {{ __('translate.Customer Selections') }}</h5>
                                    <div class="gsd-table-wrap">
                                        <table class="gsd-table" style="min-width:600px">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>{{ __('translate.Type') }}</th>
                                                    <th>{{ __('translate.Name') }}</th>
                                                    <th class="gsd-num">{{ __('translate.Quantity') }}</th>
                                                    <th class="gsd-num">{{ __('translate.Per night') }}</th>
                                                    <th class="gsd-num">× {{ $nightsCount }} {{ __('translate.nights') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($bookingExtras as $i => $extra)
                                                    @php
                                                        $typeBadge = match($extra['type'] ?? '') {
                                                            'adult' => '<span class="gsd-badge is-success">' . e(__('translate.Per extra adult')) . '</span>',
                                                            'child' => '<span class="gsd-badge is-pending">' . e(__('translate.Per extra child')) . '</span>',
                                                            'optional' => '<span class="gsd-badge">' . e(__('translate.Optional add-on')) . '</span>',
                                                            default => '<span class="gsd-badge">—</span>',
                                                        };
                                                        $perNight = (float) ($extra['amount_per_night'] ?? 0);
                                                        $totalLine = $perNight * $nightsCount;
                                                    @endphp
                                                    <tr>
                                                        <td>{{ $i + 1 }}</td>
                                                        <td>{!! $typeBadge !!}</td>
                                                        <td>{{ $extra['name'] ?? '—' }}</td>
                                                        <td class="gsd-num">{{ $extra['quantity'] ?? 1 }}</td>
                                                        <td class="gsd-num">{{ currency($perNight) }}</td>
                                                        <td class="gsd-num">{{ currency($totalLine) }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <th colspan="5" class="gsd-num">{{ __('translate.Extras total') }}</th>
                                                    <th class="gsd-num">{{ currency($extrasTotal) }}</th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            @endif

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Confirm Booking Modal -->
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmModalLabel">{{ __('translate.Confirm Booking') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('admin.tourbooking.bookings.confirm', ['id' => $booking->id]) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <p>{{ __('translate.Are you sure you want to confirm this booking?') }}</p>
                        <div class="form-group">
                            <label>{{ __('translate.Confirmation Message') }} ({{ __('translate.Optional') }})</label>
                            <textarea class="form-control" name="confirmation_message" rows="3"
                                placeholder="{{ __('translate.Enter message to send to customer') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="crancy-btn crancy-btn__default"
                            data-bs-dismiss="modal">{{ __('translate.Cancel') }}</button>
                        <button type="submit"
                            class="crancy-btn crancy-btn__success">{{ __('translate.Confirm Booking') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Cancel Booking Modal -->
    <div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cancelModalLabel">{{ __('translate.Cancel Booking') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('admin.tourbooking.bookings.cancel', ['id' => $booking->id]) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <p>{{ __('translate.Are you sure you want to cancel this booking?') }}</p>
                        <div class="form-group">
                            <label>{{ __('translate.Cancellation Reason') }} *</label>
                            <textarea class="form-control" name="cancellation_reason" rows="3" required
                                placeholder="{{ __('translate.Enter reason for cancellation') }}"></textarea>
                        </div>
                        <div class="form-group mt-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="refund" id="refundCheck">
                                <label class="form-check-label" for="refundCheck">
                                    {{ __('translate.Process Refund') }}
                                </label>
                            </div>
                        </div>
                        <div class="form-group mt-3 refund-amount-container d-none">
                            <label>{{ __('translate.Refund Amount') }}</label>
                            <input type="number" class="form-control" name="refund_amount" step="0.01"
                                min="0" max="{{ $booking->paid_amount }}" value="{{ $booking->paid_amount }}">
                            <small class="text-muted">{{ __('translate.Maximum refund amount is') }}
                                {{ currency($booking->paid_amount) }}</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="crancy-btn crancy-btn__default"
                            data-bs-dismiss="modal">{{ __('translate.Close') }}</button>
                        <button type="submit"
                            class="crancy-btn crancy-btn__danger">{{ __('translate.Cancel Booking') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Add Note Modal -->
    <div class="modal fade" id="addNoteModal" tabindex="-1" aria-labelledby="addNoteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addNoteModalLabel">{{ __('translate.Add Admin Note') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('admin.tourbooking.bookings.add-note', $booking->id) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label>{{ __('translate.Note') }} *</label>
                            <textarea class="form-control" name="note" rows="3" required
                                placeholder="{{ __('translate.Enter your note') }}"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="crancy-btn crancy-btn__default"
                            data-bs-dismiss="modal">{{ __('translate.Cancel') }}</button>
                        <button type="submit" class="crancy-btn">{{ __('translate.Add Note') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection
@push('js_section')
    <script>
        (function($) {
            "use strict"
            $(document).ready(function() {
                // Show/hide refund amount based on checkbox
                $('#refundCheck').on('change', function() {
                    if ($(this).is(':checked')) {
                        $('.refund-amount-container').removeClass('d-none');
                    } else {
                        $('.refund-amount-container').addClass('d-none');
                    }
                });
            });
        })(jQuery);
    </script>
@endpush
