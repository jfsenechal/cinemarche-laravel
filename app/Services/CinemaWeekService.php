<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Film;
use App\Models\Screening;
use App\Models\Venue;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * La grille de programmation d'une semaine de cinéma (du mercredi au mardi).
 */
final class CinemaWeekService
{
    /**
     * « du mercredi 5 au mardi 11 août », « du mercredi 30 décembre au mardi 5 janvier »,
     * « du mercredi 1er au mardi 7 avril ».
     */
    public static function period(CarbonImmutable $start, CarbonImmutable $end): string
    {
        return sprintf(
            'du %s au %s',
            self::dayLabel($start, withMonth: $start->month !== $end->month),
            self::dayLabel($end, withMonth: true),
        );
    }

    /**
     * Ce qu'on écrit sous l'horaire : la mention de la séance, puis le lieu s'il n'est pas
     * le lieu principal. « Midi-doc · Tiroir des Saveurs ».
     */
    public static function mention(Screening $screening, ?Venue $mainVenue): ?string
    {
        $parts = array_filter([
            $screening->label,
            $screening->venue_id === $mainVenue?->id ? null : $screening->venue?->name,
        ], filled(...));

        return $parts === [] ? null : implode(' · ', $parts);
    }

    /**
     * Les films en colonnes, dans l'ordre de leur première séance de la semaine ; les sept
     * jours en lignes, même sans séance. Le lieu principal est celui de la majorité des
     * séances : la grille ne mentionne le lieu que pour les autres.
     *
     * @return array{
     *     start: CarbonImmutable,
     *     end: CarbonImmutable,
     *     films: Collection<int, Film>,
     *     days: Collection<int, array{date: CarbonImmutable, screenings: EloquentCollection<int, Screening>}>,
     *     mainVenue: ?Venue,
     * }
     */
    public function programme(DateTimeInterface $day): array
    {
        [$start, $end] = Screening::cinemaWeekBounds($day);

        $screenings = Screening::query()
            ->inCinemaWeek($day)
            ->with(['film.cineClub', 'film.directors', 'venue'])
            ->orderBy('starts_at')
            ->get();

        $days = collect(range(0, 6))->map(fn (int $offset): array => [
            'date' => $date = $start->addDays($offset),
            'screenings' => $screenings
                ->filter(fn (Screening $screening): bool => $screening->starts_at->isSameDay($date))
                ->values(),
        ]);

        $mainVenueId = $screenings->countBy('venue_id')->sortDesc()->keys()->first();

        return [
            'start' => $start,
            'end' => $end,
            'films' => $screenings->pluck('film')->unique('id')->values(),
            'days' => $days,
            'mainVenue' => $screenings->firstWhere('venue_id', $mainVenueId)?->venue,
        ];
    }

    private static function dayLabel(CarbonImmutable $date, bool $withMonth): string
    {
        $label = $date->translatedFormat('l').' '.($date->day === 1 ? '1er' : $date->day);

        return $withMonth ? $label.' '.$date->translatedFormat('F') : $label;
    }
}
