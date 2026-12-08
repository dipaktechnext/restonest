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
        Schema::create('material_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained()->cascadeOnDelete();
            $table->enum('transaction_type', ['stock in', 'stock out', 'return']);
            $table->enum('transaction_mode', ['auto', 'manual'])->default('manual');
            $table->string('item_name');
            $table->enum('unit_type', ['kg', 'gram', 'litere', 'ML', 'piece', 'packet']);
            $table->decimal('quantity', 12, 3);
            $table->date('transaction_date');
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['material_id', 'transaction_date']);
            $table->index(['material_id', 'transaction_type', 'transaction_date'], 'material_transactions_history_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_transactions');
    }
};
