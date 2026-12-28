<?php

declare(strict_types=1);

namespace App\Filament\Resources\Contacts\Pages;

use App\Filament\Exports\ContactExport;
use App\Filament\Resources\Contacts\ContactResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ManageContacts extends ManageRecords
{
    protected static string $resource = ContactResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Un contact ajouté ici est abonné d'office : c'est à vous d'avoir recueilli son accord.
            CreateAction::make()
                ->modalDescription('Ajoutez seulement une personne qui vous a donné son accord : elle est abonnée sans e-mail de confirmation.')
                ->mutateDataUsing(fn (array $data): array => [...$data, 'confirmed_at' => now()]),
            Action::make('export')
                ->label('Exporter en XLSX')
                ->icon(Heroicon::ArrowDownTray)
                ->color('gray')
                ->action(fn (): StreamedResponse => new ContactExport($this->getTableQueryForExport())
                    ->downloadXlsx('lettre-d-info-'.now()->format('Y-m-d').'.xlsx')),
        ];
    }
}
