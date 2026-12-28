<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\VenueFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Venue extends Model
{
    /** @use HasFactory<VenueFactory> */
    use HasFactory;

    /**
     * Lieu proposé par défaut pour une nouvelle séance : la salle de Marche, retrouvée par son nom.
     */
    public const string DEFAULT_NAME = 'CinéXtra Marche';

    public static function defaultId(): ?int
    {
        return self::query()->where('name', self::DEFAULT_NAME)->value('id');
    }

    /**
     * @return HasMany<Screening, $this>
     */
    public function screenings(): HasMany
    {
        return $this->hasMany(Screening::class);
    }
}
