<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('name');
            $table->string('image')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->enum('type', ['VEG', 'NONVEG'])->default('VEG');
            $table->boolean('is_available')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index('category_id');
            
            $table->index('is_available');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};