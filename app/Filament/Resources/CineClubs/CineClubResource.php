<?php

declare(strict_types=1);

namespace App\Filament\Resources\CineClubs;

use App\Filament\Resources\CineClubs\Pages\CreateCineClub;
use App\Filament\Resources\CineClubs\Pages\EditCineClub;
use App\Filament\Resources\CineClubs\Pages\ListCineClubs;
use App\Filament\Resources\CineClubs\Schemas\CineClubForm;
use App\Filament\Resources\CineClubs\Tables\CineClubsTable;
use App\Models\CineClub;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

final class CineClubResource extends Resource
{
    protected static ?string $model = CineClub::class;

    protected static ?string $modelLabel = 'ciné-club';

    protected static ?string $pluralModelLabel = 'ciné-clubs';

    protected static ?string $navigationLabel = 'Nos rendez-vous';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|UnitEnum|null $navigationGroup = 'Programmation';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return CineClubForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CineClubsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCineClubs::route('/'),
            'create' => CreateCineClub::route('/create'),
            'edit' => EditCineClub::route('/{record}/edit'),
        ];
    }
}
