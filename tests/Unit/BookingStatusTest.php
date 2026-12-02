<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\BookingStatusController;
use Modules\TourBooking\App\Models\Booking;
use Tests\TestCase;

class BookingStatusTest extends TestCase
{
    private function booking(array $attrs = []): Booking
    {
        return (new Booking())->forceFill($attrs + [
            'booking_code' => 'BKABCDEF12',
            'customer_phone' => '+994 50 123-45-67',
            'customer_email' => 'Guest@Example.com',
            'booking_status' => 'pending',
            'payment_status' => 'pending',
            'paid_amount' => 0,
        ]);
    }

    public function test_phone_matches_by_last_seven_digits_in_any_format(): void
    {
        $b = $this->booking();
        $this->assertTrue(BookingStatusController::contactMatches($b, '050 123 45 67'));
        $this->assertTrue(BookingStatusController::contactMatches($b, '+994501234567'));
        $this->assertFalse(BookingStatusController::contactMatches($b, '+994 50 123 45 68'));
        $this->assertFalse(BookingStatusController::contactMatches($b, '4567'), 'too short must not match');
        $this->assertFalse(BookingStatusController::contactMatches($b, ''));
    }

    public function test_email_matches_case_insensitive_only_exactly(): void
    {
        $b = $this->booking();
        $this->assertTrue(BookingStatusController::contactMatches($b, ' guest@example.com '));
        $this->assertFalse(BookingStatusController::contactMatches($b, 'other@example.com'));
        $this->assertFalse(BookingStatusController::contactMatches($this->booking(['customer_email' => null]), '@'));
    }

    public function test_booking_without_phone_never_matches_a_phone(): void
    {
        $this->assertFalse(BookingStatusController::contactMatches($this->booking(['customer_phone' => null]), '0000000'));
    }

    public function test_status_labels(): void
    {
        $this->assertSame('wait', BookingStatusController::statusOf($this->booking())['tone']);
        $this->assertSame('ok', BookingStatusController::statusOf($this->booking(['booking_status' => 'confirmed']))['tone']);
        $this->assertSame('bad', BookingStatusController::statusOf($this->booking(['booking_status' => 'cancelled']))['tone']);
        $this->assertSame('done', BookingStatusController::statusOf($this->booking(['booking_status' => 'completed']))['tone']);
        $this->assertSame('Оплачено', BookingStatusController::paymentOf($this->booking(['payment_status' => 'completed'])));
        $this->assertStringStartsWith('Не оплачено', BookingStatusController::paymentOf($this->booking()));
    }
}
