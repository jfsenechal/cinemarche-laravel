<?php

declare(strict_types=1);

namespace App\Filament\Resources\CineClubs\Pages;

use App\Filament\Resources\CineClubs\CineClubResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditCineClub extends EditRecord
{
    protected static string $resource = CineClubResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
