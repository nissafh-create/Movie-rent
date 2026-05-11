<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Adds payment tracking fields to rentals:
     * - total_price: computed when the movie is returned (days × price_per_day)
     * - payment_status: tracks whether the rental has been paid for
     */
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->decimal('total_price', 8, 2)->nullable()->after('status');
            $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid')->after('total_price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('rentals', function (Blueprint $table) {
            $table->dropColumn(['total_price', 'payment_status']);
        });
    }
};
