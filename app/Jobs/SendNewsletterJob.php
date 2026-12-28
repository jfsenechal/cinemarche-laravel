<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\RecipientStatus;
use App\Mail\NewsletterMail;
use App\Models\NewsletterRecipient;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envoie la lettre à un destinataire. Celui qui s'est désinscrit depuis le début de l'envoi ne
 * la reçoit pas.
 */
final class SendNewsletterJob implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300];

    public function __construct(public NewsletterRecipient $recipient) {}

    public function handle(): void
    {
        if ($this->batch()?->cancelled() || $this->recipient->status === RecipientStatus::Sent) {
            return;
        }

        $contact = $this->recipient->contact;

        if ($contact === null || ! $contact->isSubscribed()) {
            $this->recipient->update(['status' => RecipientStatus::Skipped]);

            return;
        }

        $newsletter = $this->recipient->newsletter;

        try {
            Mail::to($this->recipient->email)->send(new NewsletterMail($newsletter, $contact));
        } catch (Throwable $throwable) {
            $this->recipient->update([
                'status' => RecipientStatus::Failed,
                'error' => mb_substr($throwable->getMessage(), 0, 500),
            ]);

            throw $throwable;
        }

        $this->recipient->update(['status' => RecipientStatus::Sent, 'sent_at' => now(), 'error' => null]);
        $newsletter->increment('sent_count');
    }
}
