<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RecipientStatus;
use Database\Factories\NewsletterRecipientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un destinataire d'une lettre : l'adresse est recopiée, pour garder la trace de l'envoi même si
 * le contact est supprimé ensuite.
 *
 * @property string $email
 * @property RecipientStatus $status
 * @property ?Carbon $sent_at
 */
final class NewsletterRecipient extends Model
{
    /** @use HasFactory<NewsletterRecipientFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Newsletter, $this>
     */
    public function newsletter(): BelongsTo
    {
        return $this->belongsTo(Newsletter::class);
    }

    /**
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    protected function casts(): array
    {
        return [
            'status' => RecipientStatus::class,
            'sent_at' => 'datetime',
        ];
    }
}
