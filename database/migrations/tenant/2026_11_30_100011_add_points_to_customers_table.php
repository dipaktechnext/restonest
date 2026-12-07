<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('points', 15, 2)->default(0);
        });

        DB::table('customers')->update([
            'points' => DB::raw("(SELECT COALESCE(SUM(CASE WHEN customer_rewards.entry_type = 'Credit' THEN customer_rewards.points ELSE -customer_rewards.points END), 0) FROM customer_rewards WHERE customer_rewards.customer_id = customers.id)"),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('points');
        });
    }
};
