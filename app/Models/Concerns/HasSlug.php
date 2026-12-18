<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Slug unique généré à la création depuis le titre. Il ne change plus ensuite :
 * renommer un contenu ne casse pas les adresses déjà publiées.
 */
trait HasSlug
{
    protected static function bootHasSlug(): void
    {
        static::creating(function (self $model): void {
            if (blank($model->slug)) {
                $model->slug = $model->generateUniqueSlug();
            }
        });
    }

    protected function slugSource(): string
    {
        return 'title';
    }

    /**
     * « orwell », puis « orwell-2 », « orwell-3 »… Un titre sans caractère utilisable
     * donne le nom du modèle (« film »).
     */
    private function generateUniqueSlug(): string
    {
        $base = Str::slug((string) $this->getAttribute($this->slugSource()))
            ?: Str::slug(class_basename($this));
        $base = mb_rtrim(mb_substr($base, 0, 240), '-');
        $slug = $base;

        for ($suffix = 2; static::query()->where('slug', $slug)->exists(); $suffix++) {
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }
}
