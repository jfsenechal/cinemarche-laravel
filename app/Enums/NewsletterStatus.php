<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum NewsletterStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Sending = 'sending';
    case Sent = 'sent';
    case Failed = 'failed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Sending => 'Envoi en cours',
            self::Sent => 'Envoyée',
            self::Failed => 'Envoi incomplet',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Sending => 'warning',
            self::Sent => 'success',
            self::Failed => 'danger',
        };
    }

    /**
     * Un brouillon s'envoie ; un envoi incomplet se relance, pour les seuls destinataires qui
     * n'ont pas encore reçu la lettre.
     */
    public function canBeSent(): bool
    {
        return $this === self::Draft || $this === self::Failed;
    }
}
