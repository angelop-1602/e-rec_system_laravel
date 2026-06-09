<?php

namespace App\Mail;

use App\Models\Protocol;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PublicSubmissionVerificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Protocol $protocol,
        public string $verificationUrl,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Verify your REC protocol submission',
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.rec.public-submission-verification',
            with: [
                'protocol' => $this->protocol,
                'verificationUrl' => $this->verificationUrl,
            ],
        );
    }
}
