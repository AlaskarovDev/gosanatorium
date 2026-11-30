<?php

declare(strict_types=1);

namespace App\Services\Referral;

use App\Mail\ReferralMail;
use App\Models\Referral\ReferralCode;
use App\Models\Referral\ReferralRedemption;
use App\Models\Referral\ReferralReward;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\TourBooking\App\Models\Booking;

/** Telegram (admin group) and e-mails to the referrer (section 7 of the task). */
class ReferralNotifier
{
    public static function money(float $usd): string
    {
        return '$' . number_format($usd, 2, '.', ',');
    }

    /** «🤝 Бронь по рекомендации: …» to the admin Telegram group (same bot as «Заявки»). */
    public static function telegramText(ReferralRedemption $r, Booking $booking): string
    {
        $code = $r->code;
        $service = $booking->service ?? \Modules\TourBooking\App\Models\Service::find($booking->service_id);
        $dates = ($booking->check_in_date ? $booking->check_in_date->format('d.m.Y') : '') . ' – ' . ($booking->check_out_date ? $booking->check_out_date->format('d.m.Y') : '');
        $total = (float) $booking->total;
        $amount = round($total * $r->percent_snapshot / 100, 2);
        $text = sprintf(
            '🤝 Бронь по рекомендации: %s (%s) → %s, %s, %s, сумма %s, бонус %s%% ≈ %s после отдыха',
            $code?->code, $code?->name ?: '—', $r->friend_name ?: '—', $service?->title ?: '—', $dates,
            self::money($total), ReferralService::formatPercent($r->percent_snapshot), self::money($amount)
        );
        if (! $r->eligible) {
            $text .= "\nбез бонуса: " . (ReferralService::REASONS[$r->ineligible_reason] ?? $r->ineligible_reason);
        }

        $root = app()->runningInConsole() ? rtrim((string) config('app.url'), '/') : request()->getSchemeAndHttpHost();

        return $text . "\nАдмин: " . $root . '/admin/tourbooking/bookings/' . $booking->id;
    }

    public static function sendTelegram(string $text): bool
    {
        $token = trim((string) company_fact('telegram_bot_token'));
        $chat = trim((string) company_fact('telegram_chat_id'));
        if ($token === '' || $chat === '') {
            return false;
        }
        try {
            $r = Http::timeout(8)->asForm()->post('https://api.telegram.org/bot' . $token . '/sendMessage', [
                'chat_id' => $chat,
                'text' => mb_substr($text, 0, 4000),
                'disable_web_page_preview' => 'true',
            ]);

            return $r->successful() && (bool) $r->json('ok');
        } catch (\Throwable $e) {
            Log::warning('Referral Telegram error: ' . $e->getMessage());

            return false;
        }
    }

    /** After the booking transaction is committed: Telegram + «your friend booked» e-mail. */
    public static function friendBooked(ReferralRedemption $r, Booking $booking): void
    {
        $text = self::telegramText($r, $booking);
        $sent = self::sendTelegram($text);
        Log::info('Referral booking notification (Telegram ' . ($sent ? 'sent' : 'not sent: bot not configured or failed') . "):\n" . $text);

        $code = $r->code;
        if ($r->eligible && $code && $code->email) {
            $first = trim(explode(' ', trim((string) $r->friend_name))[0] ?? '') ?: 'друг';
            $body = sprintf(
                'Ваш друг %s забронировал санаторий по вашей рекомендации. После его отдыха вы получите бонус %s%% от стоимости путёвки.',
                $first, ReferralService::formatPercent($r->percent_snapshot)
            );
            self::mail($code->email, 'Ваш друг забронировал санаторий по вашей рекомендации', $body, $code);
        }
    }

    public static function bonusAvailable(ReferralReward $reward): void
    {
        $code = $reward->code;
        if (! $code || ! $code->email) {
            return;
        }
        $body = sprintf(
            'Ваш бонус %s доступен до %s. Напишите нам при следующем бронировании, и мы вычтем его из стоимости.',
            self::money($reward->amount_usd), $reward->expires_at ? $reward->expires_at->format('d.m.Y') : '—'
        );
        self::mail($code->email, 'Ваш бонус ' . self::money($reward->amount_usd) . ' доступен', $body, $code);
    }

    private static function mail(string $to, string $subject, string $text, ReferralCode $code): void
    {
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        try {
            // Same SMTP settings as the other site e-mails (Admin → Email settings); MAIL_MAILER=log keeps mail in the log (local tests)
            if (config('mail.default') !== 'log' && class_exists(\App\Helper\EmailHelper::class)) {
                \App\Helper\EmailHelper::mail_setup();
            }
            Mail::to($to)->send(new ReferralMail($subject, $text, $code));
        } catch (\Throwable $e) {
            Log::warning('Referral e-mail failed: ' . $e->getMessage());
        }
    }

    /** Block for the booking confirmation e-mail (5.5). */
    public static function emailBlock(Booking $booking): string
    {
        try {
            if (! app(ReferralService::class)->enabled()) {
                return '';
            }
            $code = app(ReferralService::class)->guestCodes($booking)->firstWhere('is_active', true);
            if (! $code) {
                return '';
            }
            $link = e($code->link());
            $max = ReferralService::formatPercent(app(ReferralService::class)->settings()->percent_max);

            return '<div style="margin-top:24px;padding:16px 18px;border:1px solid #d1fae5;background:#f0fdf9;border-radius:10px">'
                . '<p style="margin:0 0 6px;font-weight:600">' . e(__('referral.thanks_title', ['max' => $max], 'ru')) . '</p>'
                . '<p style="margin:0 0 6px">' . e(__('referral.your_code', [], 'ru')) . ' <b>' . e($code->code) . '</b></p>'
                . '<p style="margin:0"><a href="' . $link . '">' . $link . '</a></p></div>';
        } catch (\Throwable) {
            return '';
        }
    }
}
