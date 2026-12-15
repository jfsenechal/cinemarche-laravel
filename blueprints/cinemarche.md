# Filament Blueprint : gestion du site Cinémarche

Source : `data/prompt.txt` (Article, Film) et la maquette `data/cinedesign/index.html` (grille des séances,
« Nos prochains rendez-vous », pellicule des ciné-clubs, « Nos Xtras », partenaires du pied de page).
Versions résolues : filament/filament 5.12.6, laravel/framework 13.46, livewire 4.4.12, pestphp/pest 5.4.
Docs vérifiées dans les sources installées (`vendor/filament/*`), faute d'outil `search-docs` dans cette session.

Périmètre : le back-office uniquement. Le portage du design public en Blade est une phase suivante.

## Révision du 15/12/2026 : modèle simplifié

Décision du porteur du projet. **Cette section l'emporte sur le plan d'origine ci-dessous**, qui n'a pas été réécrit.

- `CineClub` et `Xtra` (modèles, tables, ressources) sont fusionnés dans `Article`, qui gagne `category_id`
  et `position`. « Affiché » devient `published_at` rempli, « masqué » devient un brouillon.
- `Category` (name, slug unique) est commune à `Article` et `Film` (`category_id` facultatif, `restrict`).
  Trois rubriques d'origine : `prochains-rendez-vous`, `rendez-vous`, `xtras`. Leur slug est figé et elles ne
  se suppriment pas, pas plus qu'une catégorie utilisée.
- `ScreeningResource` et le relation manager disparaissent : les séances se saisissent dans un `Repeater`
  du formulaire du film. `screenings.cine_club_id` devient `article_id` (articles de « Nos rendez-vous »).
- Le filtre « semaine du » passe de la liste des séances à celle des films.

## Décisions de domaine

Le brief laissait ces points ouverts ; ils sont tranchés ici et signalés au porteur du projet.

