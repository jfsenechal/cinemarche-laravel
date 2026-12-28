<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Où en est un contact de la lettre d'info.
 */
enum ContactStatus: string implements HasColor, HasLabel
{
    /** Inscrit sur le site, n'a pas encore cliqué le lien de confirmation. */
    case Pending = 'pending';

    case Subscribed = 'subscribed';

    case Unsubscribed = 'unsubscribed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'En attente de confirmation',
            self::Subscribed => 'Abonné',
            self::Unsubscribed => 'Désinscrit',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Subscribed => 'success',
            self::Unsubscribed => 'gray',
        };
    }
}
