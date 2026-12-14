<?php

declare(strict_types=1);

namespace App\Filament\Resources\Screenings\Tables;

use App\Filament\Resources\Screenings\Schemas\ScreeningForm;
use App\Models\Screening;
use Carbon\CarbonImmutable;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

final class ScreeningsTable
{
    /**
     * Colonnes et filtres communs à la liste des séances et à l'onglet « Séances » d'un film.
     */
    public static function configure(Table $table, bool $withFilm = true): Table
    {
        return $table
            ->defaultSort('starts_at')
            ->columns(array_values(array_filter([
                TextColumn::make('starts_at')
                    ->label('Date et heure')
                    ->dateTime('D d/m/Y H\hi')
                    ->sortable(),
                $withFilm ? TextColumn::make('film.title')
                    ->label('Film')
                    ->searchable()
                    ->sortable() : null,
                TextColumn::make('venue.name')
                    ->label('Lieu'),
                TextColumn::make('cineClub.name')
                    ->label('Ciné-club')
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('label')
                    ->label('Mention')
                    ->placeholder('—'),
            ])))
            ->filters([
                Filter::make('upcoming')
                    ->label('À venir')
                    ->toggle()
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->where('starts_at', '>=', now()->startOfDay())),
                Filter::make('week')
                    ->schema([
                        DatePicker::make('day')
                            ->label('Semaine du mercredi au mardi contenant le'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => filled($data['day'] ?? null)
                        ? $query->whereBetween('starts_at', Screening::cinemaWeekBounds(CarbonImmutable::parse($data['day'])))
                        : $query)
                    ->indicateUsing(function (array $data): ?string {
                        if (blank($data['day'] ?? null)) {
                            return null;
                        }

                        [$start, $end] = Screening::cinemaWeekBounds(CarbonImmutable::parse($data['day']));

                        return 'Semaine du '.$start->format('d/m').' au '.$end->format('d/m/Y');
                    }),
                SelectFilter::make('venue')
                    ->label('Lieu')
                    ->relationship('venue', 'name')
                    ->preload(),
                SelectFilter::make('cine_club')
                    ->label('Ciné-club')
                    ->relationship('cineClub', 'name')
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
                ReplicateAction::make()
                    ->label('Dupliquer')
                    ->modalHeading('Dupliquer la séance')
                    ->modalDescription('Même film, même lieu : choisissez la nouvelle date.')
                    ->schema([ScreeningForm::startsAt()]),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
