<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Abonnés à la lettre d'info, repris du module Mailing list (contacts) : sans propriétaire ni
 * carnet d'adresses, avec la confirmation par e-mail de l'inscription faite sur le site.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->unique();
            $table->string('last_name')->nullable();
            $table->string('first_name')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });
    }
};
