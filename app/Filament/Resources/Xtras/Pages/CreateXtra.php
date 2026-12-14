<?php

declare(strict_types=1);

namespace App\Filament\Resources\Xtras\Pages;

use App\Filament\Resources\Xtras\XtraResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateXtra extends CreateRecord
{
    protected static string $resource = XtraResource::class;
}
