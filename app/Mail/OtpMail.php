<?php

namespace App\Mail;

use App\Services\EmailOtp;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $code,
        public string $name,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->code.' is your SoSmart verification code');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp',
            with: ['minutes' => EmailOtp::TTL_MINUTES],
        );
    }
}
