<?php

declare(strict_types=1);

use App\Models\Article;
use App\Models\Category;
use App\Models\Film;
use App\Models\Screening;
use App\Models\Venue;

use function Pest\Laravel\get;
use function Pest\Laravel\travelTo;

function categoryId(string $slug): int
{
    return Category::query()->where('slug', $slug)->value('id');
}

it('shows only the screenings of the current cinema week, from Wednesday to Tuesday', function () {
    travelTo('2026-08-08 10:00:00');
    $venue = Venue::factory()->create();
    $inWeek = Film::factory()->create(['title' => 'Soulèvements']);
    $outOfWeek = Film::factory()->create(['title' => 'Pour le plaisir']);
    Screening::factory()->for($inWeek)->for($venue)->create(['starts_at' => '2026-08-05 20:00:00']);
    Screening::factory()->for($inWeek)->for($venue)->create(['starts_at' => '2026-08-11 17:30:00']);
    Screening::factory()->for($outOfWeek)->for($venue)->create(['starts_at' => '2026-08-04 20:00:00']);
    Screening::factory()->for($outOfWeek)->for($venue)->create(['starts_at' => '2026-08-12 14:00:00']);

    get(route('home'))
        ->assertOk()
        ->assertSeeText('La semaine du mercredi 5 au mardi 11 août')
        ->assertSeeInOrder(['Soulèvements', 'Mercredi', '05/08', '20h00', 'Mardi', '11/08', '17h30'])
        ->assertDontSeeText('Pour le plaisir')
        ->assertDontSeeText('14h00');
});

it('names the venue only for screenings away from the main venue', function () {
    travelTo('2026-08-08 10:00:00');
    $mainVenue = Venue::factory()->create(['name' => 'CinéXtra Marche', 'address' => null, 'city' => 'Marche-en-Famenne']);
    $otherVenue = Venue::factory()->create(['name' => 'Tiroir des Saveurs']);
    $film = Film::factory()->create();
    Screening::factory()->for($film)->for($mainVenue)->count(2)
        ->sequence(['starts_at' => '2026-08-06 20:00:00'], ['starts_at' => '2026-08-07 20:00:00'])
        ->create();
    Screening::factory()->for($film)->for($otherVenue)->create(['starts_at' => '2026-08-11 12:30:00', 'label' => 'Midi-doc']);

    get(route('home'))
        ->assertOk()
        ->assertSeeText('Midi-doc · Tiroir des Saveurs')
        ->assertSeeText('Sauf mention contraire, les séances ont lieu au CinéXtra Marche à Marche-en-Famenne.')
        ->assertDontSee('text-rouge-700">CinéXtra Marche', false);
});

it('says when no screening is programmed this week', function () {
    travelTo('2026-08-08 10:00:00');

    get(route('home'))
        ->assertOk()
        ->assertSeeText('Pas de séance programmée cette semaine.')
        ->assertDontSee('<table', false);
});

it('lists the highlighted films that are still to come, by next screening', function () {
    travelTo('2026-08-08 10:00:00');
    $upcoming = categoryId(Category::UPCOMING);
    $later = Film::factory()->create(['title' => 'Orwell', 'category_id' => $upcoming]);
    $sooner = Film::factory()->create(['title' => 'Sainte-Marie-aux-Mines', 'category_id' => $upcoming]);
    Film::factory()->create(['title' => 'Les Parfaits', 'category_id' => $upcoming]);
    $past = Film::factory()->create(['title' => 'Film déjà passé', 'category_id' => $upcoming]);
    $notHighlighted = Film::factory()->create(['title' => 'Film pas mis en avant']);
    Screening::factory()->for($later)->create(['starts_at' => '2026-09-02 20:00:00']);
    Screening::factory()->for($sooner)->create(['starts_at' => '2026-08-20 19:45:00']);
    Screening::factory()->for($past)->create(['starts_at' => '2026-07-01 20:00:00']);
    Screening::factory()->for($notHighlighted)->create(['starts_at' => '2026-09-10 20:00:00']);

    get(route('home'))
        ->assertOk()
        ->assertSeeInOrder([
            'Sainte-Marie-aux-Mines', 'Prochaine séance', 'jeudi 20 août à 19h45',
            'Orwell', 'mercredi 2 septembre à 20h00',
            'Les Parfaits',
        ])
        ->assertDontSeeText('Film déjà passé')
        ->assertDontSeeText('Film pas mis en avant');
});

it('shows the ciné-clubs and the Xtras in their display order', function () {
    Article::factory()->count(2)->sequence(
        ['title' => 'CinéSéniors', 'position' => 1],
        ['title' => 'CinéAnimés', 'position' => 0],
    )->create(['category_id' => categoryId(Category::RENDEZ_VOUS)]);
    Article::factory()->count(2)->sequence(
        ['title' => 'Stages d’été', 'position' => 1],
        ['title' => 'Quadrature du Cercle', 'position' => 0],
    )->create(['category_id' => categoryId(Category::XTRAS)]);

    get(route('home'))
        ->assertOk()
        ->assertSeeInOrder(['CinéAnimés', 'CinéSéniors', 'Quadrature du Cercle', 'Stages d’été']);
});

it('strips scripts from an Xtra description', function () {
    Article::factory()->create([
        'category_id' => categoryId(Category::XTRAS),
        'description' => '<p>Un atelier d’animation.</p><script>alert("x")</script>',
    ]);

    get(route('home'))
        ->assertOk()
        ->assertSeeText('Un atelier d’animation.')
        ->assertDontSee('alert("x")', false);
});

it('links the films of the week to their page', function () {
    travelTo('2026-08-08 10:00:00');
    $film = Film::factory()->create(['title' => 'Orwell: 2 + 2 = 5', 'french_title' => 'Orwell : 2 + 2 = 5']);
    Screening::factory()->for($film)->create(['starts_at' => '2026-08-06 19:45:00']);

    get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('films.show', $film).'"', false)
        ->assertSeeText('Orwell : 2 + 2 = 5');
});
