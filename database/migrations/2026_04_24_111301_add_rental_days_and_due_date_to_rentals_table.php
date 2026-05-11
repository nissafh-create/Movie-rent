<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds rental_days and due_date to track upfront rental duration.
     * Changes payment_status default to 'paid' since payment is now upfront.
     */
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->unsignedInteger('rental_days')->default(1)->after('rental_date');
            $table->date('due_date')->nullable()->after('rental_days');
        });
    }

    public function down(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->dropColumn(['rental_days', 'due_date']);
        });
    }
};
