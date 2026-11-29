<?php

declare(strict_types=1);

namespace Modules\TourBooking\App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Modules\TourBooking\App\Models\Booking;
use Modules\TourBooking\App\Models\Review;
use Modules\TourBooking\App\Services\ReviewRequest;

/**
 * Review from a real guest via the personal link in the "how was your stay" e-mail:
 * /ru/otzyv/{booking}/{token}. No login; one review per booking; saved as verified guest, pending approval.
 */
final class FrontGuestReviewController extends Controller
{
    public const CATEGORIES = ['Location', 'Price', 'Amenities', 'Rooms', 'Services'];

    public function show(int $booking, string $token): View
    {
        $model = $this->resolve($booking, $token);

        return view('tourbooking::front.guest-review', [
            'booking' => $model,
            'token' => $token,
            'categories' => self::CATEGORIES,
            'state' => $this->state($model),
        ]);
    }

    public function store(Request $request, int $booking, string $token): RedirectResponse
    {
        $model = $this->resolve($booking, $token);

        if ($this->state($model) !== 'open') {
            return redirect()->back();
        }

        $rules = [
            'message' => 'required|string|min:20|max:3000',
            'title' => 'nullable|string|max:120',
            'city' => 'nullable|string|max:100',
        ];
        foreach (self::CATEGORIES as $cat) {
            $rules['ratings.' . $cat] = 'required|integer|min:1|max:5';
        }
        $data = $request->validate($rules, [
            'message.required' => 'Напишите, пожалуйста, пару слов о вашем отдыхе.',
            'message.min' => 'Отзыв слишком короткий — минимум 20 символов.',
            'ratings.*.required' => 'Поставьте оценку по каждому пункту.',
        ]);

        $attributes = [];
        $sum = 0;
        foreach (self::CATEGORIES as $cat) {
            $value = (int) $data['ratings'][$cat];
            $attributes[] = ['category' => $cat, 'rating' => $value];
            $sum += $value;
        }

        $row = [
            'service_id' => $model->service_id,
            'user_id' => $model->user_id,
            'booking_id' => $model->id,
            'review' => trim($data['message']),
            'review_title' => $data['title'] ?? null,
            'rating' => round($sum / count(self::CATEGORIES), 1),
            'rating_attributes' => $attributes,
            'status' => false,
        ];
        if (Schema::hasColumn('reviews', 'is_verified')) {
            $row['is_verified'] = true;
            $row['booking_reference'] = $model->booking_code;
            $row['stay_month'] = $model->check_in_date?->format('Y-m');
            $row['language'] = 'ru';
            $row['city'] = $data['city'] ?? null;
        }

        Review::create($row);
        $model->forceFill(['is_reviewed' => true])->saveQuietly();

        return redirect()->back()->with('guest_review_sent', true);
    }

    private function resolve(int $id, string $token): Booking
    {
        $booking = Booking::with('service')->find($id);
        abort_if(!$booking || !$booking->service || !ReviewRequest::checkToken($booking, $token), 404);

        return $booking;
    }

    /** open | sent | not_yet | closed */
    private function state(Booking $booking): string
    {
        if (ReviewRequest::existingReview($booking)) {
            return 'sent';
        }
        if (!in_array($booking->booking_status, ReviewRequest::STATUSES, true)) {
            return 'closed';
        }
        if (!ReviewRequest::stayEnded($booking)) {
            return 'not_yet';
        }

        return 'open';
    }
}
