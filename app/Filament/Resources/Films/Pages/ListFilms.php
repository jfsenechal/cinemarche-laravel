<?php

declare(strict_types=1);

namespace App\Filament\Resources\Films\Pages;

use App\Filament\Resources\Films\FilmResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListFilms extends ListRecords
{
    protected static string $resource = FilmResource::class;

    protected static ?string $title = 'Liste des films';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
            ->label('Ajouter un film'),
        ];
    }
}
