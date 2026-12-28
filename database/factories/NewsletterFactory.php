<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\NewsletterStatus;
use App\Models\Newsletter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Newsletter>
 */
final class NewsletterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject' => 'Au programme cette semaine : '.fake()->words(3, true),
            'body' => '<p>'.fake()->paragraph().'</p>',
            'status' => NewsletterStatus::Draft,
        ];
    }

    public function sent(): static
    {
        return $this->state(['status' => NewsletterStatus::Sent, 'sent_at' => now()]);
    }
}
