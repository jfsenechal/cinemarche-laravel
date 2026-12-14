<?php

declare(strict_types=1);

namespace App\Filament\Resources\Screenings\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Livewire\Component;

/**
 * Formulaire d'une séance, utilisé par ScreeningResource et par l'onglet « Séances » d'un film
 * (où le film est déjà connu et son champ masqué).
 */
final class ScreeningForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('film_id')
                    ->label('Film')
                    ->relationship('film', 'title')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->hidden(fn (Component $livewire): bool => $livewire instanceof RelationManager),
                self::startsAt(),
                Select::make('venue_id')
                    ->label('Lieu')
                    ->relationship('venue', 'name')
                    ->preload()
                    ->required(),
                Select::make('cine_club_id')
                    ->label('Ciné-club')
                    ->relationship('cineClub', 'name')
                    ->preload()
                    ->placeholder('Aucun'),
                TextInput::make('label')
                    ->label('Mention')
                    ->maxLength(100)
                    ->helperText('Affichée sous l’horaire : Rencontre, Avant-première…'),
            ]);
    }

    public static function startsAt(): DateTimePicker
    {
        return DateTimePicker::make('starts_at')
            ->label('Date et heure')
            ->seconds(false)
            ->minutesStep(5)
            ->required();
    }
}
