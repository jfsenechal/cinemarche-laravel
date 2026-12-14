<?php

declare(strict_types=1);

namespace App\Filament\Resources\Xtras\Pages;

use App\Filament\Resources\Xtras\XtraResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditXtra extends EditRecord
{
    protected static string $resource = XtraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
