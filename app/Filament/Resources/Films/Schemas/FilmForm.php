<?php

declare(strict_types=1);

namespace App\Filament\Resources\Films\Schemas;

use App\Enums\AgeRating;
use App\Enums\FilmRole;
use App\Filament\Forms\ContentFields;
use App\Models\Category;
use App\Models\Film;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

final class FilmForm
{
    /**
     * Suggestions pour le champ « Origine » ; toute autre valeur reste permise.
     *
     * @var list<string>
     */
    public const array COUNTRIES = [
        'Belgique', 'France', 'Luxembourg', 'Suisse', 'Canada', 'Pays-Bas', 'Allemagne',
        'Italie', 'Espagne', 'Portugal', 'Royaume-Uni', 'Irlande', 'Danemark', 'Suède',
        'Norvège', 'Finlande', 'Pologne', 'Autriche', 'Grèce', 'Roumanie', 'États-Unis',
        'Mexique', 'Brésil', 'Argentine', 'Chili', 'Japon', 'Corée du Sud', 'Chine',
        'Inde', 'Iran', 'Turquie', 'Liban', 'Israël', 'Palestine', 'Maroc', 'Algérie',
        'Tunisie', 'Sénégal', 'Burkina Faso', 'République démocratique du Congo',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Film')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        ContentFields::title(label: 'Titre original'),
                        TextInput::make('french_title')
                            ->label('Titre en français')
                            ->maxLength(255),
                        ContentFields::category(),
                        self::cineClub(),
                        ContentFields::excerpt(),
                        ContentFields::description('films'),
                    ]),

                Section::make('Séances')
                    ->columnSpanFull()
                    ->schema([self::screenings()]),

                Section::make('Fiche technique')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        self::people('directors', 'Réalisation', FilmRole::Director),
                        self::people('actors', 'Interprétation', FilmRole::Actor),
                        Select::make('genres')
                            ->label('Genres')
                            ->relationship('genres', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Nom')
                                    ->required()
                                    ->maxLength(100)
                                    ->unique('genres', 'name'),
                            ]),
                        TagsInput::make('countries')
                            ->label('Origine')
                            ->placeholder('Ajouter un pays')
                            ->suggestions(self::COUNTRIES)
                            ->reorderable(),
                        TextInput::make('duration_minutes')
                            ->label('Durée')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(999)
                            ->suffix('min')
                            ->helperText('En minutes : 90 pour 1 h 30.'),
                        TextInput::make('production_year')
                            ->label('Année de production')
                            ->integer()
                            ->minValue(1888)
                            ->maxValue(fn (): int => now()->year + 2),
                        Select::make('age_rating')
                            ->label('Âge conseillé')
                            ->options(AgeRating::class),
                        Textarea::make('awards')
                            ->label('Prix reçus')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Rencontre')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Toggle::make('director_present')
                            ->label('En présence du réalisateur ou de la réalisatrice'),
                        TextInput::make('guests')
                            ->label('En présence de')
                            ->maxLength(255)
                            ->helperText('Autres invités : membres de l’équipe, associations…'),
                    ]),

                Section::make('Images')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        ContentFields::cover('films/affiches', 'Affiche'),
                        ContentFields::coverAlt(),
                        FileUpload::make('photos')
                            ->label('Photos')
                            ->image()
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->disk('public')
                            ->directory('films/photos')
                            ->maxFiles(20)
                            ->maxSize(5120)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Le ciné-club déjà enregistré reste proposé même si son article a changé de catégorie depuis.
     */
    private static function cineClub(): Select
    {
        return Select::make('cine_club_id')
            ->label('Ciné-club')
            ->relationship('cineClub', 'title', fn (Builder $query, ?Film $record): Builder => $query
                ->where(fn (Builder $query): Builder => $query
                    ->whereRelation('category', 'slug', Category::RENDEZ_VOUS)
                    ->orWhere('articles.id', $record?->cine_club_id))
                ->orderBy('position'))
            ->preload()
            ->placeholder('Aucun');
    }

    private static function screenings(): Repeater
    {
        return Repeater::make('screenings')
            ->hiddenLabel()
            ->relationship(modifyQueryUsing: fn (Builder $query): Builder => $query->orderBy('starts_at'))
            ->table([
                TableColumn::make('Date et heure')->markAsRequired(),
                TableColumn::make('Lieu')->markAsRequired(),
                TableColumn::make('Mention'),
            ])
            ->schema([
                DateTimePicker::make('starts_at')
                    ->label('Date et heure')
                    ->seconds(false)
                    ->minutesStep(5)
                    ->required(),
                Select::make('venue_id')
                    ->label('Lieu')
                    ->relationship('venue', 'name')
                    ->preload()
                    ->required(),
                TextInput::make('label')
                    ->label('Mention')
                    ->maxLength(100)
                    ->placeholder('Rencontre, Avant-première…'),
            ])
            ->defaultItems(0)
            ->reorderable(false)
            ->cloneable()
            ->addActionLabel('Ajouter une séance');
    }

    private static function people(string $relationship, string $label, FilmRole $role): Select
    {
        return Select::make($relationship)
            ->label($label)
            ->relationship($relationship, 'name')
            ->multiple()
            ->searchable()
            ->preload()
            ->pivotData(['role' => $role->value])
            ->createOptionForm([
                TextInput::make('name')
                    ->label('Nom')
                    ->required()
                    ->maxLength(255),
            ]);
    }
}
