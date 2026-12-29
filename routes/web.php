<?php

declare(strict_types=1);

use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\CineClubController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\FilmController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\XtraController;
use App\Models\Article;
use App\Models\Category;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

/*
 * Un ciné-club est un article de « Nos rendez-vous », un Xtra un article de « Nos Xtras » :
 * chacun n'a de page qu'à l'adresse de sa rubrique. Les liens se font donc avec le slug :
 * route('cine-clubs.show', $article->slug).
 */
foreach (['cineClub' => Category::RENDEZ_VOUS, 'xtra' => Category::XTRAS] as $parameter => $categorySlug) {
    Route::bind($parameter, fn (string $slug): Article => Article::query()
        ->inCategory($categorySlug)
        ->where('slug', $slug)
        ->firstOrFail());
}

Route::get('/', HomeController::class)->name('home');
Route::get('/films/{film:slug}', [FilmController::class, 'show'])->name('films.show');
Route::get('/rendez-vous/{cineClub}', [CineClubController::class, 'show'])->name('cine-clubs.show');
Route::get('/xtras/{xtra}', [XtraController::class, 'show'])->name('xtras.show');
Route::get('/archive', ArchiveController::class)->name('archive');
Route::get('/contact', ContactController::class)->name('contact');

/*
 * Lettre d'info. Les liens envoyés par e-mail sont signés : le contrôleur vérifie la signature et
 * explique quoi faire si le lien a expiré. La désinscription en un clic des messageries
 * (List-Unsubscribe-Post) arrive sans jeton CSRF.
 */
Route::post('/lettre-d-info', [NewsletterController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('newsletter.store');
Route::get('/lettre-d-info/confirmer/{contact}', [NewsletterController::class, 'confirm'])->name('newsletter.confirm');
Route::get('/lettre-d-info/desinscription/{contact}', [NewsletterController::class, 'showUnsubscribe'])->name('newsletter.unsubscribe.show');
Route::post('/lettre-d-info/desinscription/{contact}', [NewsletterController::class, 'unsubscribe'])
    ->withoutMiddleware(PreventRequestForgery::class)
    ->name('newsletter.unsubscribe');
