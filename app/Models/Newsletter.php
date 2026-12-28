<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NewsletterStatus;
use Carbon\CarbonImmutable;
use Database\Factories\NewsletterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Une lettre d'info (reprise de l'e-mail du module Mailing list), envoyée à tous les abonnés.
 *
 * @property string $subject
 * @property string $body
 * @property NewsletterStatus $status
 * @property int $total_count
 * @property int $sent_count
 * @property ?Carbon $sent_at
 * @property ?CarbonImmutable $programme_week Le mercredi de la semaine dont le programme suit le texte.
 */
final class Newsletter extends Model
{
    /** @use HasFactory<NewsletterFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'draft',
    ];

    /**
     * @return HasMany<NewsletterRecipient, $this>
     */
    public function recipients(): HasMany
    {
        return $this->hasMany(NewsletterRecipient::class);
    }

    protected function casts(): array
    {
        return [
            'status' => NewsletterStatus::class,
            'sent_at' => 'datetime',
            'programme_week' => 'immutable_date',
        ];
    }
}
