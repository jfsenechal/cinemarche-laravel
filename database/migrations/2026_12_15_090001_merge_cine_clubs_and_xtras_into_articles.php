<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Les ciné-clubs et les Xtras deviennent des articles classés par catégorie ;
 * une séance se rattache désormais à l'article de son ciné-club.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::table('screenings', function (Blueprint $table): void {
            $table->foreignId('article_id')->nullable()->after('venue_id')->constrained()->nullOnDelete();
        });

        foreach ($this->moveToArticles('cine_clubs', 'name', 'rendez-vous') as $cineClubId => $articleId) {
            DB::table('screenings')->where('cine_club_id', $cineClubId)->update(['article_id' => $articleId]);
        }

        $this->moveToArticles('xtras', 'title', 'xtras');

        Schema::table('screenings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('cine_club_id');
        });

        Schema::drop('cine_clubs');
        Schema::drop('xtras');
    }

    /**
     * @return array<int, int> ancien identifiant => identifiant de l'article
     */
    private function moveToArticles(string $table, string $titleColumn, string $categorySlug): array
    {
        $categoryId = DB::table('categories')->where('slug', $categorySlug)->value('id');
        $articleIds = [];

        foreach (DB::table($table)->orderBy('id')->get() as $row) {
            $slug = $row->slug;

            for ($suffix = 2; DB::table('articles')->where('slug', $slug)->exists(); $suffix++) {
                $slug = $row->slug.'-'.$suffix;
            }

            $articleIds[$row->id] = DB::table('articles')->insertGetId([
                'category_id' => $categoryId,
                'title' => $row->{$titleColumn},
                'slug' => $slug,
                'excerpt' => $row->excerpt,
                'description' => $row->description,
                'cover' => $row->cover,
                'cover_alt' => $row->cover_alt,
                'position' => $row->position,
                // « Affiché » devient « publié », « masqué » devient « brouillon ».
                'published_at' => $row->is_active ? ($row->created_at ?? now()) : null,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }

        return $articleIds;
    }
};
