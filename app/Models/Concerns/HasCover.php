<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\Storage;

/**
 * Image de couverture (affiche d'un film, photo d'un article) sur le disque public.
 */
trait HasCover
{
    /**
     * @return Attribute<?string, never>
     */
    protected function coverUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => filled($this->cover)
            ? Storage::disk('public')->url($this->cover)
            : null);
    }
}
