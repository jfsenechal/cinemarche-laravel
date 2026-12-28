<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Film;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;

final class FilmController extends Controller
{
    /**
     * La fiche d'un film, avec ses séances d'aujourd'hui et à venir ; pour un film de l'archive,
     * la date de sa dernière séance.
     */
    public function show(Film $film): View
    {
        $film->load([
            'directors',
            'actors',
            'genres',
            'cineClub',
            'upcomingScreenings' => fn ($query) => $query->with('venue')->orderBy('starts_at'),
        ]);

        $lastScreeningAt = $film->screenings()->max('starts_at');

        return view('films.show', [
            'film' => $film,
            'lastScreeningAt' => $lastScreeningAt === null ? null : CarbonImmutable::parse($lastScreeningAt),
        ]);
    }
}
