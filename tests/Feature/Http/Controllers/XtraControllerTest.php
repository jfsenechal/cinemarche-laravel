<?php

declare(strict_types=1);

use App\Filament\Resources\Articles\ArticleResource;
use App\Models\Article;
use App\Models\Category;

use function Pest\Laravel\get;

function xtra(array $attributes = []): Article
{
    return Article::factory()->create([
        'category_id' => Category::query()->where('slug', Category::XTRAS)->value('id'),
        ...$attributes,
    ]);
}

it('shows the Xtra with its summary, its text and its documents', function () {
    $xtra = xtra([
        'title' => 'Stages d’été',
        'excerpt' => 'Un film d’animation réalisé en groupe.',
        'description' => '<ol><li>écriture du scénario</li><li>tournage</li></ol>',
        'medias' => [['file' => 'articles/medias/01J8X.pdf', 'description' => 'Fiche d’inscription']],
    ]);

    get(route('xtras.show', $xtra->slug))
        ->assertOk()
        ->assertSee('<title>Stages d’été — Cinémarche asbl</title>', false)
        ->assertSeeInOrder(['Nos Xtras', 'Stages d’été', 'Un film d’animation réalisé en groupe.', 'écriture du scénario', 'tournage'])
        ->assertSee('/storage/articles/medias/01J8X.pdf', false)
        ->assertSeeText('Fiche d’inscription (PDF)');
});

it('returns 404 for an article outside « Nos Xtras »', function (string $slug) {
    Article::factory()->create([
        'slug' => 'cineseniors',
        'category_id' => Category::query()->where('slug', Category::RENDEZ_VOUS)->value('id'),
    ]);

    get('/xtras/'.$slug)->assertNotFound();
})->with(['a ciné-club' => 'cineseniors', 'an unknown slug' => 'inconnu']);

it('is linked from the home page', function () {
    $xtra = xtra(['title' => 'Quadrature du Cercle']);

    get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('xtras.show', $xtra->slug).'"', false)
        ->assertSeeText('Tout savoir sur Quadrature du Cercle');
});

it('links to the admin page of the article only for signed-in users', function () {
    $xtra = xtra();
    $adminUrl = ArticleResource::getUrl('edit', ['record' => $xtra]);

    get(route('xtras.show', $xtra->slug))->assertSee($adminUrl, false);

    auth()->logout();

    get(route('xtras.show', $xtra->slug))->assertDontSee($adminUrl, false);
});
