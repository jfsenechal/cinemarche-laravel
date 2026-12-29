<?php

declare(strict_types=1);

namespace App\Filament\Resources\Contacts\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

final class ContactForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('email')
                    ->label('Adresse e-mail')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (string $state): string => mb_strtolower(mb_trim($state)))
                    ->columnSpanFull(),
                TextInput::make('last_name')
                    ->label('Nom')
                    ->maxLength(255),
                TextInput::make('first_name')
                    ->label('Prénom')
                    ->maxLength(255),
            ]);
    }
}
