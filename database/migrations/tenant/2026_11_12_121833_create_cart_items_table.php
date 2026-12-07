<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('carts')->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('menu_variants')->nullOnDelete();

            $table->string('menu_name');
            $table->string('variant_name')->nullable();

            $table->decimal('base_price', 10, 2)->default(0);
            $table->decimal('unit_price', 10, 2);
            $table->integer('quantity')->default(1);
            $table->decimal('addons_total', 10, 2)->default(0);
            $table->decimal('line_total', 10, 2);
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index('cart_id');
            $table->index('menu_id');
            $table->index('variant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};