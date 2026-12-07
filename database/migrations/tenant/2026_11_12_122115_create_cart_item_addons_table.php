<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_item_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_item_id')->constrained('cart_items')->cascadeOnDelete();
            $table->foreignId('addon_id')->constrained('menu_addons')->cascadeOnDelete();
            $table->string('addon_name');
            $table->decimal('price', 10, 2);
            $table->timestamps();
            $table->index('cart_item_id');
            $table->index('addon_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_item_addons');
    }
};