<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Contact;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * La désinscription à confirmer, demandée par le formulaire du site.
 */
final class ConfirmUnsubscriptionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Contact $contact) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirmez votre désinscription de la lettre d’info Cinémarche');
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.newsletter.confirm-unsubscription',
            with: ['url' => $this->contact->unsubscribeUrl()],
        );
    }
}
