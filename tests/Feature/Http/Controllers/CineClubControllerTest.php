<?php

declare(strict_types=1);

use App\Models\Article;
use App\Models\Category;
use App\Models\Film;
use App\Models\Screening;
use App\Models\Venue;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\get;
use function Pest\Laravel\travelTo;

function cineClub(array $attributes = []): Article
{
    return Article::factory()->create([
        'category_id' => Category::query()->where('slug', Category::RENDEZ_VOUS)->value('id'),
        ...$attributes,
    ]);
}

it('lists the upcoming screenings of the ciné-club’s films, in order', function () {
    travelTo('2026-08-08 10:00:00');
    $cineClub = cineClub(['title' => 'CinéSéniors']);
    $venue = Venue::factory()->create(['name' => 'CinéXtra Marche']);
    $later = Film::factory()->create(['title' => 'Pour le plaisir', 'cine_club_id' => $cineClub->id]);
    $sooner = Film::factory()->create(['title' => 'Le Brutaliste', 'cine_club_id' => $cineClub->id]);
    $otherClubFilm = Film::factory()->create(['title' => 'Film d’un autre ciné-club', 'cine_club_id' => cineClub()->id]);
    Screening::factory()->for($later)->for($venue)->create(['starts_at' => '2026-08-25 14:00:00']);
    Screening::factory()->for($sooner)->for($venue)->create(['starts_at' => '2026-08-11 14:00:00', 'label' => 'Vote du public']);
    Screening::factory()->for($sooner)->for($venue)->create(['starts_at' => '2026-08-04 14:00:00']);
    Screening::factory()->for($otherClubFilm)->for($venue)->create(['starts_at' => '2026-08-12 20:00:00']);

    get(route('cine-clubs.show', $cineClub->slug))
        ->assertOk()
        ->assertSee('<title>CinéSéniors — Cinémarche asbl</title>', false)
        ->assertSeeInOrder([
            'Mardi 11 août', '14h00', 'Le Brutaliste', 'CinéXtra Marche', 'Vote du public',
            'Mardi 25 août', '14h00', 'Pour le plaisir',
            'Les films au programme',
        ])
        ->assertDontSeeText('4 août')
        ->assertDontSeeText('Film d’un autre ciné-club');
});

it('says when no screening is announced', function () {
    get(route('cine-clubs.show', cineClub()->slug))
        ->assertOk()
        ->assertSeeText('Pas de séance annoncée pour le moment.')
        ->assertDontSeeText('Les films au programme');
});

it('offers the documents under their title and describes the photos', function () {
    $cineClub = cineClub(['medias' => [
        ['file' => 'articles/medias/01J8X.pdf', 'description' => 'Programme de la saison 2027'],
        ['file' => 'articles/medias/01J8Y.jpg', 'description' => 'Des enfants dans la salle, avant la séance'],
    ]]);

    get(route('cine-clubs.show', $cineClub->slug))
        ->assertOk()
        ->assertSee('href="'.Storage::disk('public')->url('articles/medias/01J8X.pdf').'"', false)
        ->assertSeeText('Programme de la saison 2027 (PDF)')
        ->assertSee('src="'.Storage::disk('public')->url('articles/medias/01J8Y.jpg').'" alt="Des enfants dans la salle, avant la séance"', false);
});

it('numbers the documents saved before they had a description', function () {
    $cineClub = cineClub(['medias' => [
        ['file' => 'articles/medias/01J8X.pdf', 'description' => null],
        ['file' => 'articles/medias/01J8Z.pdf', 'description' => null],
    ]]);

    get(route('cine-clubs.show', $cineClub->slug))
        ->assertOk()
        ->assertSeeTextInOrder(['Télécharger le document 1 (PDF)', 'Télécharger le document 2 (PDF)']);
});

it('returns 404 for an article outside « Nos rendez-vous »', function (string $slug) {
    Article::factory()->create([
        'slug' => 'quadrature-du-cercle',
        'category_id' => Category::query()->where('slug', Category::XTRAS)->value('id'),
    ]);

    get('/rendez-vous/'.$slug)->assertNotFound();
})->with(['an Xtra' => 'quadrature-du-cercle', 'an unknown slug' => 'inconnu']);

it('is linked from the home page and from its films', function () {
    $cineClub = cineClub();
    $film = Film::factory()->create(['cine_club_id' => $cineClub->id]);
    $link = 'href="'.route('cine-clubs.show', $cineClub->slug).'"';

    get(route('home'))->assertOk()->assertSee($link, false);
    get(route('films.show', $film))->assertOk()->assertSee($link, false);
});
