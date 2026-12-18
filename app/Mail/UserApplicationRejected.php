<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserApplicationRejected extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $applicantName,
        public readonly string $reason,
        public readonly string $preferredLocale = 'en',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->preferredLocale === 'fil'
                ? 'Update sa iyong aplikasyon para sa ALERTA'
                : 'Update on your ALERTA account application',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.user-application-rejected',
            with: [
                'applicantName' => $this->applicantName,
                'reason' => $this->reason,
                'isFilipino' => $this->preferredLocale === 'fil',
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
