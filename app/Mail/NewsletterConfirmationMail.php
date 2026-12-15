<?php

namespace App\Mail;

use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class NewsletterConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $confirmationUrl;

    public function __construct(NewsletterSubscriber $subscriber)
    {
        $this->confirmationUrl = URL::temporarySignedRoute(
            'newsletter.confirm',
            now()->addHours(24),
            ['subscriber' => $subscriber->id],
        );
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Confirma tu suscripción al boletín de Click 21 Noticias',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.newsletter-confirmation',
        );
    }
}
