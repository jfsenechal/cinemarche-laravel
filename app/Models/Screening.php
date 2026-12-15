<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\ScreeningFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Screening extends Model
{
    /** @use HasFactory<ScreeningFactory> */
    use HasFactory;

    /**
     * La semaine de programmation va du mercredi 00:00 au mardi 23:59:59.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public static function cinemaWeekBounds(DateTimeInterface $day): array
    {
        $day = CarbonImmutable::instance($day)->startOfDay();
        $start = $day->isWednesday() ? $day : $day->previous(CarbonInterface::WEDNESDAY);

        return [$start, $start->addDays(6)->endOfDay()];
    }

    /**
     * @return BelongsTo<Film, $this>
     */
    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class);
    }

    /**
     * @return BelongsTo<Venue, $this>
     */
    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    /**
     * Le rendez-vous (ciné-club) dont la séance fait partie.
     *
     * @return BelongsTo<Article, $this>
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inCinemaWeek(Builder $query, DateTimeInterface $day): void
    {
        $query->whereBetween('starts_at', self::cinemaWeekBounds($day));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where('starts_at', '>=', now()->startOfDay());
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
        ];
    }
}
