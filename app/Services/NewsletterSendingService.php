<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\NewsletterStatus;
use App\Enums\RecipientStatus;
use App\Jobs\SendNewsletterJob;
use App\Models\Contact;
use App\Models\Newsletter;
use App\Models\NewsletterRecipient;
use Illuminate\Bus\Batch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;

/**
 * Envoi d'une lettre d'info (repris du MailerHandler du module Mailing list) : un e-mail par
 * abonné, chacun dans sa tâche de la file d'attente, étalés selon config('newsletter.throttle').
 */
final class NewsletterSendingService
{
    /**
     * Fin de l'envoi : réussi si chaque destinataire a reçu la lettre (ou s'est désinscrit entre-temps).
     */
    public static function finish(int $newsletterId): void
    {
        $newsletter = Newsletter::query()->find($newsletterId);

        if ($newsletter === null) {
            return;
        }

        $hasFailures = $newsletter->recipients()->whereIn('status', [RecipientStatus::Failed, RecipientStatus::Pending])->exists();

        $newsletter->forceFill(['status' => $hasFailures ? NewsletterStatus::Failed : NewsletterStatus::Sent])->save();
    }

    /**
     * Les destinataires sont les abonnés au moment du premier envoi. Relancer un envoi incomplet
     * ne renvoie la lettre qu'à ceux qui ne l'ont pas reçue.
     *
     * @return int Le nombre d'e-mails mis en file d'attente.
     */
    public function send(Newsletter $newsletter): int
    {
        if (! $newsletter->status->canBeSent()) {
            return 0;
        }

        $recipients = DB::transaction(function () use ($newsletter): Collection {
            if ($newsletter->status === NewsletterStatus::Draft) {
                $this->snapshotRecipients($newsletter);
            } else {
                $newsletter->recipients()
                    ->where('status', RecipientStatus::Failed)
                    ->update(['status' => RecipientStatus::Pending, 'error' => null]);
            }

            return $newsletter->recipients()->where('status', RecipientStatus::Pending)->orderBy('id')->get();
        });

        if ($recipients->isEmpty()) {
            return 0;
        }

        $newsletter->forceFill([
            'status' => NewsletterStatus::Sending,
            'total_count' => $newsletter->recipients()->count(),
            'sent_at' => $newsletter->sent_at ?? now(),
        ])->save();

        $secondsPerEmail = $this->secondsPerEmail();
        $newsletterId = $newsletter->getKey();

        $batch = Bus::batch($recipients->values()->map(
            fn (NewsletterRecipient $recipient, int $index): SendNewsletterJob => (new SendNewsletterJob($recipient))
                ->delay(now()->addSeconds((int) round($index * $secondsPerEmail)))
        )->all())
            ->name("Lettre d'info n° {$newsletterId}")
            ->allowFailures()
            ->finally(static fn (Batch $batch) => self::finish($newsletterId))
            ->dispatch();

        // Seule la colonne batch_id est écrite : avec une file synchrone, finish() a déjà fixé le statut.
        $newsletter->forceFill(['batch_id' => $batch->id])->save();

        return $recipients->count();
    }

    public function secondsPerEmail(): float
    {
        $perWindow = max(1, (int) config('newsletter.throttle.per_window'));
        $windowMinutes = max(0, (int) config('newsletter.throttle.window_minutes'));

        return $windowMinutes * 60 / $perWindow;
    }

    private function snapshotRecipients(Newsletter $newsletter): void
    {
        Contact::query()->subscribed()->select(['id', 'email'])->orderBy('id')->chunk(500, function (Collection $contacts) use ($newsletter): void {
            $now = now();

            NewsletterRecipient::query()->insert($contacts->map(fn (Contact $contact): array => [
                'newsletter_id' => $newsletter->getKey(),
                'contact_id' => $contact->getKey(),
                'email' => $contact->email,
                'status' => RecipientStatus::Pending->value,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all());
        });
    }
}
