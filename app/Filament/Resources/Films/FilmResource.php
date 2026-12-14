<?php

declare(strict_types=1);

namespace App\Filament\Resources\Films;

use App\Filament\Resources\Films\Pages\CreateFilm;
use App\Filament\Resources\Films\Pages\EditFilm;
use App\Filament\Resources\Films\Pages\ListFilms;
use App\Filament\Resources\Films\RelationManagers\ScreeningsRelationManager;
use App\Filament\Resources\Films\Schemas\FilmForm;
use App\Filament\Resources\Films\Tables\FilmsTable;
use App\Models\Film;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

final class FilmResource extends Resource
{
    protected static ?string $model = Film::class;

    protected static ?string $modelLabel = 'film';

    protected static ?string $pluralModelLabel = 'films';

    protected static ?string $navigationLabel = 'Films';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static string|UnitEnum|null $navigationGroup = 'Programmation';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFilm;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'french_title'];
    }

    public static function form(Schema $schema): Schema
    {
        return FilmForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FilmsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            ScreeningsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFilms::route('/'),
            'create' => CreateFilm::route('/create'),
            'edit' => EditFilm::route('/{record}/edit'),
        ];
    }
}
