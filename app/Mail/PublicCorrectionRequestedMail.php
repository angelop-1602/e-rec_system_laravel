<?php

namespace App\Mail;

use App\Models\Protocol;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PublicCorrectionRequestedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Protocol $protocol,
        public string $trackingUrl,
        public ?string $note = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'REC correction requested',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.rec.public-correction-requested',
            with: [
                'protocol' => $this->protocol,
                'trackingUrl' => $this->trackingUrl,
                'note' => $this->note,
            ],
        );
    }
}
