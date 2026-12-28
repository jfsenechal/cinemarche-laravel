<?php

declare(strict_types=1);

namespace App\Filament\Resources\Newsletters\Actions;

use App\Enums\NewsletterStatus;
use App\Enums\RecipientStatus;
use App\Models\Contact;
use App\Models\Newsletter;
use App\Services\NewsletterSendingService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Envoie la lettre à tous les abonnés, ou relance un envoi incomplet pour ceux qui ne l'ont pas reçue.
 */
final class SendNewsletterAction
{
    public static function make(): Action
    {
        return Action::make('send')
            ->label(fn (Newsletter $record): string => $record->status === NewsletterStatus::Failed ? 'Relancer l’envoi' : 'Envoyer')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->color('primary')
            ->visible(fn (Newsletter $record): bool => $record->status->canBeSent())
            ->disabled(fn (Newsletter $record): bool => self::recipientCount($record) === 0)
            ->tooltip(fn (Newsletter $record): ?string => self::recipientCount($record) === 0 ? 'Aucun abonné à qui l’envoyer.' : null)
            ->requiresConfirmation()
            ->modalHeading('Envoyer la lettre')
            ->modalDescription(fn (Newsletter $record): string => self::description($record))
            ->modalSubmitActionLabel('Envoyer')
            ->action(function (Newsletter $record, NewsletterSendingService $sending): void {
                $count = $sending->send($record);

                Notification::make()
                    ->title('Envoi lancé')
                    ->body($count === 1 ? 'Un e-mail est en file d’attente.' : "{$count} e-mails sont en file d’attente.")
                    ->success()
                    ->send();
            });
    }

    private static function recipientCount(Newsletter $record): int
    {
        return $record->status === NewsletterStatus::Failed
            ? $record->recipients()->where('status', RecipientStatus::Failed)->count()
            : Contact::query()->subscribed()->count();
    }

    private static function description(Newsletter $record): string
    {
        $count = self::recipientCount($record);
        $minutes = (int) ceil($count * app(NewsletterSendingService::class)->secondsPerEmail() / 60);

        $who = $record->status === NewsletterStatus::Failed
            ? ($count === 1 ? 'au destinataire qui ne l’a pas reçue' : "aux {$count} destinataires qui ne l’ont pas reçue")
            : ($count === 1 ? 'à l’abonné' : "aux {$count} abonnés");

        $duration = $minutes > 1 ? " L’envoi s’étalera sur environ {$minutes} minutes." : '';

        return "La lettre partira {$who}.{$duration} Elle ne pourra plus être modifiée.";
    }
}
