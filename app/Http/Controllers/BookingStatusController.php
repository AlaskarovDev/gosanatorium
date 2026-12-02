<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Modules\TourBooking\App\Models\Booking;

/**
 * Public page «Статус бронирования» (/proverka-broni): the guest types the booking code and the phone
 * or e-mail of the booking and sees its status. Nothing is shown unless both match.
 */
class BookingStatusController extends Controller
{
    public const STEPS = ['pending' => 'Заявка получена', 'confirmed' => 'Подтверждено санаторием', 'completed' => 'Отдых завершён'];

    public function show(Request $request): View
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', (string) $request->query('code', '')));

        return view('booking-status.page', ['code' => mb_substr($code, 0, 20), 'booking' => null, 'error' => null]);
    }

    public function check(Request $request): View
    {
        $data = $request->validate([
            'code' => 'required|string|max:30',
            'contact' => 'required|string|max:120',
        ], [
            'code.required' => 'Укажите номер бронирования.',
            'contact.required' => 'Укажите телефон или e-mail.',
        ]);
        $code = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $data['code']));
        $view = ['code' => mb_substr($code, 0, 20), 'booking' => null, 'error' => null];

        // 10 failed checks per hour per IP
        $key = 'booking-status:' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            return view('booking-status.page', ['error' => 'Слишком много попыток. Попробуйте через час или напишите нам в WhatsApp.'] + $view);
        }

        $booking = $code !== '' ? Booking::query()->where('booking_code', $code)->with(['service.translation', 'room'])->first() : null;
        if (! $booking || ! self::contactMatches($booking, $data['contact'])) {
            RateLimiter::hit($key, 3600);

            return view('booking-status.page', ['error' => 'Бронирование не найдено. Проверьте номер и телефон (или e-mail), указанные при бронировании.'] + $view);
        }

        return view('booking-status.page', ['booking' => $booking] + $view);
    }

    /** The typed phone (last 7 digits) or e-mail must be the one of the booking. */
    public static function contactMatches(Booking $booking, string $contact): bool
    {
        $contact = trim($contact);
        if (str_contains($contact, '@')) {
            $email = mb_strtolower((string) $booking->customer_email);

            return $email !== '' && hash_equals($email, mb_strtolower($contact));
        }
        $typed = preg_replace('/\D/', '', $contact);
        $stored = preg_replace('/\D/', '', (string) $booking->customer_phone);
        if (strlen($typed) < 7 || strlen($stored) < 7) {
            return false;
        }

        return hash_equals(substr($stored, -7), substr($typed, -7));
    }

    /** @return array{label: string, tone: string} */
    public static function statusOf(Booking $booking): array
    {
        return match ($booking->booking_status) {
            'confirmed' => ['label' => 'Подтверждено', 'tone' => 'ok'],
            'completed' => ['label' => 'Завершено', 'tone' => 'done'],
            'cancelled' => ['label' => 'Отменено', 'tone' => 'bad'],
            default => ['label' => 'Ожидает подтверждения', 'tone' => 'wait'],
        };
    }

    public static function paymentOf(Booking $booking): string
    {
        if ($booking->payment_status === 'completed') {
            return 'Оплачено';
        }
        if ((float) $booking->paid_amount > 0) {
            return 'Оплачено частично: ' . currency((float) $booking->paid_amount);
        }

        return 'Не оплачено — оплата при заезде';
    }
}
