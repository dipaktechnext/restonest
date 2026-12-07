<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
            $table->string('name');                       // "Half Plate", "Full Plate"
            $table->decimal('price', 10, 2);              // 200.00, 350.00
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index('menu_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_variants');
    }
};