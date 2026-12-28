<?php

declare(strict_types=1);

namespace App\Filament\Resources\Newsletters\Pages;

use App\Filament\Resources\Newsletters\NewsletterResource;
use Filament\Resources\Pages\CreateRecord;

final class CreateNewsletter extends CreateRecord
{
    protected static string $resource = NewsletterResource::class;

    /**
     * Après la rédaction, la page de la lettre : c'est là qu'on l'essaie et qu'on l'envoie.
     */
    protected function getRedirectUrl(): string
    {
        return self::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
