<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Rôle d'une personne dans un film (colonne `role` du pivot `film_person`).
 */
enum FilmRole: string implements HasLabel
{
    case Director = 'director';
    case Actor = 'actor';

    public function getLabel(): string
    {
        return match ($this) {
            self::Director => 'Réalisation',
            self::Actor => 'Interprétation',
        };
    }
}
