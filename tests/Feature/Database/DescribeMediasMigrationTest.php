<?php

declare(strict_types=1);

use App\Models\Article;
use App\Models\Film;
use Illuminate\Support\Facades\DB;

/**
 * La migration est rejouée sur des données à l'ancien format (une liste de chemins).
 */
function describeMediasMigration(): object
{
    return require database_path('migrations/2026_12_28_095433_describe_film_photos_and_article_medias.php');
}

it('keeps the files already saved, with an empty description to fill in', function () {
    $film = Film::factory()->create();
    $article = Article::factory()->create();
    DB::table('films')->where('id', $film->id)->update(['photos' => json_encode(['films/photos/a.jpg', 'films/photos/b.jpg'])]);
    DB::table('articles')->where('id', $article->id)->update(['medias' => json_encode(['articles/medias/c.pdf'])]);

    describeMediasMigration()->up();

    expect($film->fresh()->photos)->toBe([
        ['file' => 'films/photos/a.jpg', 'description' => null],
        ['file' => 'films/photos/b.jpg', 'description' => null],
    ])->and($article->fresh()->medias)->toBe([
        ['file' => 'articles/medias/c.pdf', 'description' => null],
    ]);
});

it('can be run twice and rolled back', function () {
    $film = Film::factory()->create();
    DB::table('films')->where('id', $film->id)->update(['photos' => json_encode(['films/photos/a.jpg'])]);

    describeMediasMigration()->up();
    describeMediasMigration()->up();
    expect($film->fresh()->photos)->toBe([['file' => 'films/photos/a.jpg', 'description' => null]]);

    describeMediasMigration()->down();
    expect($film->fresh()->photos)->toBe(['films/photos/a.jpg']);
});
