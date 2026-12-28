<?php

declare(strict_types=1);

namespace App\Filament\Resources\Newsletters\Pages;

use App\Enums\NewsletterStatus;
use App\Filament\Actions\BackToListAction;
use App\Filament\Resources\Newsletters\Actions\PreviewNewsletterAction;
use App\Filament\Resources\Newsletters\Actions\SendNewsletterAction;
use App\Filament\Resources\Newsletters\NewsletterResource;
use App\Models\Newsletter;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Resources\Pages\ViewRecord;

final class ViewNewsletter extends ViewRecord
{
    protected static string $resource = NewsletterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            BackToListAction::make(NewsletterResource::class),
            SendNewsletterAction::make(),
            PreviewNewsletterAction::make(),
            EditAction::make(),
            // Repartir d'une lettre déjà envoyée pour écrire la suivante.
            ReplicateAction::make()
                ->label('Dupliquer')
                ->modalDescription('Une copie de cette lettre est créée en brouillon, sans le programme : choisissez sa semaine.')
                ->excludeAttributes(['status', 'batch_id', 'total_count', 'sent_count', 'sent_at', 'programme_week'])
                ->beforeReplicaSaved(fn (Newsletter $replica) => $replica->forceFill(['status' => NewsletterStatus::Draft]))
                ->successRedirectUrl(fn (Newsletter $replica): string => NewsletterResource::getUrl('edit', ['record' => $replica])),
            DeleteAction::make(),
        ];
    }
}
