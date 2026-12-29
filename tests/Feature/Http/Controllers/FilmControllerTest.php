<?php

declare(strict_types=1);

use App\Enums\AgeRating;
use App\Enums\FilmRole;
use App\Filament\Resources\Films\FilmResource;
use App\Models\Film;
use App\Models\Person;
use App\Models\Screening;
use App\Models\Venue;

use function Pest\Laravel\get;
use function Pest\Laravel\travelTo;

it('shows the film under its French title, with its credits', function () {
    $film = Film::factory()->create([
        'title' => 'The Brutalist',
        'french_title' => 'Le Brutaliste',
        'production_year' => 2024,
        'duration_minutes' => 215,
        'countries' => ['États-Unis', 'Royaume-Uni'],
        'age_rating' => AgeRating::Twelve,
    ]);
    $film->directors()->attach(Person::factory()->create(['name' => 'Brady Corbet']), ['role' => FilmRole::Director->value]);

    get(route('films.show', $film))
        ->assertOk()
        ->assertSee('<title>Le Brutaliste — Cinémarche asbl</title>', false)
        ->assertSeeText('Titre original : The Brutalist')
        ->assertSeeText('Brady Corbet · 2024 · 3 h 35')
        ->assertSeeText('États-Unis, Royaume-Uni')
        ->assertSeeText('12 ans et plus');
});

it('lists only the screenings from today onwards, in order', function () {
    travelTo('2026-08-08 10:00:00');
    $film = Film::factory()->create();
    $venue = Venue::factory()->create(['name' => 'Tiroir des Saveurs']);
    Screening::factory()->for($film)->for($venue)->count(3)->sequence(
        ['starts_at' => '2026-08-11 12:30:00', 'label' => 'Midi-doc'],
        ['starts_at' => '2026-08-08 20:00:00'],
        ['starts_at' => '2026-08-07 20:00:00'],
    )->create();

    get(route('films.show', $film))
        ->assertOk()
        ->assertSeeInOrder(['Samedi', '08/08', '20h00', 'Tiroir des Saveurs', 'Mardi', '11/08', '12h30', 'Midi-doc'])
        ->assertDontSeeText('07/08');
});

it('says when the film has no screening to come', function () {
    get(route('films.show', Film::factory()->create()))
        ->assertOk()
        ->assertSeeText('Pas de séance programmée pour le moment.');
});

it('announces who will be there for the encounter', function () {
    $film = Film::factory()->create(['director_present' => true, 'guests' => 'l’équipe du Cinéma de Saint-Gilles']);
    $film->directors()->attach(Person::factory()->count(2)->sequence(['name' => 'Ana Ribeiro'], ['name' => 'Jules Lenoir'])->create(), ['role' => FilmRole::Director->value]);

    get(route('films.show', $film))
        ->assertOk()
        ->assertSeeText('Rencontre')
        ->assertSeeText('En présence de Ana Ribeiro et Jules Lenoir')
        ->assertSeeText('Avec l’équipe du Cinéma de Saint-Gilles');
});

it('strips scripts from the description', function () {
    $film = Film::factory()->create(['description' => '<p>Un film choral.</p><script>alert("x")</script>']);

    get(route('films.show', $film))
        ->assertOk()
        ->assertSeeText('Un film choral.')
        ->assertDontSee('alert("x")', false);
});

it('returns 404 for an unknown film', function () {
    get('/films/film-inconnu')->assertNotFound();
});

it('gives the date of the last screening once they are all past', function () {
    travelTo('2026-08-08 10:00:00');
    $film = Film::factory()->create();
    Screening::factory()->for($film)->count(2)->sequence(['starts_at' => '2026-06-02 20:00:00'], ['starts_at' => '2026-07-14 20:00:00'])->create();

    get(route('films.show', $film))
        ->assertOk()
        ->assertSeeText('Nous avons projeté ce film pour la dernière fois le mardi 14 juillet 2026.')
        ->assertSee('href="'.route('archive').'"', false);
});

it('describes each photo of the film for screen readers', function () {
    $film = Film::factory()->create(['photos' => [
        ['file' => 'films/photos/01J8X.jpg', 'description' => 'László Tóth devant le chantier de l’institut'],
    ]]);

    get(route('films.show', $film))
        ->assertOk()
        ->assertSee('alt="László Tóth devant le chantier de l’institut"', false);
});

it('links to the admin page of the film only for signed-in users', function () {
    $film = Film::factory()->create();
    $adminUrl = FilmResource::getUrl('edit', ['record' => $film]);

    get(route('films.show', $film))->assertSee($adminUrl, false);

    auth()->logout();

    get(route('films.show', $film))->assertDontSee($adminUrl, false);
});
