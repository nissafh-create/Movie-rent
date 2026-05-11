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
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();

            // who rated
            $table->foreignId('user_id')
                  ->constrained()
                  ->onDelete('cascade');

            // what was rated
            $table->foreignId('movie_id')
                  ->constrained()
                  ->onDelete('cascade');
                  

            $table->index('movie_id');
            $table->index('user_id');

            // rating value (1 to 5)
            $table->unsignedTinyInteger('rating');

            // optional review text
            $table->text('review')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'movie_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};
