<?php

namespace App\Mail;

use App\Models\Contest;
use App\Models\ContestEntry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContestWinnerMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Contest $contest,
        public ContestEntry $winner,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '¡Felicidades! Ganaste un concurso de Click 21 Noticias',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contest-winner',
        );
    }
}
