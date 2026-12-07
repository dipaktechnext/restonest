<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_id')->constrained('tables')->cascadeOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone', 20)->nullable();
            $table->text('customer_notes')->nullable();
            $table->date('reservation_date');
            $table->time('reservation_from_time');
            $table->time('reservation_to_time');
            $table->unsignedInteger('number_of_guests');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};