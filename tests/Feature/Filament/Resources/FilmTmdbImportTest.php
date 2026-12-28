<?php

declare(strict_types=1);

use App\Filament\Resources\Films\Pages\CreateFilm;
use App\Models\Genre;
use App\Models\Person;
use App\Services\TmdbService;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    config(['tmdb.token' => 'test-token']);
    Http::preventStrayRequests();
    Storage::fake('public');
});

function tmdbMovie(): array
{
    return [
        'id' => 1891,
        'title' => 'L’Empire contre-attaque',
        'original_title' => 'The Empire Strikes Back',
        'overview' => "Premier paragraphe.\n\nSecond paragraphe & suite.",
        'release_date' => '1980-05-20',
        'runtime' => 124,
        'genres' => [['id' => 12, 'name' => 'Aventure'], ['id' => 878, 'name' => 'Science-Fiction']],
        'production_countries' => [['iso_3166_1' => 'US', 'name' => 'United States of America']],
        'poster_path' => '/poster.jpg',
        'credits' => [
            'cast' => [
                ['name' => 'Carrie Fisher', 'order' => 1],
                ['name' => 'Mark Hamill', 'order' => 0],
            ],
            'crew' => [
                ['name' => 'Irvin Kershner', 'job' => 'Director'],
                ['name' => 'John Williams', 'job' => 'Original Music Composer'],
            ],
        ],
        'images' => ['backdrops' => [['file_path' => '/backdrop.jpg']]],
    ];
}

it('fills the film form from a TMDB movie', function () {
    $existingGenre = Genre::factory()->create(['name' => 'Aventure']);

    Http::fake([
        'api.themoviedb.org/3/movie/1891*' => Http::response(tmdbMovie()),
        'image.tmdb.org/t/p/w780/poster.jpg' => Http::response('poster-bytes'),
        'image.tmdb.org/t/p/w1280/backdrop.jpg' => Http::response('backdrop-bytes'),
    ]);

    $page = livewire(CreateFilm::class)
        ->callAction(TestAction::make('importFromTmdb')->schemaComponent('film'), ['tmdb_id' => 1891])
        ->assertHasNoFormErrors()
        ->assertNotified('Formulaire pré-rempli');

    $kershner = Person::query()->where('name', 'Irvin Kershner')->sole();
    $actorIds = Person::query()->whereIn('name', ['Mark Hamill', 'Carrie Fisher'])->pluck('id', 'name');
    $scienceFiction = Genre::query()->where('name', 'Science-Fiction')->sole();

    $page->assertSchemaStateSet([
        'title' => 'The Empire Strikes Back',
        'french_title' => 'L’Empire contre-attaque',
        'directors' => [$kershner->id],
        'actors' => [$actorIds['Mark Hamill'], $actorIds['Carrie Fisher']],
        'genres' => [$existingGenre->id, $scienceFiction->id],
        'countries' => ['États-Unis'],
        'duration_minutes' => 124,
        'production_year' => 1980,
    ]);

    expect(Person::query()->where('name', 'John Williams')->exists())->toBeFalse()
        ->and(Genre::query()->count())->toBe(2)
        ->and(Storage::disk('public')->files(TmdbService::POSTER_DIRECTORY))->toHaveCount(1)
        ->and(Storage::disk('public')->files(TmdbService::PHOTO_DIRECTORY))->toHaveCount(1);

    $data = $page->get('data');

    expect(array_values($data['cover']))->toBe(Storage::disk('public')->files(TmdbService::POSTER_DIRECTORY))
        ->and(collect($data['photos'])->pluck('description')->all())->toBe([null]);
});

it('reuses people already in the database', function () {
    $kershner = Person::factory()->create(['name' => 'Irvin Kershner']);

    Http::fake([
        'api.themoviedb.org/3/movie/1891*' => Http::response(tmdbMovie()),
        'image.tmdb.org/*' => Http::response('image-bytes'),
    ]);

    livewire(CreateFilm::class)
        ->callAction(TestAction::make('importFromTmdb')->schemaComponent('film'), ['tmdb_id' => 1891])
        ->assertSchemaStateSet(['directors' => [$kershner->id]]);

    expect(Person::query()->where('name', 'Irvin Kershner')->count())->toBe(1);
});

it('leaves the form untouched when TMDB fails', function () {
    Http::fake([
        'api.themoviedb.org/3/movie/1891?*append_to_response*' => Http::response(status: 503),
        'api.themoviedb.org/3/movie/1891*' => Http::response(tmdbMovie()),
    ]);

    livewire(CreateFilm::class)
        ->fillForm(['title' => 'Mon film'])
        ->callAction(TestAction::make('importFromTmdb')->schemaComponent('film'), ['tmdb_id' => 1891])
        ->assertNotified('The Movie Database ne répond pas')
        ->assertSet('data.title', 'Mon film');
});

it('hides the import when no TMDB token is configured', function () {
    config(['tmdb.token' => null]);

    livewire(CreateFilm::class)
        ->assertActionDoesNotExist(TestAction::make('importFromTmdb')->schemaComponent('film'));
});

it('searches TMDB movies by title', function () {
    Http::fake([
        'api.themoviedb.org/3/search/movie*' => Http::response(['results' => [
            ['id' => 1891, 'title' => 'L’Empire contre-attaque', 'original_title' => 'The Empire Strikes Back', 'release_date' => '1980-05-20'],
            ['id' => 42, 'title' => 'Sans date', 'original_title' => 'Sans date', 'release_date' => ''],
        ]]),
    ]);

    expect(resolve(TmdbService::class)->search('empire'))->toBe([
        1891 => 'L’Empire contre-attaque / The Empire Strikes Back (1980)',
        42 => 'Sans date',
    ]);

    Http::assertSent(fn ($request): bool => str_contains($request->url(), 'query=empire')
        && str_contains($request->url(), 'language=fr-FR')
        && $request->hasHeader('Authorization', 'Bearer test-token'));
});
