<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RestaurantOwnerDetails extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $restaurantName,
        public string $ownerName,
        public string $ownerEmail,
        public string $loginUrl,
        public string $resetUrl,
        public int $resetExpiresIn,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your restaurant account is ready | Restonest',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.restaurant-owner-details',
            text: 'emails.restaurant-owner-details-text',
        );
    }
}
