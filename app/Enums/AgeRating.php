<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Âge conseillé, calqué sur la classification belge (Cinecheck).
 */
enum AgeRating: string implements HasLabel
{
    case AllAges = 'tous';
    case Six = '6';
    case Nine = '9';
    case Twelve = '12';
    case Fourteen = '14';
    case Sixteen = '16';
    case Eighteen = '18';

    public function getLabel(): string
    {
        return match ($this) {
            self::AllAges => 'Tous publics',
            default => $this->value.' ans et plus',
        };
    }
}
