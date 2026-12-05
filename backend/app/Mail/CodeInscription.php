<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Email contenant le code de confirmation d'inscription */
class CodeInscription extends Mailable
{
    use Queueable;

    public function __construct(
        public string $nom,
        public string $code,
        public int $minutes,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Votre code BiKiS : {$this->code}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.code-inscription');
    }
}
