<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Film;
use Illuminate\Contracts\View\View;

final class ArchiveController extends Controller
{
    /**
     * Les films déjà projetés : toutes leurs séances sont passées. Du plus récent au plus ancien.
     */
    public function __invoke(): View
    {
        $films = Film::query()
            ->has('screenings')
            ->doesntHave('upcomingScreenings')
            ->withMax('screenings as last_screening_at', 'starts_at')
            ->withCasts(['last_screening_at' => 'immutable_datetime'])
            ->with(['directors', 'cineClub'])
            ->orderByDesc('last_screening_at')
            ->orderBy('title')
            ->paginate(24);

        return view('archive', ['films' => $films]);
    }
}
