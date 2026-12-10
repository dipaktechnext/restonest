<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table): void {
            $table->unsignedBigInteger('purchase_ref_id')->nullable();
        });

        $connection = DB::connection('tenant');

        foreach ($connection->table('purchase_items')->orderBy('id')->get(['id', 'purchase_id']) as $item) {
            $purchaseId = $connection->table('purchases')
                ->where('purchase_id', $item->purchase_id)
                ->value('id');

            if ($purchaseId === null) {
                throw new RuntimeException('A purchase item references a purchase that does not exist.');
            }

            $connection->table('purchase_items')
                ->where('id', $item->id)
                ->update(['purchase_ref_id' => $purchaseId]);
        }

        Schema::table('purchase_items', function (Blueprint $table): void {
            $table->dropForeign(['purchase_id']);
            $table->dropIndex('purchase_items_purchase_id_material_id_index');
            $table->dropColumn('purchase_id');
        });

        Schema::table('purchase_items', function (Blueprint $table): void {
            $table->renameColumn('purchase_ref_id', 'purchase_id');
        });

        Schema::table('purchase_items', function (Blueprint $table): void {
            $table->foreign('purchase_id')->references('id')->on('purchases')->cascadeOnDelete();
            $table->index(['purchase_id', 'material_id']);
        });

        $purchases = $connection->table('purchases')->orderBy('purchase_date')->orderBy('id')->get(['id', 'purchase_date']);
        foreach ($purchases as $purchase) {
            $connection->table('purchases')
                ->where('id', $purchase->id)
                ->update(['purchase_id' => 'TMP-'.Str::uuid()]);
        }

        $dailySequences = [];
        foreach ($purchases as $purchase) {
            $date = str_replace('-', '', $purchase->purchase_date);
            $dailySequences[$date] = ($dailySequences[$date] ?? 0) + 1;
            $connection->table('purchases')
                ->where('id', $purchase->id)
                ->update([
                    'purchase_id' => 'PUR-'.$date.'-'.str_pad((string) $dailySequences[$date], 3, '0', STR_PAD_LEFT),
                ]);
        }

        Schema::table('purchases', function (Blueprint $table): void {
            $table->index('purchase_date');
        });

        Schema::table('material_transactions', function (Blueprint $table): void {
            $table->foreignId('purchase_id')
                ->nullable()
                ->after('material_id')
                ->constrained('purchases')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('material_transactions', function (Blueprint $table): void {
            $table->dropForeign(['purchase_id']);
            $table->dropColumn('purchase_id');
        });

        Schema::table('purchase_items', function (Blueprint $table): void {
            $table->string('purchase_ref_id')->nullable();
        });

        $connection = DB::connection('tenant');

        foreach ($connection->table('purchase_items')->orderBy('id')->get(['id', 'purchase_id']) as $item) {
            $purchaseId = $connection->table('purchases')
                ->where('id', $item->purchase_id)
                ->value('purchase_id');

            if ($purchaseId === null) {
                throw new RuntimeException('A purchase item references a purchase that does not exist.');
            }

            $connection->table('purchase_items')
                ->where('id', $item->id)
                ->update(['purchase_ref_id' => $purchaseId]);
        }

        Schema::table('purchase_items', function (Blueprint $table): void {
            $table->dropForeign(['purchase_id']);
            $table->dropIndex('purchase_items_purchase_id_material_id_index');
            $table->dropColumn('purchase_id');
        });

        Schema::table('purchase_items', function (Blueprint $table): void {
            $table->renameColumn('purchase_ref_id', 'purchase_id');
        });

        Schema::table('purchase_items', function (Blueprint $table): void {
            $table->foreign('purchase_id')
                ->references('purchase_id')
                ->on('purchases')
                ->cascadeOnDelete();
            $table->index(['purchase_id', 'material_id']);
        });

        Schema::table('purchases', function (Blueprint $table): void {
            $table->dropIndex('purchases_purchase_date_index');
        });
    }
};
