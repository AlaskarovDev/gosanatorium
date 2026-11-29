@extends('layout_inner_page')

@section('title')
    <title>Отзыв о {{ $booking->service->title }} | Gosanatorium</title>
    <meta name="robots" content="noindex, nofollow">
@endsection

@push('style_section')
    <style>
        .gs-gr-hero { background: #1e293b; padding: 150px 0 40px; color: #fff; text-align: center; }
        .gs-gr-hero h1 { color: #fff; font-size: 32px; margin: 0 0 8px; }
        .gs-gr-hero p { color: rgba(255,255,255,.75); margin: 0; }
        .gs-gr-section { padding: 40px 0 80px; background: #f8fafc; }
        .gs-gr-card { max-width: 680px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 32px; box-shadow: 0 1px 3px rgba(15,23,42,.08); }
        .gs-gr-msg { text-align: center; padding: 24px 8px; font-size: 18px; color: #334155; }
        .gs-gr-msg .gs-gr-icon { font-size: 44px; color: #1a9e87; line-height: 1; margin-bottom: 12px; }
        .gs-gr-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 10px 0; border-bottom: 1px solid #f1f5f9; }
        .gs-gr-row span { color: #334155; font-weight: 500; }
        .gs-gr-stars { display: inline-flex; flex-direction: row-reverse; gap: 4px; }
        .gs-gr-stars input { position: absolute; opacity: 0; width: 1px; height: 1px; }
        .gs-gr-stars label { font-size: 28px; line-height: 1; color: #cbd5e1; cursor: pointer; padding: 2px; }
        .gs-gr-stars input:checked ~ label,
        .gs-gr-stars label:hover, .gs-gr-stars label:hover ~ label { color: #f59e0b; }
        .gs-gr-stars input:focus-visible + label { outline: 2px solid #1a9e87; border-radius: 4px; }
        .gs-gr-field { margin-top: 20px; }
        .gs-gr-field label { display: block; font-weight: 600; color: #1e293b; margin-bottom: 6px; }
        .gs-gr-field input, .gs-gr-field textarea { width: 100%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px 14px; font-size: 16px; }
        .gs-gr-field textarea { min-height: 150px; resize: vertical; }
        .gs-gr-hint { font-size: 13px; color: #64748b; margin-top: 4px; }
        .gs-gr-errors { background: #fef2f2; color: #b91c1c; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; }
        .gs-gr-errors ul { margin: 0; padding-left: 18px; }
        .gs-gr-btn { display: inline-block; background: #1a9e87; color: #fff; border: 0; border-radius: 8px; padding: 14px 28px; font-weight: 600; font-size: 16px; margin-top: 24px; width: 100%; }
        .gs-gr-btn:hover { background: #158573; color: #fff; }
        .gs-gr-link { display: inline-block; margin-top: 16px; color: #1a9e87; font-weight: 600; }
        @media (max-width: 767px) {
            .gs-gr-hero { padding: 120px 0 30px; } .gs-gr-hero h1 { font-size: 24px; }
            .gs-gr-card { padding: 20px 16px; }
            .gs-gr-stars label { font-size: 30px; }
        }
    </style>
@endpush

@section('front-content')
    @php
        $catLabels = \Modules\TourBooking\App\Models\Review::SUB_SCORE_LABELS;
        $serviceUrl = route('front.tourbooking.services.show', ['slug' => $booking->service->slug]);
    @endphp
    <section class="gs-gr-hero">
        <div class="container">
            <h1>Как прошёл ваш отдых?</h1>
            <p>{{ $booking->service->title }}@if($booking->check_in_date && $booking->check_out_date) · {{ $booking->check_in_date->format('d.m.Y') }} – {{ $booking->check_out_date->format('d.m.Y') }}@endif</p>
        </div>
    </section>
    <section class="gs-gr-section">
        <div class="container">
            <div class="gs-gr-card">
                @if (session('guest_review_sent') || $state === 'sent')
                    <div class="gs-gr-msg">
                        <div class="gs-gr-icon" aria-hidden="true"><i class="fa-solid fa-circle-check"></i></div>
                        <p>Спасибо! Ваш отзыв получен и появится на сайте после проверки модератором.</p>
                        <a class="gs-gr-link" href="{{ $serviceUrl }}">Вернуться к санаторию</a>
                    </div>
                @elseif ($state === 'not_yet')
                    <div class="gs-gr-msg">
                        <p>Оставить отзыв можно после выезда — {{ $booking->check_out_date?->format('d.m.Y') }}. Желаем хорошего отдыха!</p>
                    </div>
                @elseif ($state === 'closed')
                    <div class="gs-gr-msg">
                        <p>Для этого бронирования отзыв оставить нельзя.</p>
                        <a class="gs-gr-link" href="{{ $serviceUrl }}">Вернуться к санаторию</a>
                    </div>
                @else
                    @if ($errors->any())
                        <div class="gs-gr-errors" role="alert">
                            <ul>
                                @foreach (collect($errors->all())->unique() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <form method="POST" action="{{ localize_front_url('/otzyv/' . $booking->id . '/' . $token) }}">
                        @csrf
                        @foreach ($categories as $cat)
                            <div class="gs-gr-row">
                                <span id="gr-{{ $cat }}">{{ $catLabels[$cat] ?? $cat }}</span>
                                <div class="gs-gr-stars" role="radiogroup" aria-labelledby="gr-{{ $cat }}">
                                    @for ($i = 5; $i >= 1; $i--)
                                        <input type="radio" id="gr-{{ $cat }}-{{ $i }}" name="ratings[{{ $cat }}]" value="{{ $i }}"
                                            @checked((int) old('ratings.' . $cat) === $i) required>
                                        <label for="gr-{{ $cat }}-{{ $i }}" title="{{ $i }} из 5"><span aria-hidden="true">★</span><span class="visually-hidden">{{ $i }} из 5</span></label>
                                    @endfor
                                </div>
                            </div>
                        @endforeach

                        <div class="gs-gr-field">
                            <label for="gr-title">Заголовок <span style="font-weight:400;color:#64748b">(необязательно)</span></label>
                            <input id="gr-title" type="text" name="title" maxlength="120" value="{{ old('title') }}" placeholder="Например: Хорошее лечение, вкусная кухня">
                        </div>
                        <div class="gs-gr-field">
                            <label for="gr-message">Ваш отзыв</label>
                            <textarea id="gr-message" name="message" maxlength="3000" required placeholder="Что понравилось: лечение, врачи, номер, питание? Что можно улучшить?">{{ old('message') }}</textarea>
                            <div class="gs-gr-hint">На сайте будет указано ваше имя ({{ $booking->user?->name ?: $booking->customer_name }}) и отметка «Подтверждённый гость».</div>
                        </div>
                        <div class="gs-gr-field">
                            <label for="gr-city">Ваш город <span style="font-weight:400;color:#64748b">(необязательно)</span></label>
                            <input id="gr-city" type="text" name="city" maxlength="100" value="{{ old('city') }}">
                        </div>
                        <button type="submit" class="gs-gr-btn">Отправить отзыв</button>
                    </form>
                @endif
            </div>
        </div>
    </section>
@endsection
