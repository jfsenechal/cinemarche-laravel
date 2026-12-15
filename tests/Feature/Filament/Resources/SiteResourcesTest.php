<?php

declare(strict_types=1);

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Filament\Resources\Films\FilmResource;
use App\Filament\Resources\Genres\GenreResource;
use App\Filament\Resources\Genres\Pages\ManageGenres;
use App\Filament\Resources\Partners\Pages\ManagePartners;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Resources\People\Pages\ManagePeople;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Resources\Venues\Pages\ManageVenues;
use App\Filament\Resources\Venues\VenueResource;
use App\Models\Article;
use App\Models\Category;
use App\Models\Film;
use App\Models\Genre;
use App\Models\Partner;
use App\Models\Person;
use App\Models\Screening;
use App\Models\Venue;
use Database\Seeders\SiteContentSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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
    'catégories' => [ManageCategories::class, Category::class],
    'lieux' => [ManageVenues::class, Venue::class],
    'personnes' => [ManagePeople::class, Person::class],
    'genres' => [ManageGenres::class, Genre::class],
    'partenaires' => [ManagePartners::class, Partner::class],
]);

it('creates an article in a category', function () {
    $category = Category::query()->where('slug', Category::XTRAS)->sole();

    livewire(CreateArticle::class)
        ->fillForm(['title' => 'Stages d’été', 'category_id' => $category->id])
        ->assertSchemaStateSet(['slug' => 'stages-dete'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Article::query()->inCategory(Category::XTRAS)->sole()->title)->toBe('Stages d’été')
        ->and(Article::query()->inCategory(Category::RENDEZ_VOUS)->exists())->toBeFalse();
});

it('filters articles by category', function () {
    [$first, $second] = Category::factory()->count(2)->create();
    $own = Article::factory()->for($first)->create();
    $other = Article::factory()->for($second)->create();

    livewire(ListArticles::class)
        ->loadTable()
        ->filterTable('category', $first->id)
        ->assertCanSeeTableRecords([$own])
        ->assertCanNotSeeTableRecords([$other]);
});

it('lists articles by position, then newest first', function () {
    $last = Article::factory()->create(['position' => 2]);
    $older = Article::factory()->create(['position' => 1, 'published_at' => now()->subDay()]);
    $newer = Article::factory()->create(['position' => 1]);

    livewire(ListArticles::class)
        ->loadTable()
        ->assertCanSeeTableRecords([$newer, $older, $last], inOrder: true);
});

it('only offers to delete unused categories that the site does not rely on', function () {
    $builtIn = Category::query()->where('slug', Category::RENDEZ_VOUS)->sole();
    $withArticle = Category::factory()->has(Article::factory())->create();
    $withFilm = Category::factory()->has(Film::factory())->create();
    $unused = Category::factory()->create();

    livewire(ManageCategories::class)
        ->loadTable()
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($builtIn))
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($withArticle))
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($withFilm))
        ->callAction(TestAction::make(DeleteAction::class)->table($unused));

    assertModelMissing($unused);
});

it('renames a built-in category without changing its slug', function () {
    $category = Category::query()->where('slug', Category::XTRAS)->sole();

    livewire(ManageCategories::class)
        ->loadTable()
        ->callAction(TestAction::make(EditAction::class)->table($category), data: [
            'name' => 'Les Xtras',
            'slug' => 'autre-chose',
        ])
        ->assertHasNoFormErrors();

    expect($category->refresh())->name->toBe('Les Xtras')->slug->toBe(Category::XTRAS);
});

it('seeds the site content once', function () {
    $this->seed(SiteContentSeeder::class);
    $this->seed(SiteContentSeeder::class);

    expect(Article::query()->inCategory(Category::RENDEZ_VOUS)->orderBy('position')->pluck('title')->all())
        ->toBe(['CinéAnimés', 'CinéSéniors', 'Midis-docus', 'Ciné-débats', 'CinéScolaires', 'CinéXtra'])
        ->and(Article::query()->inCategory(Category::XTRAS)->count())->toBe(2)
        ->and(Article::query()->whereNull('published_at')->exists())->toBeFalse();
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
    'articles' => [ArticleResource::class, Article::class, ['index', 'create', 'edit']],
    'catégories' => [CategoryResource::class, Category::class, ['index']],
    'lieux' => [VenueResource::class, Venue::class, ['index']],
    'personnes' => [PersonResource::class, Person::class, ['index']],
    'genres' => [GenreResource::class, Genre::class, ['index']],
    'partenaires' => [PartnerResource::class, Partner::class, ['index']],
]);
