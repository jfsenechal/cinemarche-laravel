<?php

declare(strict_types=1);

namespace App\Filament\Resources\Newsletters\Schemas;

use App\Models\Newsletter;
use App\Models\Screening;
use App\Services\CinemaWeekService;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

final class NewsletterForm
{
    /**
     * Semaines proposées pour le programme : la semaine en cours et les trois suivantes.
     */
    public const int PROGRAMME_WEEKS = 4;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('subject')
                    ->label('Sujet')
                    ->helperText('Il sert aussi de titre en tête de la lettre.')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                RichEditor::make('body')
                    ->label('Contenu')
                    ->required()
                    ->fileAttachmentsDisk('public')
                    ->fileAttachmentsDirectory('lettres')
                    ->fileAttachmentsVisibility('public')
                    ->columnSpanFull(),
                Select::make('programme_week')
                    ->label('Programme de la semaine')
                    ->placeholder('Pas de programme')
                    // La date enregistrée revient en horodatage : ramenée à la clé des options (Y-m-d).
                    ->formatStateUsing(fn (mixed $state): ?string => blank($state) ? null : CarbonImmutable::parse($state)->toDateString())
                    ->options(fn (?Newsletter $record): array => self::weekOptions($record?->programme_week))
                    ->in(fn (?Newsletter $record): array => array_keys(self::weekOptions($record?->programme_week)))
                    ->live()
                    ->helperText(fn (?string $state): string => self::weekHelp($state))
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @return array<string, string> Le mercredi (Y-m-d) => « du mercredi 30 décembre au mardi 5 janvier ».
     */
    public static function weekOptions(?CarbonImmutable $saved = null): array
    {
        [$current] = Screening::cinemaWeekBounds(now());

        $wednesdays = collect(range(0, self::PROGRAMME_WEEKS - 1))->map(fn (int $offset): CarbonImmutable => $current->addWeeks($offset));

        // La semaine déjà enregistrée sur la lettre reste proposée, même passée.
        if ($saved instanceof CarbonImmutable) {
            $wednesdays->prepend(Screening::cinemaWeekBounds($saved)[0]);
        }

        return $wednesdays
            ->unique(fn (CarbonImmutable $wednesday): string => $wednesday->toDateString())
            ->sort()
            ->mapWithKeys(fn (CarbonImmutable $wednesday): array => [
                $wednesday->toDateString() => ucfirst(CinemaWeekService::period($wednesday, $wednesday->addDays(6))),
            ])
            ->all();
    }

    private static function weekHelp(?string $state): string
    {
        if (blank($state)) {
            return 'La liste des séances d’une semaine, ajoutée sous le texte, telle qu’elle sera au moment de l’envoi.';
        }

        $count = Screening::query()->inCinemaWeek(CarbonImmutable::parse($state))->count();

        return match ($count) {
            0 => 'Attention : aucune séance n’est encore programmée cette semaine-là.',
            1 => 'Une séance cette semaine-là, ajoutée sous le texte.',
            default => "{$count} séances cette semaine-là, ajoutées sous le texte.",
        };
    }
}
