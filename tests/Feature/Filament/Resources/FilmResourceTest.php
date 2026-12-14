<?php

declare(strict_types=1);

use App\Enums\AgeRating;
use App\Enums\FilmRole;
use App\Filament\Resources\Films\Pages\CreateFilm;
use App\Filament\Resources\Films\Pages\EditFilm;
use App\Filament\Resources\Films\Pages\ListFilms;
use App\Filament\Resources\Films\RelationManagers\ScreeningsRelationManager;
use App\Models\Film;
use App\Models\Genre;
use App\Models\Person;
use App\Models\Screening;
use App\Models\Venue;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Livewire\livewire;

it('lists films', function () {
    $films = Film::factory()->count(3)->create();

    livewire(ListFilms::class)
        ->loadTable()
        ->assertOk()
        ->assertCanSeeTableRecords($films);
});

it('creates a film with its people, genres and details', function () {
    $director = Person::factory()->create();
    $actor = Person::factory()->create();
    $genre = Genre::factory()->create();

    livewire(CreateFilm::class)
        ->fillForm([
            'title' => 'Sainte-Marie-aux-Mines',
            'french_title' => 'Sainte-Marie-aux-Mines',
            'slug' => 'sainte-marie-aux-mines',
            'excerpt' => 'Comédie policière belge.',
            'directors' => [$director->id],
            'actors' => [$actor->id],
            'genres' => [$genre->id],
            'countries' => ['Belgique', 'France'],
            'duration_minutes' => 95,
            'production_year' => 2025,
            'age_rating' => AgeRating::Twelve->value,
            'director_present' => true,
            'guests' => 'L’équipe du film',
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified()
        ->assertRedirect();

    $film = Film::query()->sole();

    expect($film)
        ->slug->toBe('sainte-marie-aux-mines')
        ->countries->toBe(['Belgique', 'France'])
        ->age_rating->toBe(AgeRating::Twelve)
        ->director_present->toBeTrue()
        ->and($film->directors->pluck('id')->all())->toBe([$director->id])
        ->and($film->actors->pluck('id')->all())->toBe([$actor->id])
        ->and($film->genres->pluck('id')->all())->toBe([$genre->id]);

    assertDatabaseHas('film_person', ['film_id' => $film->id, 'person_id' => $director->id, 'role' => 'director']);
    assertDatabaseHas('film_person', ['film_id' => $film->id, 'person_id' => $actor->id, 'role' => 'actor']);
});

it('fills the slug from the title on create', function () {
    livewire(CreateFilm::class)
        ->fillForm(['title' => 'Les Parfait(s) : Arnaques en famille'])
        ->assertSchemaStateSet(['slug' => 'les-parfaits-arnaques-en-famille']);
});

it('keeps the slug when the title changes on edit', function () {
    $film = Film::factory()->create(['title' => 'Soulèvements', 'slug' => 'soulevements']);

    livewire(EditFilm::class, ['record' => $film->getRouteKey()])
        ->fillForm(['title' => 'Soulèvements (version longue)'])
        ->assertSchemaStateSet(['slug' => 'soulevements'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($film->refresh())
        ->title->toBe('Soulèvements (version longue)')
        ->slug->toBe('soulevements');
});

it('removes a director without touching the same person’s actor role', function () {
    $film = Film::factory()->create();
    $person = Person::factory()->create();
    $otherDirector = Person::factory()->create();
    $film->directors()->attach([$person->id, $otherDirector->id], ['role' => FilmRole::Director->value]);
    $film->actors()->attach($person->id, ['role' => FilmRole::Actor->value]);

    livewire(EditFilm::class, ['record' => $film->getRouteKey()])
        ->assertSchemaStateSet([
            'directors' => [$person->id, $otherDirector->id],
            'actors' => [$person->id],
        ])
        ->fillForm(['directors' => [$otherDirector->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseMissing('film_person', ['film_id' => $film->id, 'person_id' => $person->id, 'role' => 'director']);
    assertDatabaseHas('film_person', ['film_id' => $film->id, 'person_id' => $person->id, 'role' => 'actor']);
    assertDatabaseHas('film_person', ['film_id' => $film->id, 'person_id' => $otherDirector->id, 'role' => 'director']);
});

it('requires an alt text when a poster is uploaded', function () {
    Storage::fake('public');

    livewire(CreateFilm::class)
        ->fillForm([
            'title' => 'Orwell : 2 + 2 = 5',
            'slug' => 'orwell-2-2-5',
            'cover' => UploadedFile::fake()->image('orwell.jpg'),
            'cover_alt' => null,
        ])
        ->call('create')
        ->assertHasFormErrors(['cover_alt' => 'required_with']);
});

it('validates the film form', function (array $data, array $errors) {
    Film::factory()->create(['slug' => 'deja-pris']);

    livewire(CreateFilm::class)
        ->fillForm([
            'title' => 'Un film',
            'slug' => 'un-film',
            ...$data,
        ])
        ->call('create')
        ->assertHasFormErrors($errors)
        ->assertNotNotified()
        ->assertNoRedirect();
})->with([
    '`title` is required' => [['title' => null], ['title' => 'required']],
    '`title` is max 255 characters' => [['title' => Str::random(256)], ['title' => 'max']],
    '`slug` is unique' => [['slug' => 'deja-pris'], ['slug' => 'unique']],
    '`slug` is alpha_dash' => [['slug' => 'pas un slug'], ['slug' => 'alpha_dash']],
    '`production_year` is at least 1888' => [['production_year' => 1887], ['production_year' => 'min']],
    '`duration_minutes` is at least 1' => [['duration_minutes' => 0], ['duration_minutes' => 'min']],
]);

it('shows only the film’s screenings in its relation manager', function () {
    $film = Film::factory()->create();
    $own = Screening::factory()->for($film)->count(2)->create();
    $other = Screening::factory()->create();

    livewire(ScreeningsRelationManager::class, [
        'ownerRecord' => $film,
        'pageClass' => EditFilm::class,
    ])
        ->loadTable()
        ->assertOk()
        ->assertCanSeeTableRecords($own)
        ->assertCanNotSeeTableRecords([$other]);
});

it('creates a screening for the film from its relation manager', function () {
    $film = Film::factory()->create();
    $venue = Venue::factory()->create();

    livewire(ScreeningsRelationManager::class, [
        'ownerRecord' => $film,
        'pageClass' => EditFilm::class,
    ])
        ->loadTable()
        ->callAction(TestAction::make(CreateAction::class)->table(), data: [
            'starts_at' => '2026-08-05 20:00:00',
            'venue_id' => $venue->id,
            'label' => 'Rencontre',
        ])
        ->assertHasNoFormErrors();

    assertDatabaseHas('screenings', [
        'film_id' => $film->id,
        'venue_id' => $venue->id,
        'label' => 'Rencontre',
    ]);
});

it('formats durations', function (?int $minutes, ?string $expected) {
    expect(Film::formatDuration($minutes))->toBe($expected);
})->with([
    [90, '1 h 30'],
    [120, '2 h'],
    [125, '2 h 05'],
    [45, '45 min'],
    [null, null],
]);
