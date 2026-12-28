<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;

/**
 * Bouton d'en-tête qui ramène de la fiche d'un enregistrement à la liste de sa ressource.
 */
final class BackToListAction
{
    /**
     * @param  class-string<Resource>  $resource
     */
    public static function make(string $resource): Action
    {
        return Action::make('backToList')
            ->label('Retour à la liste')
            ->icon(Heroicon::OutlinedArrowLeft)
            ->color('gray')
            ->url($resource::getUrl('index'));
    }
}
