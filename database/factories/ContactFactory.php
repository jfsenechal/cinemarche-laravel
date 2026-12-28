<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
final class ContactFactory extends Factory
{
    /**
     * Un abonné confirmé.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'last_name' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'confirmed_at' => now()->subMonth(),
            'unsubscribed_at' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(['confirmed_at' => null]);
    }

    public function unsubscribed(): static
    {
        return $this->state(['unsubscribed_at' => now()->subWeek()]);
    }
}
