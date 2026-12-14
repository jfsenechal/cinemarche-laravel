<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CineClubFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un ciné-club de « Nos rendez-vous » (CinéAnimés, CinéSéniors, Midis-docus…).
 */
final class CineClub extends Model
{
    /** @use HasFactory<CineClubFactory> */
    use HasFactory;

    /**
     * @return HasMany<Screening, $this>
     */
    public function screenings(): HasMany
    {
        return $this->hasMany(Screening::class);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }
}
