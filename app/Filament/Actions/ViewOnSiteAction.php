<?php

declare(strict_types=1);

namespace App\Filament\Actions;

use Closure;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Bouton d'en-tête qui ouvre la page publique d'un enregistrement dans un nouvel onglet.
 * Caché quand l'enregistrement n'a pas de page sur le site.
 */
final class ViewOnSiteAction
{
    /**
     * @template TModel of Model
     *
     * @param  Closure(TModel): ?string  $publicUrl
     */
    public static function make(Closure $publicUrl): Action
    {
        return Action::make('viewOnSite')
            ->label('Voir sur le site')
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->color('gray')
            ->url(fn (Model $record): ?string => $publicUrl($record), shouldOpenInNewTab: true)
            ->visible(fn (Model $record): bool => $publicUrl($record) !== null);
    }
}
