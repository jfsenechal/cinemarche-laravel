<?php

declare(strict_types=1);

namespace App\Filament\Resources\Screenings;

use App\Filament\Resources\Screenings\Pages\CreateScreening;
use App\Filament\Resources\Screenings\Pages\EditScreening;
use App\Filament\Resources\Screenings\Pages\ListScreenings;
use App\Filament\Resources\Screenings\Schemas\ScreeningForm;
use App\Filament\Resources\Screenings\Tables\ScreeningsTable;
use App\Models\Screening;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

final class ScreeningResource extends Resource
{
    protected static ?string $model = Screening::class;

    protected static ?string $modelLabel = 'séance';

    protected static ?string $pluralModelLabel = 'séances';

    protected static ?string $navigationLabel = 'Séances';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|UnitEnum|null $navigationGroup = 'Programmation';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function form(Schema $schema): Schema
    {
        return ScreeningForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ScreeningsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListScreenings::route('/'),
            'create' => CreateScreening::route('/create'),
            'edit' => EditScreening::route('/{record}/edit'),
        ];
    }
}
