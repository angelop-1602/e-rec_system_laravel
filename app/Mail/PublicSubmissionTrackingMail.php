<?php

namespace App\Mail;

use App\Models\Protocol;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PublicSubmissionTrackingMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Protocol $protocol,
        public string $trackingUrl,
        public string $trackingCode,
        public string $pin,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your REC tracking credentials',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.rec.public-submission-tracking',
            with: [
                'protocol' => $this->protocol,
                'trackingUrl' => $this->trackingUrl,
                'trackingCode' => $this->trackingCode,
                'pin' => $this->pin,
            ],
        );
    }
}
