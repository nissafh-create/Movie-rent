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
        Schema::create('rentals', function (Blueprint $table) {
            $table->id();

            // who rented
            $table->foreignId('user_id')
                  ->constrained()
                  ->onDelete('cascade');

            // what was rented
            $table->foreignId('movie_id')
                  ->constrained()
                  ->restrictOnDelete();

            $table->index('user_id');
            $table->index('movie_id');

            // business logic
            $table->date('rental_date');
            $table->date('return_date')->nullable();

            $table->enum('status', ['ongoing', 'returned'])->default('ongoing');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rentals');
    }
};
