// database/migrations/xxxx_create_tables_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tables', function (Blueprint $table) {
            $table->id();
            $table->string('table_number', 50)->unique();
            $table->string('name')->nullable();
            $table->integer('seating_capacity')->default(2);   // 2, 4, 6, 8
            $table->string('status')->default('available');
            $table->timestamps();
            $table->softDeletes();
            $table->index('status');
            $table->index('seating_capacity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tables');
    }
};