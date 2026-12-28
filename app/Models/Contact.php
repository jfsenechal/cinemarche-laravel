<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ContactStatus;
use Database\Factories\ContactFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Un contact de la lettre d'info (repris du module Mailing list). Il ne reçoit la lettre
 * qu'une fois son inscription confirmée, et plus jamais après s'être désinscrit.
 *
 * @property ?Carbon $confirmed_at
 * @property ?Carbon $unsubscribed_at
 */
final class Contact extends Model
{
    /** @use HasFactory<ContactFactory> */
    use HasFactory;

    /**
     * Le lien de confirmation envoyé après l'inscription sur le site reste valable une semaine.
     */
    public const int CONFIRMATION_DAYS = 7;

    public function status(): ContactStatus
    {
        return match (true) {
            $this->unsubscribed_at !== null => ContactStatus::Unsubscribed,
            $this->confirmed_at !== null => ContactStatus::Subscribed,
            default => ContactStatus::Pending,
        };
    }

    public function isSubscribed(): bool
    {
        return $this->status() === ContactStatus::Subscribed;
    }

    /**
     * Confirme l'inscription ; une ancienne désinscription est levée, puisque la personne
     * vient de redemander la lettre.
     */
    public function confirm(): void
    {
        $this->forceFill(['confirmed_at' => $this->confirmed_at ?? now(), 'unsubscribed_at' => null])->save();
    }

    public function unsubscribe(): void
    {
        if ($this->unsubscribed_at === null) {
            $this->forceFill(['unsubscribed_at' => now()])->save();
        }
    }

    public function confirmationUrl(): string
    {
        return URL::temporarySignedRoute('newsletter.confirm', now()->addDays(self::CONFIRMATION_DAYS), ['contact' => $this->getKey()]);
    }

    /**
     * Lien permanent, à mettre dans chaque lettre envoyée.
     */
    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('newsletter.unsubscribe.show', ['contact' => $this->getKey()]);
    }

    /**
     * Le même lien, appelé en POST par les messageries (en-tête List-Unsubscribe-Post) :
     * désinscription en un clic, sans page intermédiaire.
     */
    public function oneClickUnsubscribeUrl(): string
    {
        return URL::signedRoute('newsletter.unsubscribe', ['contact' => $this->getKey()]);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function subscribed(Builder $query): void
    {
        $query->whereNotNull('confirmed_at')->whereNull('unsubscribed_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withStatus(Builder $query, ContactStatus $status): void
    {
        match ($status) {
            ContactStatus::Subscribed => $query->subscribed(),
            ContactStatus::Pending => $query->whereNull('confirmed_at')->whereNull('unsubscribed_at'),
            ContactStatus::Unsubscribed => $query->whereNotNull('unsubscribed_at'),
        };
    }

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }
}
