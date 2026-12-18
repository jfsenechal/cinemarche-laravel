<?php

declare(strict_types=1);

use App\Enums\AgeRating;
use App\Enums\FilmRole;
use App\Filament\Resources\Films\Pages\CreateFilm;
use App\Filament\Resources\Films\Pages\EditFilm;
use App\Filament\Resources\Films\Pages\ListFilms;
use App\Models\Article;
use App\Models\Category;
use App\Models\Film;
use App\Models\Genre;
use App\Models\Person;
use App\Models\Screening;
use App\Models\Venue;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\travelTo;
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

it('generates a unique slug from the title', function (string $title, array $slugs) {
    foreach ($slugs as $slug) {
        livewire(CreateFilm::class)
            ->assertFormFieldDoesNotExist('slug')
            ->fillForm(['title' => $title])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    expect(Film::query()->orderBy('id')->pluck('slug')->all())->toBe($slugs);
})->with([
    'same title' => ['Les Parfait(s) : Arnaques', ['les-parfaits-arnaques', 'les-parfaits-arnaques-2', 'les-parfaits-arnaques-3']],
    'title without letters or digits' => ['???', ['film', 'film-2']],
    'longest title' => [str_repeat('a', 255), [str_repeat('a', 240), str_repeat('a', 240).'-2']],
]);

it('keeps the slug when the title changes on edit', function () {
    $film = Film::factory()->create(['title' => 'Soulèvements', 'slug' => 'soulevements']);

    livewire(EditFilm::class, ['record' => $film->getRouteKey()])
        ->fillForm(['title' => 'Soulèvements (version longue)'])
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
            'cover' => UploadedFile::fake()->image('orwell.jpg'),
            'cover_alt' => null,
        ])
        ->call('create')
        ->assertHasFormErrors(['cover_alt' => 'required_with']);
});

it('validates the film form', function (array $data, array $errors) {
    livewire(CreateFilm::class)
        ->fillForm([
            'title' => 'Un film',
            ...$data,
        ])
        ->call('create')
        ->assertHasFormErrors($errors)
        ->assertNotNotified()
        ->assertNoRedirect();
})->with([
    '`title` is required' => [['title' => null], ['title' => 'required']],
    '`title` is max 255 characters' => [['title' => Str::random(256)], ['title' => 'max']],
    '`production_year` is at least 1888' => [['production_year' => 1887], ['production_year' => 'min']],
    '`duration_minutes` is at least 1' => [['duration_minutes' => 0], ['duration_minutes' => 'min']],
]);

