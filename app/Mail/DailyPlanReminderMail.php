<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailyPlanReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly array $payload,
    ) {}

    public function envelope(): Envelope
    {
        $dateFormatted = (string) ($this->payload['date_formatted'] ?? '');

        return new Envelope(
            subject: "[Work App] Nhắc lập & xác nhận kế hoạch ngày {$dateFormatted}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.daily-plan-reminder',
            text: 'emails.text.daily-plan-reminder',
        );
    }
}
