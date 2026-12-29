<?php

declare(strict_types=1);

namespace App\Filament\Resources\Contacts\Schemas;

use App\Enums\ContactStatus;
use App\Models\Contact;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

final class ContactInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextEntry::make('email')
                    ->label('Adresse e-mail')
                    ->copyable()
                    ->columnSpanFull(),
                TextEntry::make('last_name')
                    ->label('Nom')
                    ->placeholder('—'),
                TextEntry::make('first_name')
                    ->label('Prénom')
                    ->placeholder('—'),
                TextEntry::make('status')
                    ->label('Statut')
                    ->state(fn (Contact $record): ContactStatus => $record->status())
                    ->badge(),
                TextEntry::make('created_at')
                    ->label('Inscrit le')
                    ->dateTime('d/m/Y à H:i'),
                TextEntry::make('confirmed_at')
                    ->label('Confirmé le')
                    ->dateTime('d/m/Y à H:i')
                    ->placeholder('—'),
                TextEntry::make('unsubscribed_at')
                    ->label('Désinscrit le')
                    ->dateTime('d/m/Y à H:i')
                    ->placeholder('—'),
            ]);
    }
}
