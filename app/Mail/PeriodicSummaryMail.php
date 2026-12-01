<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PeriodicSummaryMail extends Mailable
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
        $title = (string) ($this->payload['title'] ?? 'Báo cáo hiệu suất');

        return new Envelope(
            subject: "[Work App] {$title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.periodic-summary',
            text: 'emails.text.periodic-summary',
        );
    }
}
