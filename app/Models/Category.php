<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

use function in_array;

/**
 * Une rubrique du site, commune aux articles et aux films.
 */
final class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasSlug;

    public const string UPCOMING = 'prochains-rendez-vous';

    public const string RENDEZ_VOUS = 'rendez-vous';

    public const string XTRAS = 'xtras';

    /**
     * Rubriques de la page d'accueil, créées par la migration : le site les retrouve par leur slug.
     */
    public function isBuiltIn(): bool
    {
        return in_array($this->slug, [self::UPCOMING, self::RENDEZ_VOUS, self::XTRAS], true);
    }

    /**
     * @return HasMany<Article, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    /**
     * @return HasMany<Film, $this>
     */
    public function films(): HasMany
    {
        return $this->hasMany(Film::class);
    }

    protected function slugSource(): string
    {
        return 'name';
    }
}
