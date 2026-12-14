<?php

declare(strict_types=1);

namespace App\Filament\Resources\Films\Tables;

use App\Models\Film;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class FilmsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                ImageColumn::make('cover')
                    ->label('Affiche')
                    ->disk('public')
                    ->imageHeight(64),
                TextColumn::make('title')
                    ->label('Titre')
                    ->description(fn (Film $record): ?string => $record->french_title)
                    ->searchable(['title', 'french_title'])
                    ->sortable(),
                TextColumn::make('directors.name')
                    ->label('Réalisation')
                    ->badge(),
                TextColumn::make('duration_minutes')
                    ->label('Durée')
                    ->formatStateUsing(fn (?int $state): ?string => Film::formatDuration($state))
                    ->sortable(),
                TextColumn::make('production_year')
                    ->label('Année')
                    ->sortable(),
                TextColumn::make('screenings_count')
                    ->label('Séances')
                    ->counts('screenings')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Modifié le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('genres')
                    ->label('Genre')
                    ->relationship('genres', 'name')
                    ->multiple()
                    ->preload(),
                Filter::make('upcoming')
                    ->label('Avec séances à venir')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereHas(
                        'screenings',
                        fn (Builder $query): Builder => $query->where('starts_at', '>=', now()->startOfDay()),
                    )),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
