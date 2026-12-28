<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Screening;
use Illuminate\Contracts\View\View;

final class CineClubController extends Controller
{
    /**
     * La page d'un ciné-club : sa présentation, les prochaines séances de ses films et ces films.
     */
    public function show(Article $cineClub): View
    {
        $screenings = Screening::query()
            ->upcoming()
            ->whereRelation('film', 'cine_club_id', $cineClub->id)
            ->with(['film', 'venue'])
            ->orderBy('starts_at')
            ->get();

        $films = $cineClub->films()
            ->has('upcomingScreenings')
            ->withMin('upcomingScreenings as next_screening_at', 'starts_at')
            ->withCasts(['next_screening_at' => 'immutable_datetime'])
            ->with(['directors', 'genres', 'cineClub'])
            ->orderBy('next_screening_at')
            ->get();

        return view('cine-clubs.show', [
            'cineClub' => $cineClub,
            'screenings' => $screenings,
            'films' => $films,
        ]);
    }
}
