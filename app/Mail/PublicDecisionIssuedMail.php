<?php

namespace App\Mail;

use App\Models\Decision;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PublicDecisionIssuedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Decision $decision,
        public string $trackingUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'REC decision issued',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.rec.public-decision-issued',
            with: [
                'decision' => $this->decision,
                'protocol' => $this->decision->protocol,
                'trackingUrl' => $this->trackingUrl,
            ],
        );
    }
}
