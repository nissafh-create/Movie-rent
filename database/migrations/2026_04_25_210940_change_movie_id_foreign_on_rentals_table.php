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
        Schema::table('rentals', function (Blueprint $table) {
            // Drop existing restrictive foreign key
            $table->dropForeign(['movie_id']);
            
            // Add new cascading foreign key
            $table->foreign('movie_id')
                  ->references('id')
                  ->on('movies')
                  ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->dropForeign(['movie_id']);
            
            $table->foreign('movie_id')
                  ->references('id')
                  ->on('movies')
                  ->restrictOnDelete();
        });
    }
};
