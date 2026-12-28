<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AgeRating;
use App\Enums\FilmRole;
use App\Models\Concerns\HasCategory;
use App\Models\Concerns\HasCover;
use App\Models\Concerns\HasSlug;
use Database\Factories\FilmFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Film extends Model
{
    /** @use HasFactory<FilmFactory> */
    use HasCategory, HasCover, HasFactory, HasSlug;

    /**
     * 90 → « 1 h 30 », 120 → « 2 h », 45 → « 45 min ».
     */
    public static function formatDuration(?int $minutes): ?string
    {
        if ($minutes === null || $minutes <= 0) {
            return null;
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        if ($hours === 0) {
            return $rest.' min';
        }

        return $rest === 0
            ? $hours.' h'
            : sprintf('%d h %02d', $hours, $rest);
    }

    /**
     * Le ciné-club dont le film fait partie : un article de « Nos rendez-vous ».
     *
     * @return BelongsTo<Article, $this>
     */
    public function cineClub(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'cine_club_id');
    }

    /**
     * @return HasMany<Screening, $this>
     */
    public function screenings(): HasMany
    {
        return $this->hasMany(Screening::class);
    }

    /**
     * Les séances d'aujourd'hui et des jours à venir.
     *
     * @return HasMany<Screening, $this>
     */
    public function upcomingScreenings(): HasMany
    {
        return $this->screenings()->upcoming();
    }

    /**
     * @return BelongsToMany<Genre, $this>
     */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class);
    }

    /**
     * @return BelongsToMany<Person, $this>
     */
    public function directors(): BelongsToMany
    {
        return $this->people(FilmRole::Director);
    }

    /**
     * @return BelongsToMany<Person, $this>
     */
    public function actors(): BelongsToMany
    {
        return $this->people(FilmRole::Actor);
    }

    /**
     * Le titre sous lequel le public connaît le film : le titre français s'il y en a un.
     *
     * @return Attribute<string, never>
     */
    protected function displayTitle(): Attribute
    {
        return Attribute::get(fn (): string => filled($this->french_title) ? $this->french_title : $this->title);
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function formattedDuration(): Attribute
    {
        return Attribute::get(fn (): ?string => self::formatDuration($this->duration_minutes));
    }

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'countries' => 'array',
            'duration_minutes' => 'integer',
            'production_year' => 'integer',
            'age_rating' => AgeRating::class,
            'director_present' => 'boolean',
        ];
    }

    /**
     * Le filtre sur le rôle s'applique aussi aux attach, detach et sync :
     * retirer une personne des réalisateurs ne touche pas à sa ligne d'acteur.
     *
     * @return BelongsToMany<Person, $this>
     */
    private function people(FilmRole $role): BelongsToMany
    {
        return $this->belongsToMany(Person::class)
            ->withPivot('role')
            ->withTimestamps()
            ->wherePivot('role', $role->value);
    }
}
