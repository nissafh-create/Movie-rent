<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add Soft Deletes to Movies
        Schema::table('movies', function (Blueprint $table) {
            $table->softDeletes();
        });

        // 2. Add 'cancelled' to rentals status enum
        DB::statement("ALTER TABLE rentals MODIFY COLUMN status ENUM('ongoing', 'returned', 'cancelled') DEFAULT 'ongoing'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        DB::statement("ALTER TABLE rentals MODIFY COLUMN status ENUM('ongoing', 'returned') DEFAULT 'ongoing'");
    }
};
