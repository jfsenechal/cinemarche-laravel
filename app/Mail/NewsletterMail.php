<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Contact;
use App\Models\Newsletter;
use App\Services\CinemaWeekService;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/**
 * La lettre d'info. Sans contact, c'est un aperçu : sujet marqué, pas de lien de désinscription
 * personnel.
 */
final class NewsletterMail extends Mailable
{
    public function __construct(
        public Newsletter $newsletter,
        public ?Contact $contact = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: ($this->contact === null ? '[Aperçu] ' : '').$this->newsletter->subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.newsletter.letter',
            with: [
                'subject' => $this->newsletter->subject,
                'body' => RichContentRenderer::make($this->newsletter->body)->toHtml(),
                // Lu au moment de l'envoi : la lettre donne le programme tel qu'il est ce jour-là.
                'programme' => $this->newsletter->programme_week === null
                    ? null
                    : app(CinemaWeekService::class)->programme($this->newsletter->programme_week),
                'unsubscribeUrl' => $this->contact?->unsubscribeUrl() ?? route('home').'#lettre',
            ],
        );
    }

    /**
     * Désinscription en un clic depuis la messagerie (RFC 8058), exigée par Gmail et Yahoo pour
     * les envois en nombre.
     */
    public function headers(): Headers
    {
        if ($this->contact === null) {
            return new Headers();
        }

        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->contact->oneClickUnsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }
}
