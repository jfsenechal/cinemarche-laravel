<?php

declare(strict_types=1);

namespace App\Filament\Resources\CineClubs\Pages;

use App\Filament\Resources\CineClubs\CineClubResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateCineClub extends CreateRecord
{
    protected static string $resource = CineClubResource::class;
}
