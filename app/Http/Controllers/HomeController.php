<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Film;
use App\Services\CinemaWeekService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final class HomeController extends Controller
{
    public function __invoke(CinemaWeekService $cinemaWeek): View
    {
        return view('home', [
            'week' => $cinemaWeek->programme(now()),
            'upcomingFilms' => $this->upcomingFilms(),
            'cineClubs' => $this->articles(Category::RENDEZ_VOUS),
            'xtras' => $this->articles(Category::XTRAS),
        ]);
    }

    /**
     * Les films mis en avant dont la dernière séance n'est pas passée (ou pas encore
     * fixée), dans l'ordre de leur prochaine séance ; ceux sans séance à la fin.
     *
     * @return Collection<int, Film>
     */
    private function upcomingFilms(): Collection
    {
        return Film::query()
            ->inCategory(Category::UPCOMING)
            ->where(fn (Builder $query): Builder => $query
                ->has('upcomingScreenings')
                ->orDoesntHave('screenings'))
            ->withMin('upcomingScreenings as next_screening_at', 'starts_at')
            ->withCasts(['next_screening_at' => 'immutable_datetime'])
            ->with(['directors', 'genres', 'cineClub'])
            ->orderByRaw('next_screening_at IS NULL')
            ->orderBy('next_screening_at')
            ->orderBy('title')
            ->get();
    }

    /**
     * @return Collection<int, Article>
     */
    private function articles(string $categorySlug): Collection
    {
        return Article::query()
            ->inCategory($categorySlug)
            ->orderBy('position')
            ->get();
    }
}
