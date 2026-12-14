<?php

declare(strict_types=1);

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\CineClubs\CineClubResource;
use App\Filament\Resources\CineClubs\Pages\CreateCineClub;
use App\Filament\Resources\CineClubs\Pages\ListCineClubs;
use App\Filament\Resources\Films\FilmResource;
use App\Filament\Resources\Genres\GenreResource;
use App\Filament\Resources\Genres\Pages\ManageGenres;
use App\Filament\Resources\Partners\Pages\ManagePartners;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Resources\People\Pages\ManagePeople;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Resources\Screenings\ScreeningResource;
use App\Filament\Resources\Venues\Pages\ManageVenues;
use App\Filament\Resources\Venues\VenueResource;
use App\Filament\Resources\Xtras\Pages\CreateXtra;
use App\Filament\Resources\Xtras\Pages\ListXtras;
use App\Filament\Resources\Xtras\XtraResource;
use App\Models\Article;
use App\Models\CineClub;
use App\Models\Film;
use App\Models\Genre;
use App\Models\Partner;
use App\Models\Person;
use App\Models\Screening;
use App\Models\Venue;
use App\Models\Xtra;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertModelMissing;
use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

it('lists the records of each resource', function (string $page, string $model) {
    $records = $model::factory()->count(2)->create();

    livewire($page)
        ->loadTable()
        ->assertOk()
        ->assertCanSeeTableRecords($records);
})->with([
    'articles' => [ListArticles::class, Article::class],
    'ciné-clubs' => [ListCineClubs::class, CineClub::class],
    'xtras' => [ListXtras::class, Xtra::class],
    'lieux' => [ManageVenues::class, Venue::class],
    'personnes' => [ManagePeople::class, Person::class],
    'genres' => [ManageGenres::class, Genre::class],
    'partenaires' => [ManagePartners::class, Partner::class],
]);

it('creates a ciné-club and fills its slug from the name', function () {
    livewire(CreateCineClub::class)
        ->fillForm(['name' => 'CinéAnimés', 'excerpt' => 'Le ciné-club des enfants.'])
        ->assertSchemaStateSet(['slug' => 'cineanimes'])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('cine_clubs', ['name' => 'CinéAnimés', 'slug' => 'cineanimes', 'is_active' => true]);
});

it('creates an Xtra', function () {
    livewire(CreateXtra::class)
        ->fillForm(['title' => 'Stages d’été'])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('xtras', ['title' => 'Stages d’été', 'slug' => 'stages-dete']);
});

it('creates a draft article', function () {
    livewire(CreateArticle::class)
        ->fillForm(['title' => 'Programme de la rentrée', 'published_at' => null])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('articles', ['slug' => 'programme-de-la-rentree', 'published_at' => null]);
});

it('filters articles by publication', function () {
    $published = Article::factory()->create();
    $draft = Article::factory()->create(['published_at' => null]);

    livewire(ListArticles::class)
        ->loadTable()
        ->filterTable('published', true)
        ->assertCanSeeTableRecords([$published])
        ->assertCanNotSeeTableRecords([$draft])
        ->filterTable('published', false)
        ->assertCanSeeTableRecords([$draft])
        ->assertCanNotSeeTableRecords([$published]);
});

it('creates a venue', function () {
    livewire(ManageVenues::class)
        ->loadTable()
        ->callAction(CreateAction::class, data: [
            'name' => 'Tiroir des Saveurs',
            'city' => 'Marche-en-Famenne',
        ])
        ->assertHasNoFormErrors();

    assertDatabaseHas('venues', ['name' => 'Tiroir des Saveurs']);
});

it('only offers to delete venues without screenings', function () {
    $used = Venue::factory()->create();
    Screening::factory()->for($used)->create();
    $unused = Venue::factory()->create();

    livewire(ManageVenues::class)
        ->loadTable()
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($used))
        ->assertActionVisible(TestAction::make(DeleteAction::class)->table($unused))
        ->callAction(TestAction::make(DeleteAction::class)->table($unused));

    assertModelMissing($unused);
});

it('rejects a duplicate genre', function () {
    Genre::factory()->create(['name' => 'Documentaire']);

    livewire(ManageGenres::class)
        ->callAction(CreateAction::class, data: ['name' => 'Documentaire'])
        ->assertHasFormErrors(['name' => 'unique']);
});

it('renders every admin page', function (string $resource, string $model, array $pages) {
    $record = $model::factory()->create();

    foreach ($pages as $page) {
        get($resource::getUrl($page, $page === 'edit' ? ['record' => $record] : []))->assertOk();
    }
})->with([
    'films' => [FilmResource::class, Film::class, ['index', 'create', 'edit']],
    'séances' => [ScreeningResource::class, Screening::class, ['index', 'create', 'edit']],
    'ciné-clubs' => [CineClubResource::class, CineClub::class, ['index', 'create', 'edit']],
    'articles' => [ArticleResource::class, Article::class, ['index', 'create', 'edit']],
    'xtras' => [XtraResource::class, Xtra::class, ['index', 'create', 'edit']],
    'lieux' => [VenueResource::class, Venue::class, ['index']],
    'personnes' => [PersonResource::class, Person::class, ['index']],
    'genres' => [GenreResource::class, Genre::class, ['index']],
    'partenaires' => [PartnerResource::class, Partner::class, ['index']],
]);
