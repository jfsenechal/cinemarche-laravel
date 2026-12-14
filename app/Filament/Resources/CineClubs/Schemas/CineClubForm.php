<?php

declare(strict_types=1);

namespace App\Filament\Resources\CineClubs\Schemas;

use App\Filament\Forms\ContentFields;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

final class CineClubForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Contenu')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        ContentFields::title('name', 'Nom'),
                        ContentFields::slug(),
                        ContentFields::excerpt(),
                        ContentFields::description('cine-clubs'),
                    ]),
                Section::make('Image et publication')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        ContentFields::cover('cine-clubs'),
                        ContentFields::coverAlt(),
                        Toggle::make('is_active')
                            ->label('Affiché sur le site')
                            ->default(true),
                    ]),
            ]);
    }
}
