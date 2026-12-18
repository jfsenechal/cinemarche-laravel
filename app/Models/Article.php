<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasCategory;
use App\Models\Concerns\HasSlug;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasCategory, HasFactory, HasSlug;

    protected function casts(): array
    {
        return [
            'medias' => 'array',
            'position' => 'integer',
        ];
    }
}
