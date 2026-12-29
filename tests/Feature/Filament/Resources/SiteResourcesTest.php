<?php

declare(strict_types=1);

use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\Articles\Pages\ViewArticle;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Filament\Resources\Films\FilmResource;
use App\Filament\Resources\Films\Pages\EditFilm;
use App\Filament\Resources\Films\Pages\ViewFilm;
use App\Filament\Resources\Genres\GenreResource;
use App\Filament\Resources\Genres\Pages\ManageGenres;
use App\Filament\Resources\Partners\Pages\ManagePartners;
use App\Filament\Resources\Partners\PartnerResource;
use App\Filament\Resources\People\Pages\ManagePeople;
use App\Filament\Resources\People\PersonResource;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Venues\Pages\ManageVenues;
use App\Filament\Resources\Venues\VenueResource;
use App\Models\Article;
use App\Models\Category;
use App\Models\Film;
use App\Models\Genre;
use App\Models\Partner;
use App\Models\Person;
use App\Models\Screening;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\SiteContentSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Actions\ViewAction;
use Illuminate\Support\Facades\Storage;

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
    $older = Article::factory()->create(['position' => 1, 'created_at' => now()->subDay()]);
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
        ])
        ->assertHasNoFormErrors();

    expect($category->refresh())->name->toBe('Les Xtras')->slug->toBe(Category::XTRAS);
});

it('creates categories with the same name under distinct slugs', function () {
    foreach (range(1, 2) as $ignored) {
        livewire(ManageCategories::class)
            ->callAction(CreateAction::class, data: ['name' => 'Ateliers'])
            ->assertHasNoFormErrors();
    }

    expect(Category::query()->where('name', 'Ateliers')->orderBy('id')->pluck('slug')->all())
        ->toBe(['ateliers', 'ateliers-2']);
});

it('seeds the site content once', function () {
    Storage::fake('public');

    $this->seed(SiteContentSeeder::class);
    $this->seed(SiteContentSeeder::class);

    expect(Article::query()->inCategory(Category::RENDEZ_VOUS)->orderBy('position')->pluck('title')->all())
        ->toBe(['CinéAnimés', 'CinéSéniors', 'Midis-docus', 'Ciné-débats', 'CinéScolaires', 'CinéXtra'])
        ->and(Article::query()->inCategory(Category::XTRAS)->count())->toBe(2);

    Article::query()->each(function (Article $article): void {
        expect($article->cover_alt)->not->toBeEmpty();
        Storage::disk('public')->assertExists($article->cover);
    });
});

it('keeps the cover an article already has when seeding again', function () {
    Storage::fake('public');
    $this->seed(SiteContentSeeder::class);
    $article = Article::query()->where('slug', 'cineanimes')->sole();
    $article->update(['cover' => 'articles/couvertures/photo-choisie.jpg', 'cover_alt' => 'Photo choisie']);

    $this->seed(SiteContentSeeder::class);

    expect($article->fresh())
        ->cover->toBe('articles/couvertures/photo-choisie.jpg')
        ->cover_alt->toBe('Photo choisie');
});

it('restores a missing seeded cover file when seeding again', function () {
    Storage::fake('public');
    $this->seed(SiteContentSeeder::class);
    $article = Article::query()->where('slug', 'cineanimes')->sole();
    $article->update(['cover_alt' => 'Texte revu']);
    Storage::disk('public')->delete($article->cover);

    $this->seed(SiteContentSeeder::class);

    Storage::disk('public')->assertExists('articles/couvertures/cineanimes.jpg');
    expect($article->fresh())
        ->cover->toBe('articles/couvertures/cineanimes.jpg')
        ->cover_alt->toBe('Texte revu');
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

it('offers deletion on the view page, not on the edit page', function (string $editPage, string $viewPage, string $model) {
    $record = $model::factory()->create();

    livewire($editPage, ['record' => $record->getRouteKey()])
        ->assertActionVisible(ViewAction::class)
        ->assertActionDoesNotExist(DeleteAction::class);

    livewire($viewPage, ['record' => $record->getRouteKey()])
        ->assertActionVisible(EditAction::class)
        ->callAction(DeleteAction::class)
        ->assertRedirect();

    assertModelMissing($record);
})->with([
    'articles' => [EditArticle::class, ViewArticle::class, Article::class],
    'films' => [EditFilm::class, ViewFilm::class, Film::class],
    'utilisateurs' => [EditUser::class, ViewUser::class, User::class],
]);

it('links a film to its public page from its view page only', function () {
    $film = Film::factory()->create();

    livewire(EditFilm::class, ['record' => $film->getRouteKey()])
        ->assertActionDoesNotExist('viewOnSite');

    livewire(ViewFilm::class, ['record' => $film->getRouteKey()])
        ->assertActionVisible('viewOnSite')
        ->assertActionHasUrl('viewOnSite', route('films.show', $film))
        ->assertActionShouldOpenUrlInNewTab('viewOnSite');
});

it('links an article to its public page only when it has one', function (?string $categorySlug, ?string $routeName) {
    $article = Article::factory()->create([
        'category_id' => Category::query()->where('slug', $categorySlug)->value('id'),
    ]);

    $page = livewire(ViewArticle::class, ['record' => $article->getRouteKey()]);

    if ($routeName === null) {
        $page->assertActionHidden('viewOnSite');
    } else {
        $page->assertActionHasUrl('viewOnSite', route($routeName, $article->slug));
    }
})->with([
    'ciné-club' => [Category::RENDEZ_VOUS, 'cine-clubs.show'],
    'Xtra' => [Category::XTRAS, 'xtras.show'],
    'sans rubrique' => [null, null],
]);
