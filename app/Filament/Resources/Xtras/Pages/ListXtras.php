<?php

declare(strict_types=1);

namespace App\Filament\Resources\Xtras\Pages;

use App\Filament\Resources\Xtras\XtraResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListXtras extends ListRecords
{
    protected static string $resource = XtraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
