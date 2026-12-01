<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailyIncompleteReportMail extends Mailable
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
        $incompleteCount = (int) ($this->payload['incomplete_count'] ?? 0);

        return new Envelope(
            subject: "[Work App] Còn {$incompleteCount} công việc chưa hoàn thành ngày {$dateFormatted}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.daily-incomplete-report',
            text: 'emails.text.daily-incomplete-report',
        );
    }
}
