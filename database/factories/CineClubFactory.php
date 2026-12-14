<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\CineClub;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CineClub>
 */
final class CineClubFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $title = fake()->unique()->words(3, true),
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'excerpt' => fake()->sentence(),
            'position' => 0,
            'is_active' => true,
        ];
    }
}
