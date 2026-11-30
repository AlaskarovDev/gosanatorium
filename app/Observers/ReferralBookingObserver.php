<?php

declare(strict_types=1);

namespace App\Observers;

use App\Services\Referral\ReferralService;
use Illuminate\Support\Facades\Log;
use Modules\TourBooking\App\Models\Booking;

/** Booking status / price changes → referral record and bonus (section 4 «Listener»). */
class ReferralBookingObserver
{
    public function updated(Booking $booking): void
    {
        if (! $booking->wasChanged(['booking_status', 'final_price', 'total'])) {
            return;
        }
        try {
            $old = $booking->wasChanged('booking_status') ? (string) $booking->getOriginal('booking_status') : null;
            app(ReferralService::class)->onBookingUpdated($booking, $old);
        } catch (\Throwable $e) {
            Log::error('Referral observer: ' . $e->getMessage());
        }
    }
}
