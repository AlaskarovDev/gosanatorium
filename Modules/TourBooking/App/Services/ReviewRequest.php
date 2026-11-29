<?php

declare(strict_types=1);

namespace Modules\TourBooking\App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\EmailSetting\App\Mail\ReviewRequestMail;
use Modules\TourBooking\App\Models\Booking;
use Modules\TourBooking\App\Models\Review;

/**
 * Review requests to real guests after their stay.
 * The guest gets a personal link (no login needed) that only works for their own booking;
 * the review is saved as "verified guest" and waits for admin approval.
 * The "sent" mark lives in bookings.meta_data, so no database change is needed.
 */
final class ReviewRequest
{
    /** Bookings whose stay ended 1..DAYS_BACK days ago get the automatic request. */
    public const DAYS_BACK = 30;

    public const STATUSES = ['confirmed', 'completed'];

    public static function token(Booking $booking): string
    {
        $key = (string) config('app.key');

        return substr(hash_hmac('sha256', 'review|' . $booking->id . '|' . $booking->booking_code, $key), 0, 32);
    }

    public static function checkToken(Booking $booking, string $token): bool
    {
        return hash_equals(self::token($booking), $token);
    }

    /** Absolute link for the e-mail (the site redirects to the /ru version). */
    public static function url(Booking $booking): string
    {
        return rtrim((string) config('app.url'), '/') . '/ru/otzyv/' . $booking->id . '/' . self::token($booking);
    }

    public static function existingReview(Booking $booking): ?Review
    {
        return Review::where('booking_id', $booking->id)
            ->orWhere(fn ($q) => $q->where('service_id', $booking->service_id)->where('user_id', $booking->user_id))
            ->first();
    }

    public static function alreadySent(Booking $booking): bool
    {
        return !empty(($booking->meta_data ?? [])['review_requested_at']);
    }

    /** A stay that ended (check-out today or earlier) and was not cancelled. */
    public static function stayEnded(Booking $booking): bool
    {
        return in_array($booking->booking_status, self::STATUSES, true)
            && $booking->check_out_date
            && $booking->check_out_date->startOfDay()->lte(now()->startOfDay());
    }

    public static function hasEmail(Booking $booking): bool
    {
        $email = (string) $booking->customer_email;

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && !str_ends_with($email, '.invalid');
    }

    /** Candidates for the daily automatic run. */
    public static function dueQuery(): Builder
    {
        return Booking::query()
            ->with('service')
            ->whereIn('booking_status', self::STATUSES)
            ->whereDate('check_out_date', '<', now()->toDateString())
            ->whereDate('check_out_date', '>=', now()->subDays(self::DAYS_BACK)->toDateString())
            ->where('is_reviewed', false);
    }

    /**
     * Sends the e-mail and marks the booking. Returns null on success or the reason it was not sent.
     */
    public static function send(Booking $booking, bool $force = false): ?string
    {
        if (!$booking->service) {
            return 'no_service';
        }
        if (!self::stayEnded($booking)) {
            return 'stay_not_ended';
        }
        if (!self::hasEmail($booking)) {
            return 'no_email';
        }
        if (self::existingReview($booking)) {
            return 'already_reviewed';
        }
        if (!$force && self::alreadySent($booking)) {
            return 'already_sent';
        }

        try {
            Mail::to($booking->customer_email)->send(new ReviewRequestMail($booking, self::url($booking)));
        } catch (\Throwable $e) {
            Log::error('Review request e-mail failed for booking ' . $booking->id . ': ' . $e->getMessage());

            return 'mail_failed';
        }

        $meta = $booking->meta_data ?? [];
        $meta['review_requested_at'] = now()->toDateTimeString();
        $booking->meta_data = $meta;
        $booking->saveQuietly();

        return null;
    }
}
