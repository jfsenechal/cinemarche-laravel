<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\XtraFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Une activité de « Nos Xtras » (Quadrature du Cercle, Stages d'été…).
 */
final class Xtra extends Model
{
    /** @use HasFactory<XtraFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }
}
