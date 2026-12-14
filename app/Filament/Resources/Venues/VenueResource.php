<?php

declare(strict_types=1);

namespace App\Filament\Resources\Venues;

use App\Filament\Resources\Venues\Pages\ManageVenues;
use App\Models\Venue;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

final class VenueResource extends Resource
{
    protected static ?string $model = Venue::class;

    protected static ?string $modelLabel = 'lieu';

    protected static ?string $pluralModelLabel = 'lieux';

    protected static ?string $navigationLabel = 'Lieux';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|UnitEnum|null $navigationGroup = 'Programmation';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('name')
                    ->label('Nom')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('address')
                    ->label('Adresse')
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('postal_code')
                    ->label('Code postal')
                    ->maxLength(10),
                TextInput::make('city')
                    ->label('Localité')
                    ->maxLength(255),
                TextInput::make('website_url')
                    ->label('Site web')
                    ->url()
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nom')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('city')
                    ->label('Localité')
                    ->sortable(),
                TextColumn::make('screenings_count')
                    ->label('Séances')
                    ->counts('screenings')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                // Les séances empêchent la suppression (clé étrangère « restrict ») : on ne la propose pas.
                DeleteAction::make()
                    ->hidden(fn (Venue $record): bool => $record->screenings()->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageVenues::route('/'),
        ];
    }
}
