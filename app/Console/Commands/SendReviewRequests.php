<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Modules\TourBooking\App\Services\ReviewRequest;

/**
 * Sends the "how was your stay" e-mail to guests whose stay ended yesterday .. 30 days ago
 * (confirmed/completed bookings, not reviewed, not asked before). Runs daily from the scheduler.
 *
 *   php artisan reviews:send-requests            # send
 *   php artisan reviews:send-requests --dry-run  # only list who would get it
 */
class SendReviewRequests extends Command
{
    protected $signature = 'reviews:send-requests {--dry-run : Do not send, only list} {--limit=50 : Max e-mails per run}';

    protected $description = 'E-mail guests a personal link to review their stay';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $sent = 0;
        $skipped = [];

        foreach (ReviewRequest::dueQuery()->orderBy('check_out_date')->cursor() as $booking) {
            if ($sent >= $limit) {
                break;
            }
            if (ReviewRequest::alreadySent($booking)) {
                continue;
            }

            if ($this->option('dry-run')) {
                $ok = ReviewRequest::hasEmail($booking) && !ReviewRequest::existingReview($booking);
                $this->line(($ok ? 'would send' : 'skip') . ': #' . $booking->id . ' ' . $booking->booking_code);
                $sent += $ok ? 1 : 0;
                continue;
            }

            $reason = ReviewRequest::send($booking);
            if ($reason === null) {
                $sent++;
            } else {
                $skipped[$reason] = ($skipped[$reason] ?? 0) + 1;
            }
        }

        $this->info(($this->option('dry-run') ? 'Would send: ' : 'Sent: ') . $sent);
        foreach ($skipped as $reason => $n) {
            $this->line('Skipped (' . $reason . '): ' . $n);
        }

        return self::SUCCESS;
    }
}