it('creates a film with its screenings and category', function () {
    $undoRepeaterFake = Repeater::fake();
    $venue = Venue::factory()->create();
    $category = Category::query()->where('slug', Category::UPCOMING)->sole();

    livewire(CreateFilm::class)
        ->fillForm([
            'title' => 'Soulèvements',
            'category_id' => $category->id,
            'screenings' => [
                ['starts_at' => '2026-08-05 14:00:00', 'venue_id' => $venue->id],
                ['starts_at' => '2026-08-07 20:00:00', 'venue_id' => $venue->id, 'label' => 'Rencontre'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $undoRepeaterFake();

    $film = Film::query()->inCategory(Category::UPCOMING)->sole();

    expect($film->screenings()->count())->toBe(2);
    assertDatabaseHas('screenings', ['film_id' => $film->id, 'starts_at' => '2026-08-05 14:00:00']);
    assertDatabaseHas('screenings', ['film_id' => $film->id, 'starts_at' => '2026-08-07 20:00:00', 'label' => 'Rencontre']);
});

it('updates and removes the film’s screenings without touching other films', function () {
    $film = Film::factory()->create();
    $kept = Screening::factory()->for($film)->create(['starts_at' => '2026-08-05 14:00:00']);
    $removed = Screening::factory()->for($film)->create(['starts_at' => '2026-08-06 14:00:00']);
    $other = Screening::factory()->create();

    livewire(EditFilm::class, ['record' => $film->getRouteKey()])
        ->set('data.screenings.record-'.$kept->id.'.label', 'Avant-première')
        ->callAction(TestAction::make('delete')->schemaComponent('screenings')->arguments(['item' => 'record-'.$removed->id]))
        ->call('save')
        ->assertHasNoFormErrors();

    expect($film->screenings()->pluck('label', 'id')->all())->toBe([$kept->id => 'Avant-première'])
        ->and($other->fresh())->not->toBeNull();
});

it('links a film to a ciné-club', function () {
    $cineClub = Article::factory()->create([
        'category_id' => Category::query()->where('slug', Category::RENDEZ_VOUS)->value('id'),
    ]);

    livewire(CreateFilm::class)
        ->fillForm(['title' => 'Soulèvements', 'cine_club_id' => $cineClub->id])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Film::query()->sole()->cineClub->is($cineClub))->toBeTrue();
});

it('rejects an article that is not a ciné-club', function () {
    $xtra = Article::factory()->create([
        'category_id' => Category::query()->where('slug', Category::XTRAS)->value('id'),
    ]);

    livewire(CreateFilm::class)
        ->fillForm(['title' => 'Soulèvements', 'cine_club_id' => $xtra->id])
        ->call('create')
        ->assertHasFormErrors(['cine_club_id']);
});

it('keeps a film’s ciné-club when the article has changed category', function () {
    $article = Article::factory()->create([
        'category_id' => Category::query()->where('slug', Category::XTRAS)->value('id'),
    ]);
    $film = Film::factory()->create(['cine_club_id' => $article->id]);

    livewire(EditFilm::class, ['record' => $film->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($film->refresh()->cine_club_id)->toBe($article->id);
});

it('keeps the film when its ciné-club is deleted', function () {
    $article = Article::factory()->create();
    $film = Film::factory()->create(['cine_club_id' => $article->id]);

    $article->delete();

    expect($film->refresh()->cine_club_id)->toBeNull();
});

it('requires a date and a venue for each screening', function (string $field) {
    $undoRepeaterFake = Repeater::fake();

    livewire(CreateFilm::class)
        ->fillForm([
            'title' => 'Un film',
            'screenings' => [[
                'starts_at' => '2026-08-05 14:00:00',
                'venue_id' => Venue::factory()->create()->id,
                $field => null,
            ]],
        ])
        ->call('create')
        ->assertHasFormErrors(['screenings.0.'.$field => 'required']);

    $undoRepeaterFake();
})->with(['starts_at', 'venue_id']);

it('shows and filters films by ciné-club', function () {
    [$cineClub, $otherCineClub] = Article::factory()->count(2)->create([
        'category_id' => Category::query()->where('slug', Category::RENDEZ_VOUS)->value('id'),
    ]);
    $film = Film::factory()->create(['cine_club_id' => $cineClub->id]);
    $otherFilm = Film::factory()->create(['cine_club_id' => $otherCineClub->id]);
    $filmWithoutCineClub = Film::factory()->create();

    livewire(ListFilms::class)
        ->loadTable()
        ->assertTableColumnStateSet('cineClub.title', $cineClub->title, $film)
        ->filterTable('cineClub', $cineClub->id)
        ->assertCanSeeTableRecords([$film])
        ->assertCanNotSeeTableRecords([$otherFilm, $filmWithoutCineClub]);
});

it('filters films showing in a cinema week, from Wednesday to Tuesday', function () {
    travelTo('2026-08-01 10:00:00');

    [$tuesdayBefore, $wednesdayStart, $tuesdayEnd, $nextWednesday] = array_map(
        fn (string $startsAt): Film => Film::factory()
            ->has(Screening::factory()->state(['starts_at' => $startsAt]))
            ->create(),
        ['2026-08-04 23:00:00', '2026-08-05 00:00:00', '2026-08-11 20:00:00', '2026-08-12 00:00:00'],
    );

    livewire(ListFilms::class)
        ->loadTable()
        ->filterTable('week', ['day' => '2026-08-08'])
        ->assertCanSeeTableRecords([$wednesdayStart, $tuesdayEnd])
        ->assertCanNotSeeTableRecords([$tuesdayBefore, $nextWednesday]);
});

it('treats a Wednesday as the first day of its own week', function () {
    [$start, $end] = Screening::cinemaWeekBounds(new DateTimeImmutable('2026-08-12 15:00:00'));

    expect($start->toDateTimeString())->toBe('2026-08-12 00:00:00')
        ->and($end->toDateTimeString())->toBe('2026-08-18 23:59:59');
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
