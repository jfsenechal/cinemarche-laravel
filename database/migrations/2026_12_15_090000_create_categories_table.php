<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        // Les rubriques de la page d'accueil : le site en a besoin dès l'installation.
        DB::table('categories')->insert(array_map(
            fn (array $category): array => [...$category, 'created_at' => now(), 'updated_at' => now()],
            [
                ['name' => 'Nos prochains rendez-vous', 'slug' => 'prochains-rendez-vous'],
                ['name' => 'Nos rendez-vous', 'slug' => 'rendez-vous'],
                ['name' => 'Nos Xtras', 'slug' => 'xtras'],
            ],
        ));

        Schema::table('films', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->after('id')->constrained()->restrictOnDelete();
        });

        Schema::table('articles', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->after('id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('position')->default(0)->after('medias');
        });
    }
};
