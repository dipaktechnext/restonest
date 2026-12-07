<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RestaurantCreationOtp extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $restaurantName,
        public string $ownerEmail,
        public string $planName,
        public string $billingCycle,
        public int $amountPaise,
        public string $currency,
        public string $otp,
        public int $expiresIn,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Restaurant creation approval code | Restonest',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.restaurant-creation-otp',
            text: 'emails.restaurant-creation-otp-text',
        );
    }
}
