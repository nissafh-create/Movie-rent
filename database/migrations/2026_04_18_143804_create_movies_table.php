<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('movies', function (Blueprint $table) {
            $table->id();

            $table->string('title')->index();


            $table->text('description');

            $table->year('release_year');

            $table->unsignedInteger('duration');

            // poster image path
            $table->string('poster')->nullable();

            // relation to genres
            $table->foreignId('genre_id')->nullable()->constrained()->nullOnDelete();


            $table->timestamps();

            $table->unique(['title', 'release_year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('movies');
    }
};
