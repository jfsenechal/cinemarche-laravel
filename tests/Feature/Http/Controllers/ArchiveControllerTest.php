<?php

declare(strict_types=1);

use App\Models\Film;
use App\Models\Screening;

use function Pest\Laravel\get;
use function Pest\Laravel\travelTo;

it('lists the films whose screenings are all past, by year, most recent first', function () {
    travelTo('2026-08-08 10:00:00');
    $recent = Film::factory()->create(['title' => 'Sainte-Marie-aux-Mines']);
    $older = Film::factory()->create(['title' => 'Le Brutaliste']);
    $stillShowing = Film::factory()->create(['title' => 'Film encore à l’affiche']);
    Film::factory()->create(['title' => 'Film sans séance']);
    Screening::factory()->for($recent)->count(2)->sequence(['starts_at' => '2026-03-01 20:00:00'], ['starts_at' => '2026-07-14 20:00:00'])->create();
    Screening::factory()->for($older)->create(['starts_at' => '2025-11-20 20:00:00']);
    Screening::factory()->for($stillShowing)->count(2)->sequence(['starts_at' => '2026-07-01 20:00:00'], ['starts_at' => '2026-08-20 20:00:00'])->create();

    get(route('archive'))
        ->assertOk()
        ->assertSeeInOrder(['2026', 'Sainte-Marie-aux-Mines', '14 juillet', '2025', 'Le Brutaliste', '20 novembre'])
        ->assertDontSeeText('Film encore à l’affiche')
        ->assertDontSeeText('Film sans séance');
});

it('pages the archive by 24 films', function () {
    travelTo('2026-08-08 10:00:00');
    Film::factory()->count(25)->create()->each(fn (Film $film, int $index) => Screening::factory()->for($film)->create([
        'starts_at' => now()->subDays($index + 1),
    ]));
    $oldest = Film::query()->orderBy('id')->get()->last();

    get(route('archive'))
        ->assertOk()
        ->assertSeeText('Page 1 sur 2')
        ->assertSee('rel="next"', false)
        ->assertDontSeeText($oldest->title);

    get(route('archive', ['page' => 2]))
        ->assertOk()
        ->assertSeeText($oldest->title)
        ->assertSee('rel="prev"', false);
});

it('says when the archive is still empty', function () {
    get(route('archive'))
        ->assertOk()
        ->assertSeeText('Aucun film dans l’archive pour l’instant.');
});

it('is in the site menu', function () {
    get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('archive').'"', false);
});
