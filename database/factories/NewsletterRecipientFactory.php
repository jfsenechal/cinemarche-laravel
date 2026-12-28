<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RecipientStatus;
use App\Models\Contact;
use App\Models\Newsletter;
use App\Models\NewsletterRecipient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NewsletterRecipient>
 */
final class NewsletterRecipientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'newsletter_id' => Newsletter::factory(),
            'contact_id' => Contact::factory(),
            'email' => fn (array $attributes): string => Contact::query()->find($attributes['contact_id'])->email ?? fake()->safeEmail(),
            'status' => RecipientStatus::Pending,
        ];
    }
}
