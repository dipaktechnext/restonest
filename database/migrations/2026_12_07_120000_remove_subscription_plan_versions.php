<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connectionName = config('tenancy.database.central_connection');
        $database = DB::connection($connectionName);
        $schema = Schema::connection($connectionName);

        if (! $schema->hasTable('subscription_plan_versions')) {
            return;
        }

        $schema->table('subscription_plan_prices', function (Blueprint $table): void {
            $table->foreignId('subscription_plan_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->cascadeOnDelete();
        });

        $versions = $database->table('subscription_plan_versions')
            ->get(['id', 'subscription_plan_id', 'is_current', 'is_active']);

        foreach ($versions as $version) {
            $updates = ['subscription_plan_id' => $version->subscription_plan_id];
            if (! $version->is_current || ! $version->is_active) {
                $updates['is_active'] = false;
            }

            $database->table('subscription_plan_prices')
                ->where('subscription_plan_version_id', $version->id)
                ->update($updates);
        }

        if ($database->table('subscription_plan_prices')->whereNull('subscription_plan_id')->exists()) {
            throw new RuntimeException('Some subscription prices could not be linked to a plan.');
        }

        $schema->table('subscription_plan_prices', function (Blueprint $table): void {
            $table->dropForeign(['subscription_plan_version_id']);
            $table->dropUnique('plan_price_version_cycle_unique');
            $table->dropColumn('subscription_plan_version_id');
        });
        $schema->drop('subscription_plan_versions');
    }

    public function down(): void
    {
        $connectionName = config('tenancy.database.central_connection');
        $database = DB::connection($connectionName);
        $schema = Schema::connection($connectionName);

        if (! $schema->hasTable('subscription_plan_prices')
            || ! $schema->hasColumn('subscription_plan_prices', 'subscription_plan_id')) {
            return;
        }

        $schema->create('subscription_plan_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->boolean('is_current')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['subscription_plan_id', 'version']);
        });

        $schema->table('subscription_plan_prices', function (Blueprint $table): void {
            $table->foreignId('subscription_plan_version_id')
                ->nullable()
                ->after('id');
        });

        $plans = $database->table('subscription_plans')->orderBy('id')->get(['id']);
        foreach ($plans as $plan) {
            $versionNumber = 1;
            $currentVersionId = $database->table('subscription_plan_versions')->insertGetId([
                'subscription_plan_id' => $plan->id,
                'version' => $versionNumber,
                'is_current' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $prices = $database->table('subscription_plan_prices')
                ->where('subscription_plan_id', $plan->id)
                ->orderBy('id')
                ->get(['id', 'is_active']);

            foreach ($prices->where('is_active', true) as $price) {
                $database->table('subscription_plan_prices')
                    ->where('id', $price->id)
                    ->update(['subscription_plan_version_id' => $currentVersionId]);
            }

            foreach ($prices->where('is_active', false) as $price) {
                $versionNumber++;
                $versionId = $database->table('subscription_plan_versions')->insertGetId([
                    'subscription_plan_id' => $plan->id,
                    'version' => $versionNumber,
                    'is_current' => false,
                    'is_active' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $database->table('subscription_plan_prices')
                    ->where('id', $price->id)
                    ->update(['subscription_plan_version_id' => $versionId]);
            }
        }

        if ($database->table('subscription_plan_prices')->whereNull('subscription_plan_version_id')->exists()) {
            throw new RuntimeException('Some subscription prices could not be linked to a restored plan version.');
        }

        $schema->table('subscription_plan_prices', function (Blueprint $table): void {
            $table->dropForeign(['subscription_plan_id']);
            $table->dropColumn('subscription_plan_id');
            $table->foreign('subscription_plan_version_id')
                ->references('id')
                ->on('subscription_plan_versions')
                ->cascadeOnDelete();
            $table->unique(
                ['subscription_plan_version_id', 'billing_cycle'],
                'plan_price_version_cycle_unique',
            );
        });
    }
};
