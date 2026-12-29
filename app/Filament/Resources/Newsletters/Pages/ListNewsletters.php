<?php

declare(strict_types=1);

namespace App\Filament\Resources\Newsletters\Pages;

use App\Filament\Resources\Newsletters\NewsletterResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListNewsletters extends ListRecords
{
    protected static string $resource = NewsletterResource::class;

    protected static ?string $title = 'Lettres d\'informations';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
            ->label('Nouvelle lettre'),
        ];
    }
}
