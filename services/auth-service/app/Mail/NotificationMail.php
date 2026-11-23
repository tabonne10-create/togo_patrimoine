<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email miroir d'une notification interne.
 *
 * - Doit être envoyée via ->queue() (jamais en synchrone dans la
 *   requête HTTP) : trait ShouldQueue + QUEUE_CONNECTION=database.
 * - $url est déjà absolue (générée par url() côté service) ; le corps
 *   ne contient ni token ni donnée sensible.
 */
class NotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $type,
        public readonly string $title,
        public readonly ?string $body,
        public readonly ?string $url,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'TogoPatrim — '.$this->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.notification',
            text: 'emails.notification-text',
        );
    }
}
