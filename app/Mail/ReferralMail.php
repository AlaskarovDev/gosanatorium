<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Referral\ReferralCode;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** E-mails of the «Приведи друга» program to the referrer. */
class ReferralMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $mailBody;

    public function __construct(public string $mailSubject, string $text, ReferralCode $code)
    {
        $name = trim((string) $code->name);
        $this->mailBody = '<p>Здравствуйте' . ($name !== '' ? ', ' . e($name) : '') . '!</p>'
            . '<p>' . e($text) . '</p>'
            . '<p style="font-size:13px;color:#64748b">Ваш код рекомендации: <b>' . e($code->code) . '</b> · '
            . '<a href="' . e($code->link()) . '">' . e($code->link()) . '</a></p>'
            . '<p>С уважением,<br>команда GoSanatorium</p>';
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        return new Content(view: 'emailsetting::mail.booking_template', with: ['mailBody' => $this->mailBody]);
    }
}
