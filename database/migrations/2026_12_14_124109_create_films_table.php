<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('films', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('french_title')->nullable();
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('description')->nullable();
            $table->string('cover')->nullable();
            $table->string('cover_alt')->nullable();
            $table->json('photos')->nullable();
            $table->json('countries')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->unsignedSmallInteger('production_year')->nullable();
            $table->text('awards')->nullable();
            $table->string('age_rating')->nullable();
            $table->boolean('director_present')->default(false);
            $table->string('guests')->nullable();
            $table->timestamps();
        });
    }
};
