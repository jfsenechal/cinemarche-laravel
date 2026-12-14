<?php

declare(strict_types=1);

namespace App\Filament\Resources\CineClubs\Pages;

use App\Filament\Resources\CineClubs\CineClubResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListCineClubs extends ListRecords
{
    protected static string $resource = CineClubResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
