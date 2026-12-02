@extends('layout_inner_page')

@section('title')
    <title>Статус бронирования — проверить бронь | GoSanatorium.com</title>
    <meta name="title" content="Статус бронирования — проверить бронь | GoSanatorium.com">
    <meta name="description" content="Проверьте статус бронирования санатория по номеру брони и телефону: подтверждена ли бронь, даты, номер и стоимость.">
    <meta name="robots" content="noindex, follow">
@endsection

@push('style_section')
<style>
    .gsbs-hero { background: #1e293b; padding: 150px 0 44px; color: #fff; text-align: center; }
    .gsbs-hero h1 { color: #fff; font-size: 34px; line-height: 1.25; margin: 0 auto 12px; max-width: 820px; }
    .gsbs-hero p { color: rgba(255,255,255,.8); margin: 0 auto; max-width: 640px; font-size: 17px; line-height: 1.55; }
    .gsbs-section { padding: 36px 0 80px; background: #f8fafc; }
    .gsbs-wrap { max-width: 720px; margin: 0 auto; }
    .gsbs-card { background: #fff; border: 1px solid #e8eef4; border-radius: 16px; padding: 22px; margin-bottom: 20px; }
    .gsbs-card h2 { font-size: 22px; font-weight: 800; color: #1a2540; margin: 0 0 14px; }
    .gsbs-form { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 12px 14px; }
    .gsbs-form label { display: block; font-weight: 600; font-size: 14px; color: #1a2540; margin: 0 0 4px; }
    .gsbs-form input { width: 100%; min-width: 0; height: 48px; border: 1px solid #d5dee8; border-radius: 10px; padding: 0 12px; font-size: 16px; background: #fff; color: #1a2540; }
    .gsbs-form input:focus { outline: 2px solid #1a9e87; outline-offset: 1px; border-color: #1a9e87; }
    .gsbs-form input[name=code] { text-transform: uppercase; letter-spacing: 1px; }
    .gsbs-hint { font-size: 13px; color: #64748b; margin: 4px 0 0; }
    .gsbs-submit { grid-column: 1 / -1; height: 50px; border: 0; border-radius: 10px; background: #1a9e87; color: #fff; font-weight: 700; font-size: 16px; cursor: pointer; }
    .gsbs-submit:hover { background: #158573; }
    .gsbs-err { grid-column: 1 / -1; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; border-radius: 10px; padding: 12px 14px; font-size: 14px; }
    .gsbs-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; margin-bottom: 18px; }
    .gsbs-head h2 { margin: 0; }
    .gsbs-code { font-size: 14px; color: #64748b; }
    .gsbs-badge { display: inline-block; border-radius: 999px; padding: 6px 14px; font-weight: 700; font-size: 14px; }
    .gsbs-badge--wait { background: #fef3c7; color: #92400e; }
    .gsbs-badge--ok { background: #dcfce7; color: #166534; }
    .gsbs-badge--done { background: #e0f2fe; color: #075985; }
    .gsbs-badge--bad { background: #fee2e2; color: #991b1b; }
    .gsbs-steps { list-style: none; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin: 0 0 20px; padding: 0; }
    .gsbs-step { position: relative; padding-top: 30px; font-size: 13px; font-weight: 600; color: #94a3b8; text-align: center; line-height: 1.3; }
    .gsbs-step::before { content: ''; position: absolute; top: 9px; left: -50%; right: 50%; height: 4px; background: #e2e8f0; }
    .gsbs-step:first-child::before { display: none; }
    .gsbs-step::after { content: ''; position: absolute; top: 2px; left: 50%; transform: translateX(-50%); width: 18px; height: 18px; border-radius: 50%; background: #fff; border: 3px solid #cbd5e1; box-sizing: border-box; }
    .gsbs-step.is-done { color: #1a2540; }
    .gsbs-step.is-done::before { background: #1a9e87; }
    .gsbs-step.is-done::after { background: #1a9e87; border-color: #1a9e87; }
    .gsbs-dl { display: grid; grid-template-columns: 170px minmax(0, 1fr); gap: 0; margin: 0; }
    .gsbs-dl dt, .gsbs-dl dd { padding: 10px 0; border-bottom: 1px solid #f1f5f9; margin: 0; }
    .gsbs-dl dt { color: #64748b; font-weight: 500; font-size: 14px; }
    .gsbs-dl dd { color: #1a2540; font-weight: 600; overflow-wrap: anywhere; }
    .gsbs-dl dd a { color: #0f766e; }
    .gsbs-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px; }
    .gsbs-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 46px; padding: 0 18px; border-radius: 10px; font-weight: 700; text-decoration: none; border: 1px solid #d5dee8; color: #1a2540; background: #fff; }
    .gsbs-btn--wa { background: #1a9e87; border-color: #1a9e87; color: #fff !important; }
    .gsbs-btn:hover { border-color: #1a9e87; }
    .gsbs-note { font-size: 14px; color: #475569; margin: 14px 0 0; line-height: 1.5; }
    @media (max-width: 767px) {
        .gsbs-hero { padding: 118px 0 30px; } .gsbs-hero h1 { font-size: 25px; } .gsbs-hero p { font-size: 16px; }
        .gsbs-card { padding: 18px 16px; }
        .gsbs-form { grid-template-columns: 1fr; }
        .gsbs-dl { grid-template-columns: 1fr; }
        .gsbs-dl dt { border-bottom: 0; padding-bottom: 0; font-size: 13px; }
        .gsbs-dl dd { padding-top: 2px; }
        .gsbs-actions .gsbs-btn { flex: 1 1 100%; }
    }
</style>
@endpush

@section('front-content')
    <section class="gsbs-hero">
        <div class="container">
            <h1>Статус бронирования</h1>
            <p>Введите номер брони и телефон или e-mail, указанные при бронировании, — покажем, подтверждена ли бронь.</p>
        </div>
    </section>

    <section class="gsbs-section">
        <div class="container">
            <div class="gsbs-wrap">
                @if ($booking)
                    @php
                        $bsStatus = \App\Http\Controllers\BookingStatusController::statusOf($booking);
                        $bsCancelled = $booking->booking_status === 'cancelled';
                        $bsOrder = array_keys(\App\Http\Controllers\BookingStatusController::STEPS);
                        $bsPos = array_search($booking->booking_status, $bsOrder, true);
                        $bsPos = $bsPos === false ? 0 : $bsPos;
                        $bsTitle = gs_display_title($booking->service?->translation?->title ?: ($booking->service?->title ?? ''));
                        $bsUrl = $booking->service?->slug ? route('front.tourbooking.services.show', ['slug' => $booking->service->slug]) : null;
                        $bsGuests = (int) $booking->adults . ' взр.' . ((int) $booking->children > 0 ? ', ' . (int) $booking->children . ' дет.' : '');
                        $bsWa = company_fact('whatsapp_url') . '?text=' . rawurlencode('Здравствуйте! Вопрос по бронированию ' . $booking->booking_code . ($bsTitle ? ' (' . $bsTitle . ')' : '') . '.');
                    @endphp
                    <div class="gsbs-card">
                        <div class="gsbs-head">
                            <div>
                                <h2>Бронь {{ $booking->booking_code }}</h2>
                                <span class="gsbs-code">Создана {{ $booking->created_at?->format('d.m.Y') }}</span>
                            </div>
                            <span class="gsbs-badge gsbs-badge--{{ $bsStatus['tone'] }}">{{ $bsStatus['label'] }}</span>
                        </div>

                        @unless ($bsCancelled)
                            <ol class="gsbs-steps" aria-label="Этапы бронирования">
                                @foreach (\App\Http\Controllers\BookingStatusController::STEPS as $i => $label)
                                    <li @class(['gsbs-step', 'is-done' => array_search($i, $bsOrder, true) <= $bsPos])>{{ $label }}</li>
                                @endforeach
                            </ol>
                        @endunless

                        <dl class="gsbs-dl">
                            @if ($bsTitle)
                                <dt>Санаторий</dt>
                                <dd>@if ($bsUrl)<a href="{{ $bsUrl }}">{{ $bsTitle }}</a>@else{{ $bsTitle }}@endif</dd>
                            @endif
                            @if ($booking->room)
                                <dt>Номер</dt>
                                <dd>{{ $booking->room->name ?? $booking->room->room_name ?? '' }}</dd>
                            @endif
                            @if ($booking->check_in_date)
                                <dt>Даты</dt>
                                <dd>{{ $booking->check_in_date->format('d.m.Y') }}@if ($booking->check_out_date) — {{ $booking->check_out_date->format('d.m.Y') }}@endif @if ($booking->nights) ({{ (int) $booking->nights }} ноч.)@endif</dd>
                            @endif
                            <dt>Гости</dt>
                            <dd>{{ $bsGuests }}</dd>
                            @if ((float) $booking->total > 0)
                                <dt>Стоимость</dt>
                                <dd>{{ currency((float) $booking->total) }}</dd>
                            @endif
                            <dt>Оплата</dt>
                            <dd>{{ \App\Http\Controllers\BookingStatusController::paymentOf($booking) }}</dd>
                        </dl>

                        <p class="gsbs-note">
                            @switch($booking->booking_status)
                                @case('confirmed') Санаторий подтвердил бронь. Ждём вас! Детали заезда менеджер пришлёт перед поездкой. @break
                                @case('completed') Спасибо, что отдыхали с нами. Будем рады вашему отзыву. @break
                                @case('cancelled') Бронь отменена. Если это ошибка или хотите выбрать другие даты — напишите нам. @break
                                @default Заявка у менеджера: проверяем места в санатории. Обычно подтверждаем в течение 1–3 часов в рабочее время.
                            @endswitch
                        </p>

                        <div class="gsbs-actions">
                            <a class="gsbs-btn gsbs-btn--wa" href="{{ $bsWa }}" target="_blank" rel="noopener">Написать менеджеру в WhatsApp</a>
                            <a class="gsbs-btn" href="{{ url('/proverka-broni') }}">Проверить другую бронь</a>
                        </div>
                    </div>
                @else
                    <div class="gsbs-card">
                        <h2>Проверить бронь</h2>
                        <form class="gsbs-form" method="POST" action="{{ url('/proverka-broni') }}">
                            @csrf
                            @if ($error)
                                <div class="gsbs-err" role="alert">{{ $error }}</div>
                            @endif
                            @if ($errors->any())
                                <div class="gsbs-err" role="alert">{{ $errors->first() }}</div>
                            @endif
                            <div>
                                <label for="gsbsCode">Номер бронирования</label>
                                <input type="text" id="gsbsCode" name="code" value="{{ old('code', $code) }}" maxlength="20" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="BK1A2B3C4D" required>
                                <p class="gsbs-hint">Есть в письме и на экране после бронирования.</p>
                            </div>
                            <div>
                                <label for="gsbsContact">Телефон или e-mail</label>
                                <input type="text" id="gsbsContact" name="contact" value="{{ old('contact') }}" maxlength="120" autocomplete="tel" placeholder="+994 50 123 45 67" required>
                                <p class="gsbs-hint">Тот, что указали при бронировании.</p>
                            </div>
                            <button type="submit" class="gsbs-submit">Проверить статус</button>
                        </form>
                    </div>
                    <p class="gsbs-note">Бронировали через WhatsApp или по телефону и нет номера брони? <a href="{{ company_fact('whatsapp_url') }}?text={{ rawurlencode('Здравствуйте! Хочу узнать статус моей брони.') }}" target="_blank" rel="noopener">Напишите нам</a> — подскажем статус.</p>
                @endif
            </div>
        </div>
    </section>
@endsection
