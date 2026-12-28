<?php

declare(strict_types=1);

namespace App\Filament\Resources\Newsletters\Actions;

use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;

/**
 * Envoie la lettre, telle qu'elle partira, à une seule adresse : pour la relire dans une vraie
 * messagerie avant l'envoi.
 */
final class PreviewNewsletterAction
{
    public static function make(): Action
    {
        return Action::make('preview')
            ->label('Envoyer un aperçu')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->modalHeading('Envoyer un aperçu')
            ->modalDescription('La lettre part à cette seule adresse, avec « [Aperçu] » devant le sujet.')
            ->modalSubmitActionLabel('Envoyer l’aperçu')
            ->schema([
                TextInput::make('email')
                    ->label('Adresse e-mail')
                    ->email()
                    ->required()
                    ->default(fn (): ?string => auth()->user()?->email),
            ])
            ->action(function (array $data, Newsletter $record): void {
                Mail::to($data['email'])->send(new NewsletterMail($record));

                Notification::make()
                    ->title('Aperçu envoyé')
                    ->body("La lettre est partie à {$data['email']}.")
                    ->success()
                    ->send();
            });
    }
}
