<?php

declare(strict_types=1);

namespace Modules\TourBooking\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\TourBooking\App\Models\Booking;
use Modules\TourBooking\App\Models\Service;
use Barryvdh\DomPDF\Facade\Pdf;
use Modules\TourBooking\App\Models\ExtraCharge;

final class BookingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        // Fallback when the server cron is not set up: once a day, after the response, send due review requests.
        if (\Illuminate\Support\Facades\Cache::add('review-requests-ran-' . now('Asia/Baku')->toDateString(), 1, now()->addDay())) {
            app()->terminating(function () {
                try {
                    \Illuminate\Support\Facades\Artisan::call('reviews:send-requests');
                } catch (\Throwable $e) {
                    \Log::error('Review requests run failed: ' . $e->getMessage());
                }
            });
        }

        return $this->bookingList(request('status'));
    }

    /**
     * Admin bookings list: optional status filter + search by code, guest name, phone or e-mail.
     */
    private function bookingList(?string $status): View
    {
        $statuses = ['pending', 'success', 'confirmed', 'completed', 'cancelled'];
        $status = in_array($status, $statuses, true) ? $status : null;
        $search = trim((string) request('q', ''));

        $bookings = Booking::with(['service', 'user'])
            ->when($status, fn ($q) => $q->where('booking_status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . addcslashes($search, '%_\\') . '%';
                $q->where(function ($w) use ($like) {
                    $w->where('booking_code', 'like', $like)
                        ->orWhere('customer_name', 'like', $like)
                        ->orWhere('customer_phone', 'like', $like)
                        ->orWhere('customer_email', 'like', $like);
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statusCounts = Booking::selectRaw('booking_status, COUNT(*) as total')
            ->groupBy('booking_status')
            ->pluck('total', 'booking_status');

        return view('tourbooking::admin.bookings.index', [
            'bookings' => $bookings,
            'statusFilter' => $status,
            'statusCounts' => $statusCounts,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $services = Service::where('status', true)->get();

        return view('tourbooking::admin.bookings.create', compact('services'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'user_id' => 'required|exists:users,id',
            'check_in_date' => 'required|date',
            'check_out_date' => 'nullable|date|after_or_equal:check_in_date',
            'check_in_time' => 'nullable',
            'check_out_time' => 'nullable',
            'adults' => 'required|integer|min:1',
            'children' => 'nullable|integer|min:0',
            'infants' => 'nullable|integer|min:0',
            'service_price' => 'required|numeric|min:0',
            'child_price' => 'nullable|numeric|min:0',
            'infant_price' => 'nullable|numeric|min:0',
            'extra_charges' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string',
            'payment_status' => 'required|in:pending,completed',
            'booking_status' => 'required|in:pending,confirmed,cancelled,completed',
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:20',
            'customer_address' => 'nullable|string',
            'customer_notes' => 'nullable|string',
            'admin_notes' => 'nullable|string',
        ]);

        // Generate booking code
        $validated['booking_code'] = Booking::generateBookingCode();

        // Calculate due amount
        $validated['due_amount'] = $validated['total'] - ($validated['paid_amount'] ?? 0);

        $booking = Booking::create($validated);

        return redirect()->route('admin.tourbooking.bookings.show', $booking)
            ->with('success', 'Booking created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Booking $booking): View
    {

        $booking->load(['service', 'user', 'room']);

        // The new format stores extras as an array of structured rows
        // [{type, name, quantity, unit_price, amount_per_night}], the legacy format
        // stored an array of ExtraCharge IDs. Detect which one we have.
        $rawExtras = $booking?->extra_services ?? [];
        $bookingExtras = collect();
        $extra_services = collect();

        if (is_array($rawExtras) && count($rawExtras)) {
            $first = reset($rawExtras);
            if (is_array($first) && (isset($first['name']) || isset($first['type']))) {
                $bookingExtras = collect($rawExtras);
            } else {
                $extra_services = ExtraCharge::whereIn('id', $rawExtras)
                    ->where('status', true)
                    ->get();
            }
        }

        return view('tourbooking::admin.bookings.details', compact('booking', 'extra_services', 'bookingExtras'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Booking $booking): View
    {
        $booking->load(['service', 'user']);
        $services = Service::where('status', true)->get();

        return view('tourbooking::admin.bookings.edit', compact('booking', 'services'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'service_id' => 'required|exists:services,id',
            'check_in_date' => 'required|date',
            'check_out_date' => 'nullable|date|after_or_equal:check_in_date',
            'check_in_time' => 'nullable',
            'check_out_time' => 'nullable',
            'adults' => 'required|integer|min:1',
            'children' => 'nullable|integer|min:0',
            'infants' => 'nullable|integer|min:0',
            'service_price' => 'required|numeric|min:0',
            'child_price' => 'nullable|numeric|min:0',
            'infant_price' => 'nullable|numeric|min:0',
            'extra_charges' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string',
            'payment_status' => 'required|in:pending,completed',
            'booking_status' => 'required|in:pending,confirmed,cancelled,completed',
            'customer_name' => 'required|string|max:255',
            'customer_email' => 'required|email|max:255',
            'customer_phone' => 'required|string|max:20',
            'customer_address' => 'nullable|string',
            'customer_notes' => 'nullable|string',
            'admin_notes' => 'nullable|string',
        ]);

        // Calculate due amount
        $validated['due_amount'] = $validated['total'] - ($validated['paid_amount'] ?? 0);

        // Set timestamps for status changes
        if ($booking->booking_status !== $validated['booking_status']) {
            switch ($validated['booking_status']) {
                case 'confirmed':
                    $validated['confirmed_at'] = now();
                    break;
                case 'cancelled':
                    $validated['cancelled_at'] = now();
                    break;
                case 'completed':
                    $validated['completed_at'] = now();
                    break;
            }
        }

        $booking->update($validated);

        return redirect()->route('admin.tourbooking.bookings.show', $booking)
            ->with('success', 'Booking updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id): RedirectResponse
    {
        $booking = Booking::findOrFail($id);
        $booking->delete();

        $notify_message = trans('translate.Booking deleted successfully');
        $notify_message = array('message' => $notify_message, 'alert-type' => 'success');
        return redirect()->route('admin.tourbooking.bookings.index')->with($notify_message);
    }

    /**
     * Display bookings filtered by status.
     */
    public function getByStatus(string $status): View
    {
        return $this->bookingList($status);
    }

    /**
     * Display pending bookings.
     */
    public function pending(): View
    {
        return $this->getByStatus('pending');
    }

    /**
     * Display confirmed bookings.
     */
    public function confirmed(): View
    {
        return $this->getByStatus('confirmed');
    }

    /**
     * Display completed bookings.
     */
    public function completed(): View
    {
        return $this->getByStatus('completed');
    }

    /**
     * Display cancelled bookings.
     */
    public function cancelled(): View
    {
        return $this->getByStatus('cancelled');
    }

    /**
     * Update booking status.
     */
    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'booking_status' => 'required|in:pending,confirmed,cancelled,completed',
            'admin_notes' => 'nullable|string',
        ]);

        // Set timestamps for status changes
        if ($booking->booking_status !== $validated['booking_status']) {
            switch ($validated['booking_status']) {
                case 'confirmed':
                    $validated['confirmed_at'] = now();
                    break;
                case 'cancelled':
                    $validated['cancelled_at'] = now();
                    break;
                case 'completed':
                    $validated['completed_at'] = now();
                    break;
            }
        }

        $booking->update($validated);

        // Notification logic can be added here

        return back()->with('success', 'Booking status updated successfully.');
    }

    /**
     * Update payment status.
     */
    public function updatePaymentStatus(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'payment_status' => 'required|in:pending,completed',
            'paid_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|string',
            'admin_notes' => 'nullable|string',
        ]);

        // Calculate due amount
        $validated['due_amount'] = $booking->total - $validated['paid_amount'];

        $booking->update($validated);

        // Notification logic can be added here

        return back()->with('success', 'Payment status updated successfully.');
    }

    /**
     * Generate an invoice for the booking.
     */
    public function invoice(Booking $booking): View
    {
        $booking->load(['service', 'user', 'service.serviceType']);

        return view('tourbooking::admin.bookings.invoice', compact('booking'));
    }

    /**
     * Generate a PDF invoice for the booking.
     */
    public function downloadInvoicePdf(Booking $booking)
    {
        $booking->load(['service', 'user', 'service.serviceType']);

        // Set paper size and orientation
        $pdf = PDF::loadView('tourbooking::admin.bookings.invoice', compact('booking'))
            ->setPaper('a4')
            ->setOption('margin-top', 10)
            ->setOption('margin-right', 10)
            ->setOption('margin-bottom', 10)
            ->setOption('margin-left', 10);

        // Generate a filename for the PDF
        $filename = 'invoice-' . $booking->booking_code . '.pdf';

        // Return the PDF as a download
        return $pdf->download($filename);
    }

public function bookingConfirm(Request $request)
{
    $bookingId = $request->input('id');

    $booking = Booking::find($bookingId);

    $booking->update([
        'booking_status' => 'confirmed',
        'confirmed_at' => now(),
        'admin_notes' => $request->input('confirmation_message') ?? null,
    ]);

    // Send confirmation email to customer
    try {
        $booking->load(['service', 'room']);
        \Illuminate\Support\Facades\Mail::to($booking->customer_email)
            ->send(new \Modules\EmailSetting\App\Mail\HotelBookingConfirmationMail($booking));
    } catch (\Exception $e) {
        \Log::error('Hotel booking confirmation email failed: ' . $e->getMessage());
    }

    $notify_message = trans('translate.Booking Confirmed Successfully');
    $notify_message = array('message' => $notify_message, 'alert-type' => 'success');
    return redirect()->back()->with($notify_message);
}

    public function bookingCancel(Request $request)
    {
        $bookingId = $request->input('id');

        $booking = Booking::find($bookingId);

        $booking->update([
            'booking_status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $request->input('cancellation_reason') ?? null,
        ]);

        $notify_message = trans('translate.Booking Cancelled Successfully');
        $notify_message = array('message' => $notify_message, 'alert-type' => 'success');
        return redirect()->back()->with($notify_message);
    }

    /**
     * Sends (or re-sends) the "how was your stay" e-mail with the personal review link.
     */
    public function sendReviewRequest(Booking $booking): RedirectResponse
    {
        $booking->load('service');
        $reason = \Modules\TourBooking\App\Services\ReviewRequest::send($booking, true);

        $messages = [
            'stay_not_ended' => 'Запрос на отзыв можно отправить только после выезда гостя (бронь подтверждена).',
            'no_email' => 'У бронирования нет корректного e-mail.',
            'already_reviewed' => 'Гость уже оставил отзыв по этому бронированию.',
            'no_service' => 'Санаторий не найден.',
            'mail_failed' => 'Письмо не отправилось, проверьте настройки почты.',
        ];

        $notify = $reason === null
            ? ['message' => 'Запрос на отзыв отправлен на ' . $booking->customer_email, 'alert-type' => 'success']
            : ['message' => $messages[$reason] ?? $reason, 'alert-type' => 'error'];

        return redirect()->back()->with($notify);
    }
}
