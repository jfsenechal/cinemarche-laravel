<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasCategory;
use App\Models\Concerns\HasCover;
use App\Models\Concerns\HasSlug;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasCategory, HasCover, HasFactory, HasSlug;

    /**
     * Slug de l'article affiché sur la page de contact (/contact), à créer avec le titre « Contact ».
     */
    public const string CONTACT = 'contact';

    /**
     * Les films d'un ciné-club (article de « Nos rendez-vous »).
     *
     * @return HasMany<Film, $this>
     */
    public function films(): HasMany
    {
        return $this->hasMany(Film::class, 'cine_club_id');
    }

    /**
     * Adresse de l'article sur le site public, ou null s'il n'y a pas de page : seuls les
     * ciné-clubs, les Xtras et la page de contact en ont une.
     */
    public function publicUrl(): ?string
    {
        if ($this->slug === self::CONTACT) {
            return route('contact');
        }

        return match ($this->category?->slug) {
            Category::RENDEZ_VOUS => route('cine-clubs.show', $this->slug),
            Category::XTRAS => route('xtras.show', $this->slug),
            default => null,
        };
    }

    protected function casts(): array
    {
        return [
            'medias' => 'array',
            'position' => 'integer',
        ];
    }
}
