<?php

declare(strict_types=1);

namespace App\Filament\Resources\Films\Schemas;

use App\Enums\AgeRating;
use App\Enums\FilmRole;
use App\Filament\Forms\ContentFields;
use App\Models\Category;
use App\Models\Film;
use App\Models\Venue;
use App\Services\TmdbService;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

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
                    ->key('film')
                    ->afterHeader([self::importFromTmdb()])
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
                        ContentFields::gallery('photos', 'Photos', 'films/photos'),
                    ]),
            ]);
    }

    /**
     * Pré-remplit le formulaire à partir de la fiche du film sur The Movie Database. Rien n'est
     * enregistré avant « Créer » ou « Enregistrer » : la fiche reste à relire.
     */
    private static function importFromTmdb(): Action
    {
        return Action::make('importFromTmdb')
            ->label('Rechercher sur TMDB')
            ->icon(Heroicon::MagnifyingGlass)
            ->link()
            ->visible(fn (TmdbService $tmdb): bool => $tmdb->isConfigured())
            ->modalHeading('Pré-remplir depuis The Movie Database')
            ->modalDescription('Les titres, le synopsis, la fiche technique, l’affiche et les photos du film choisi remplacent ceux du formulaire. Rien n’est enregistré avant que vous validiez la fiche.')
            ->modalSubmitActionLabel('Remplir le formulaire')
            ->schema([
                Select::make('tmdb_id')
                    ->label('Film')
                    ->placeholder('Tapez le titre du film')
                    ->searchable()
                    ->required()
                    ->getSearchResultsUsing(fn (TmdbService $tmdb, ?string $search): array => rescue(
                        fn (): array => $tmdb->search((string) $search),
                        [],
                    ))
                    ->getOptionLabelUsing(fn (TmdbService $tmdb, mixed $value): ?string => rescue(
                        fn (): ?string => $tmdb->label((int) $value),
                        null,
                    )),
            ])
            ->action(function (array $data, Set $schemaSet, TmdbService $tmdb, Action $action): void {
                try {
                    $film = $tmdb->filmFormData((int) $data['tmdb_id']);
                } catch (ConnectionException|RequestException) {
                    Notification::make()
                        ->danger()
                        ->title('The Movie Database ne répond pas')
                        ->body('Réessayez dans un moment, ou remplissez la fiche à la main.')
                        ->send();

                    $action->halt();

                    return;
                }

                foreach (Arr::except($film, ['cover', 'photos']) as $field => $value) {
                    $schemaSet($field, $value);
                }

                if ($film['cover'] !== null) {
                    $schemaSet('cover', [(string) Str::uuid() => $film['cover']]);
                    $schemaSet('cover_alt', null);
                }

                $schemaSet('photos', collect($film['photos'])
                    ->mapWithKeys(fn (string $photo): array => [(string) Str::uuid() => [
                        'file' => [(string) Str::uuid() => $photo],
                        'description' => null,
                    ]])
                    ->all());

                Notification::make()
                    ->success()
                    ->title('Formulaire pré-rempli')
                    ->body('Relisez la fiche, écrivez le texte alternatif de l’affiche et la description de chaque photo, puis enregistrez.')
                    ->send();
            });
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
                    ->default(fn (): ?int => Venue::defaultId())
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
