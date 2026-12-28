<?php

declare(strict_types=1);

namespace App\Filament\Resources\Films\Tables;

use App\Models\Category;
use App\Models\Film;
use App\Models\Screening;
use Carbon\CarbonImmutable;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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
                TextColumn::make('category.name')
                    ->label('Catégorie')
                    ->badge()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('cineClub.title')
                    ->label('Ciné-club')
                    ->badge()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('directors.name')
                    ->label('Réalisation')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('duration_minutes')
                    ->label('Durée')
                    ->formatStateUsing(fn (?int $state): ?string => Film::formatDuration($state))
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('production_year')
                    ->label('Année')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('screenings_count')
                    ->label('Séances')
                    ->counts('screenings')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label('Modifié le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Catégorie')
                    ->relationship('category', 'name')
                    ->preload(),
                SelectFilter::make('cineClub')
                    ->label('Ciné-club')
                    ->relationship('cineClub', 'title', fn (Builder $query): Builder => $query
                        ->whereRelation('category', 'slug', Category::RENDEZ_VOUS)
                        ->orderBy('position'))
                    ->preload(),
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
                Filter::make('week')
                    ->form([
                        DatePicker::make('day')
                            ->label('À l’affiche la semaine (mercredi au mardi) du'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => filled($data['day'] ?? null)
                        ? $query->whereHas(
                            'screenings',
                            fn (Builder $query): Builder => $query->whereBetween(
                                'starts_at',
                                Screening::cinemaWeekBounds(CarbonImmutable::parse($data['day'])),
                            ),
                        )
                        : $query)
                    ->indicateUsing(function (array $data): ?string {
                        if (blank($data['day'] ?? null)) {
                            return null;
                        }

                        [$start, $end] = Screening::cinemaWeekBounds(CarbonImmutable::parse($data['day']));

                        return 'Semaine du '.$start->format('d/m').' au '.$end->format('d/m/Y');
                    }),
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
