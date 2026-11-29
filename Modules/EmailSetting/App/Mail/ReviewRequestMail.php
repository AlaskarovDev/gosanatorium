<?php

namespace Modules\EmailSetting\App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * "How was your stay?" e-mail with the personal review link.
 */
class ReviewRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public $booking;
    public $mailBody;
    public $mailSubject;

    public function __construct($booking, string $reviewUrl)
    {
        $this->booking = $booking;

        $name = e(trim((string) $booking->customer_name) ?: 'гость');
        $hotel = e((string) ($booking->service?->title ?? ''));
        $url = e($reviewUrl);
        $dates = '';
        if ($booking->check_in_date && $booking->check_out_date) {
            $dates = ' (' . $booking->check_in_date->format('d.m.Y') . ' – ' . $booking->check_out_date->format('d.m.Y') . ')';
        }

        $this->mailSubject = 'Как прошёл ваш отдых в ' . ($booking->service?->title ?? 'санатории') . '?';

        $this->mailBody =
            '<p>Здравствуйте, ' . $name . '!</p>'
            . '<p>Спасибо, что выбрали ' . $hotel . $dates . ' через GoSanatorium. Надеемся, лечение и отдых прошли хорошо.</p>'
            . '<p>Расскажите, пожалуйста, как всё было: что понравилось, а что стоит улучшить. '
            . 'Ваш отзыв займёт 2 минуты и поможет другим гостям сделать выбор.</p>'
            . '<p style="text-align:center;margin:28px 0">'
            . '<a href="' . $url . '" style="background:#1a9e87;color:#ffffff;text-decoration:none;padding:14px 28px;border-radius:8px;font-weight:600;display:inline-block">Оставить отзыв</a>'
            . '</p>'
            . '<p style="font-size:13px;color:#64748b">Ссылка личная и работает только для вашего бронирования '
            . e((string) $booking->booking_code) . '. Входить в аккаунт не нужно.</p>'
            . '<p>С уважением,<br>команда GoSanatorium</p>';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->mailSubject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emailsetting::mail.booking_template',
            with: [
                'mailBody' => $this->mailBody,
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