1. **Séances.** « Dates de diffusion » + « lieu de diffusion (lié à l'entité lieux) » deviennent un modèle
   `Screening` (une date-heure + un lieu par séance), en `hasMany` du film. Une séance peut être rattachée
   à un ciné-club (étiquette « CinéAnimés » dans la grille) et porter une mention libre (« Rencontre »).
2. **Personnes.** Réalisateurs et acteurs : un seul modèle `Person`, pivot `film_person` avec `role`
   (`director` | `actor`). Une même personne peut avoir les deux rôles sur un même film.
3. **« En présence(s) de »** : texte libre (`guests`), car les invités sont souvent extérieurs au film.
   « En présence du réalisateur » : booléen distinct (`director_present`).
4. **Genres** : modèle `Genre` en `belongsToMany` (création à la volée depuis le formulaire du film).
5. **Pays d'origine** : tableau JSON de noms de pays en français (`TagsInput` avec suggestions).
6. **Durée** : entier en minutes ; affichée « 1 h 30 ».
7. **Âge conseillé** : enum calqué sur la classification belge (Cinecheck) : tous publics, 6, 9, 12, 14, 16, 18.
8. **Médias** : fichiers sur le disque `public` (pas de Spatie Media Library). Chaque image de couverture a
   un texte alternatif (`cover_alt`), exigé par la cible d'accessibilité du site.
9. **Ciné-clubs (« Nos rendez-vous »), Xtras, Partenaires** : modèles à part, ordonnables (`position`).
10. **Lieux** : un lieu utilisé par des séances ne peut pas être supprimé (clé étrangère `restrict`,
    action de suppression masquée).
11. **Accès** : tout utilisateur authentifié du panel a tous les droits (pas de rôles). Pas de policy.
12. **Langue** : `APP_LOCALE=fr`, libellés français explicites (`->label()`) sur chaque champ et colonne.

## 1. Commands

```bash
php artisan make:model Venue -mf --no-interaction
php artisan make:model Person -mf --no-interaction
php artisan make:model Genre -mf --no-interaction
php artisan make:model CineClub -mf --no-interaction
php artisan make:model Film -mf --no-interaction
php artisan make:model Screening -mf --no-interaction
php artisan make:model Article -mf --no-interaction
php artisan make:model Xtra -mf --no-interaction
php artisan make:model Partner -mf --no-interaction
php artisan make:migration create_film_person_table --no-interaction
php artisan make:migration create_film_genre_table --no-interaction
php artisan make:enum Enums/AgeRating --no-interaction
php artisan make:enum Enums/FilmRole --no-interaction

php artisan make:filament-resource Film --no-interaction
php artisan make:filament-resource Screening --no-interaction
php artisan make:filament-resource CineClub --no-interaction
php artisan make:filament-resource Article --no-interaction
php artisan make:filament-resource Xtra --no-interaction
php artisan make:filament-resource Venue --simple --no-interaction
php artisan make:filament-resource Person --simple --no-interaction
php artisan make:filament-resource Genre --simple --no-interaction
php artisan make:filament-resource Partner --simple --no-interaction
php artisan make:filament-relation-manager FilmResource screenings starts_at --no-interaction

php artisan storage:link
php artisan migrate
```

`.env` et `.env.example` : `APP_LOCALE=fr`, `APP_FALLBACK_LOCALE=fr`, `APP_FAKER_LOCALE=fr_BE`.

## 2. Models

Toutes les classes `final`, `declare(strict_types=1)`. Les modèles sont « unguarded » et stricts
(nunomaduro/essentials) : pas de `$fillable`. Dates immuables (`CarbonImmutable`).

```
Enum: App\Enums\AgeRating (string-backed)
  Implements: Filament\Support\Contracts\HasLabel
  Cases:
    - AllAges = 'tous'  label "Tous publics"
    - Six = '6'         label "6 ans et plus"
    - Nine = '9'        label "9 ans et plus"
    - Twelve = '12'     label "12 ans et plus"
    - Fourteen = '14'   label "14 ans et plus"
    - Sixteen = '16'    label "16 ans et plus"
    - Eighteen = '18'   label "18 ans et plus"

Enum: App\Enums\FilmRole (string-backed)
  Implements: HasLabel
  Cases: Director = 'director' "Réalisation", Actor = 'actor' "Interprétation"

Model: Venue (lieux)
  Table: venues
  Attributes:
    - id
    - name: string, required
    - address: string, nullable
    - postal_code: string(10), nullable
    - city: string, nullable
    - website_url: string, nullable
    - timestamps
  Relationships: hasMany Screening

Model: Person
  Table: people
  Attributes: id, name: string required (index), timestamps
  Relationships:
    - belongsToMany Film via film_person, withPivot('role'), withTimestamps

Model: Genre
  Table: genres
  Attributes: id, name: string unique, timestamps
  Relationships: belongsToMany Film via film_genre

Model: CineClub (« Nos rendez-vous »)
  Table: cine_clubs
  Attributes:
    - id, name: string required, slug: string unique
    - excerpt: text, nullable
    - description: longText, nullable   (HTML du RichEditor)
    - cover: string, nullable, cover_alt: string nullable
    - position: unsignedInteger, default 0
    - is_active: boolean, default true
    - timestamps
  Relationships: hasMany Screening

Model: Film
  Table: films
  Attributes:
    - id
    - title: string, required                 (titre original)
    - french_title: string, nullable          (titre en français)
    - slug: string, unique
    - excerpt: text, nullable
    - description: longText, nullable          (HTML du RichEditor)
    - cover: string, nullable ; cover_alt: string, nullable
    - photos: json, nullable                   (liste de chemins)
    - countries: json, nullable                (liste de noms de pays)
    - duration_minutes: unsignedSmallInteger, nullable
    - production_year: unsignedSmallInteger, nullable
    - awards: text, nullable
    - age_rating: string, nullable             (AgeRating)
    - director_present: boolean, default false
    - guests: string, nullable
    - timestamps
  Casts: photos array, countries array, age_rating AgeRating, director_present boolean
  Relationships:
    - hasMany Screening
    - belongsToMany Genre via film_genre
    - directors(): belongsToMany Person via film_person, ->withPivot('role')->withTimestamps()->wherePivot('role', FilmRole::Director->value)
    - actors(): idem with FilmRole::Actor
  Accessor: formattedDuration(): ?string → 90 => "1 h 30", 45 => "45 min", 120 => "2 h"

Pivot: film_person
  - id, film_id foreign cascadeOnDelete, person_id foreign cascadeOnDelete, role string, timestamps
  - unique(film_id, person_id, role)

Pivot: film_genre
  - film_id foreign cascadeOnDelete, genre_id foreign cascadeOnDelete, primary(film_id, genre_id)

Model: Screening (séance)
  Table: screenings
  Attributes:
    - id
    - film_id: foreign(films.id), required, cascadeOnDelete
    - venue_id: foreign(venues.id), required, restrictOnDelete
    - cine_club_id: foreign(cine_clubs.id), nullable, nullOnDelete
    - starts_at: datetime, required, index
    - label: string, nullable          (« Rencontre », « Avant-première »…)
    - timestamps
  Casts: starts_at datetime
  Relationships: belongsTo Film, Venue, CineClub
  Scope: scopeInCinemaWeek(Builder, CarbonInterface $day)  — voir règle « semaine de cinéma »

Model: Article
  Table: articles
  Attributes: id, title string required, slug unique, excerpt text nullable, description longText nullable,
    cover nullable, cover_alt nullable, medias json nullable, published_at datetime nullable, timestamps
  Casts: medias array, published_at datetime

Model: Xtra
  Table: xtras
  Attributes: id, title, slug unique, excerpt nullable, description longText nullable, cover nullable,
    cover_alt nullable, position unsignedInteger default 0, is_active boolean default true, timestamps

Model: Partner
  Table: partners
  Attributes: id, name required, url string nullable, logo string nullable, position unsignedInteger default 0, timestamps
```

Factories pour chaque modèle (titres et noms via faker, slug = `Str::slug(title)` + suffixe unique).

### Règle « semaine de cinéma »

- **Rule:** la semaine de programmation va du mercredi 00:00 au mardi 23:59:59 (maquette : « La semaine du
  mercredi 5 au mardi 11 août »). Pour un jour `d` : début = `d` si mercredi, sinon le mercredi précédent ;
  fin = début + 6 jours, fin de journée. Implémentée une seule fois dans `Screening::scopeInCinemaWeek`.
- **Stages:** filtre « Semaine du » du tableau des séances (DatePicker) → scope.
- **Consistency check:** mardi 11/08/2026 20:00 appartient à la semaine commençant le 05/08 ;
  mercredi 12/08 00:00 appartient à la suivante.

### Règle du slug

- **Rule:** à la création, le slug est rempli depuis le titre (`Str::slug`) quand le titre perd le focus ;
  en édition il n'est plus modifié automatiquement. Le champ reste éditable, `required`, `alpha_dash`,
  `unique(ignoreRecord: true)`.
- Imports: `Filament\Schemas\Components\Utilities\Set`
- Config titre : `->live(onBlur: true)->afterStateUpdated(fn (Set $set, ?string $state, string $operation) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null)`

## 3. Resources

Groupes de navigation : **Programmation** (Films 1, Séances 2, Rendez-vous 3, Lieux 4, Personnes 5, Genres 6)
et **Site** (Articles 1, Xtras 2, Partenaires 3). Libellés de modèle en français via
`$modelLabel` / `$pluralModelLabel`.

Docs communes :
- Formulaires https://filamentphp.com/docs/5.x/forms/overview
- FileUpload https://filamentphp.com/docs/5.x/forms/file-upload
- RichEditor https://filamentphp.com/docs/5.x/forms/rich-editor
- Select https://filamentphp.com/docs/5.x/forms/select
- TagsInput https://filamentphp.com/docs/5.x/forms/tags-input
- Repeater/Relations https://filamentphp.com/docs/5.x/resources/managing-relationships
- Tables https://filamentphp.com/docs/5.x/tables/overview
- Filtres https://filamentphp.com/docs/5.x/tables/filters/overview
- Réordonner https://filamentphp.com/docs/5.x/tables/overview#reordering-records

Champs image communs (« cover ») :
```
Field: cover
  Component: Filament\Forms\Components\FileUpload
  Validation: nullable, image, max 5120 Ko
  Config: ->image()->disk('public')->directory('<dossier>')->imageEditor()->maxSize(5120)
Field: cover_alt
  Component: Filament\Forms\Components\TextInput
  Validation: required_with cover, max:255
  Config: ->requiredWith('cover')->maxLength(255)->helperText('Décrivez l'image pour les personnes qui ne la voient pas.')
```
RichEditor commun : `->fileAttachmentsDisk('public')->fileAttachmentsDirectory('<dossier>/contenu')->columnSpanFull()`.

### FilmResource
Location: app/Filament/Resources/Films/FilmResource.php — record title `title`, icône `Heroicon::OutlinedFilm`,
recherche globale sur `title`, `french_title`.

Form (Columns: 2), sections :
- **Section « Film »** (columnSpanFull, 2 colonnes) : `title` (TextInput, required, max:255, règle du slug),
  `french_title` (TextInput, nullable, max:255), `slug` (TextInput, règle du slug), `excerpt` (Textarea,
  rows 3, max:500, columnSpanFull), `description` (RichEditor, dossier `films`).
- **Section « Fiche technique »** (columnSpanFull, 2 colonnes) :
  - `directors` Select `->relationship('directors', 'name')->multiple()->searchable()->preload()->pivotData(['role' => FilmRole::Director->value])->createOptionForm([TextInput::make('name')->required()->maxLength(255)])`
  - `actors` idem avec `FilmRole::Actor`
  - `genres` Select `->relationship('genres', 'name')->multiple()->preload()->createOptionForm([...name unique])`
  - `countries` TagsInput `->suggestions([...pays courants en français])->reorderable()`
  - `duration_minutes` TextInput `->integer()->minValue(1)->maxValue(999)->suffix('min')`, helper « 90 pour 1 h 30 »
  - `production_year` TextInput `->integer()->minValue(1888)->maxValue(now()->year + 2)`
  - `age_rating` Select `->options(AgeRating::class)`
  - `awards` Textarea rows 3, nullable, columnSpanFull
- **Section « Rencontre »** : `director_present` Toggle ; `guests` TextInput max:255, label « En présence de ».
- **Section « Images »** : `cover` (dossier `films/affiches`), `cover_alt`, `photos` FileUpload
  `->image()->multiple()->reorderable()->appendFiles()->disk('public')->directory('films/photos')->maxFiles(20)->maxSize(5120)->columnSpanFull()`.

Table : `cover` ImageColumn (disk public), `title` TextColumn searchable sortable + description `french_title`,
`directors.name` TextColumn `->badge()`, `duration_minutes` TextColumn `->formatStateUsing(formattedDuration)`,
`production_year` sortable, `screenings_count` TextColumn via `->counts('screenings')` label « Séances »,
`updated_at` toggleable hidden. Filtres : `genres` SelectFilter relationship multiple ; `upcoming` Filter
(« Avec séances à venir ») → `whereHas('screenings', starts_at >= now()->startOfDay())`.
Actions : EditAction, DeleteAction ; bulk DeleteBulkAction. Default sort `updated_at desc`.

RelationManager: ScreeningsRelationManager (screenings, titre `starts_at`) — create, edit, delete ;
formulaire = celui de ScreeningResource sans le champ film ; tableau trié `starts_at asc`.

### ScreeningResource (Séances)
Form : `film_id` Select relationship `film`/`title` searchable preload required (masqué dans le relation manager :
`->hidden(fn ($livewire) => $livewire instanceof RelationManager)`) ; `starts_at` DateTimePicker required
`->seconds(false)->minutesStep(5)` ; `venue_id` Select relationship required preload ; `cine_club_id`
Select relationship nullable ; `label` TextInput max:100 helper « Rencontre, Avant-première… ».
Table : `starts_at` dateTime('D d/m/Y H:i') sortable (defaultSort asc), `film.title` searchable, `venue.name`,
`cineClub.name` badge, `label`. Filtres : `upcoming` Filter « À venir » `->default()` (starts_at ≥ début du jour) ;
`week` Filter avec DatePicker `day` → `inCinemaWeek` ; `venue` SelectFilter ; `cine_club` SelectFilter.
Actions : Edit, Delete, ReplicateAction (« Dupliquer », pour ajouter vite une séance du même film).

### CineClubResource (« Rendez-vous ») et XtraResource
Form : name/title + slug + excerpt (Textarea max 500) + description (RichEditor) + cover + cover_alt + `is_active` Toggle.
Table : `->reorderable('position')->defaultSort('position')`, cover, name, `is_active` IconColumn boolean (ToggleColumn).

### ArticleResource
Form : title + slug + excerpt + description + cover + cover_alt + `medias` FileUpload
`->multiple()->reorderable()->appendFiles()->disk('public')->directory('articles/medias')->acceptedFileTypes(['image/*', 'application/pdf'])->maxSize(10240)->maxFiles(20)->downloadable()`
+ `published_at` DateTimePicker nullable (« vide = brouillon »).
Table : cover, title searchable sortable, `published_at` sortable (« Brouillon » si null), defaultSort published_at desc.
Filtre : TernaryFilter `published` (publiés / brouillons).

### Simple resources (modales) : Venue, Person, Genre, Partner
- Venue : name required, address, postal_code max 10, city, website_url url. Table : name, city, `screenings_count`.
  DeleteAction `->hidden(fn (Venue $record) => $record->screenings()->exists())` ; pas de suppression groupée.
- Person : name required max 255. Table : name searchable, `films_count`.
- Genre : name required unique max 100. Table : name, `films_count`.
- Partner : name required, url url, logo FileUpload image dossier `partenaires`. Table reorderable par position.

## 4. Authorization

All authenticated users (rôle unique « administrateur »). Pas de policy. `User::canAccessPanel()` reste tel quel.

## 6. Tests (Pest, `tests/Feature/Filament/Resources/`)

- Chaque ressource : la page liste se charge et affiche ses enregistrements ; création et édition persistent.
- Validation (datasets) : Film `title` required / max 255, `slug` unique et alpha_dash, `production_year`
  min 1888, `cover_alt` requis quand `cover` est rempli ; Screening `film_id`, `venue_id`, `starts_at` requis.
- Slug : à la création, saisir le titre remplit le slug ; en édition, changer le titre ne change pas le slug.
- Rôles : une personne à la fois réalisatrice et actrice d'un film ; la retirer des réalisateurs et enregistrer
  garde la ligne acteur (identités exactes dans `film_person`).
- Semaine de cinéma : séances le mardi 04/08 23:00, le mercredi 05/08 00:00, le mardi 11/08 20:00 et le
  mercredi 12/08 00:00 ; filtrer sur le samedi 08/08 ne montre que les deux du milieu.
- Filtre « À venir » : une séance d'hier est masquée par défaut, celle de demain visible.
- Lieu utilisé : l'action de suppression est masquée ; lieu inutilisé : supprimable.
- Relation manager des séances : affiche les séances du film et pas celles d'un autre ; création rattache au film.
- `formattedDuration` : 90 → « 1 h 30 », 120 → « 2 h », 45 → « 45 min ».
