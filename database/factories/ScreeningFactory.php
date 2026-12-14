<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Film;
use App\Models\Screening;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Screening>
 */
final class ScreeningFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'film_id' => Film::factory(),
            'venue_id' => Venue::factory(),
            'starts_at' => now()->addDays(fake()->numberBetween(1, 14))->setTime(20, 0),
        ];
    }
}
