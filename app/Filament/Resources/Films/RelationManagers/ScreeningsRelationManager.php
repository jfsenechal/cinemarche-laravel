<?php

declare(strict_types=1);

namespace App\Filament\Resources\Films\RelationManagers;

use App\Filament\Resources\Screenings\Schemas\ScreeningForm;
use App\Filament\Resources\Screenings\Tables\ScreeningsTable;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

final class ScreeningsRelationManager extends RelationManager
{
    protected static string $relationship = 'screenings';

    protected static ?string $title = 'Séances';

    protected static ?string $modelLabel = 'séance';

    protected static ?string $pluralModelLabel = 'séances';

    public function form(Schema $schema): Schema
    {
        return ScreeningForm::configure($schema);
    }

    public function table(Table $table): Table
    {
        return ScreeningsTable::configure($table, withFilm: false)
            ->recordTitleAttribute('starts_at')
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
