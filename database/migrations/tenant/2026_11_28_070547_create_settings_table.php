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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('business_name')->unique();
            $table->string('business_email')->unique();
            $table->string('business_phone')->nullable();
            $table->string('business_address')->nullable();
            $table->string('business_logo')->nullable();
            $table->string('business_gst')->nullable();
            $table->string('business_hsn_code')->nullable();
            $table->string('show_business_name')->nullable();
            $table->string('show_business_email')->nullable();
            $table->string('show_business_phone')->nullable();
            $table->string('show_business_address')->nullable();
            $table->string('show_business_logo')->nullable();
            $table->string('show_business_gst')->nullable();
            $table->string('show_business_hsn_code')->nullable();
            $table->string('clp_minimum_spend')->default(0);
            $table->string('clp_reward_per_points_value')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
