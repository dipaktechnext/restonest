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
        Schema::table('settings', function (Blueprint $table): void {
            $table->enum('metrial_manage_type', ['manual', 'auto'])->default('manual');
            $table->boolean('ebill_sent_whatsapp')->default(false);
            $table->enum('whatsapp_connect_access', ['anyone', 'only_me'])->default('anyone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn('metrial_manage_type');
            $table->dropColumn('ebill_sent_whatsapp');
            $table->dropColumn('whatsapp_connect_access');
        });
    }
};
