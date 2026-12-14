<?php

declare(strict_types=1);

namespace App\Filament\Resources\Screenings\Pages;

use App\Filament\Resources\Screenings\ScreeningResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateScreening extends CreateRecord
{
    protected static string $resource = ScreeningResource::class;
}
