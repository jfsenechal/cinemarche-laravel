<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Film;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Film>
 */
final class FilmFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => $title = fake()->unique()->words(3, true),
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'excerpt' => fake()->sentence(),
            'countries' => ['Belgique'],
            'duration_minutes' => fake()->numberBetween(75, 160),
            'production_year' => fake()->numberBetween(1990, 2026),
            'director_present' => false,
        ];
    }
}
