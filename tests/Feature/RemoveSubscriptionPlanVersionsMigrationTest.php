<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('preserves assigned prices and entitlements while converting versioned plan data', function () {
    $connectionName = 'plan_version_migration_test';
    $previousCentralConnection = config('tenancy.database.central_connection');

    config([
        'database.connections.'.$connectionName => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
        'tenancy.database.central_connection' => $connectionName,
    ]);

    DB::purge($connectionName);

    try {
        $database = DB::connection($connectionName);
        $schema = Schema::connection($connectionName);

        $schema->create('subscription_plans', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 60)->unique();
        });
        $schema->create('subscription_plan_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->boolean('is_current')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['subscription_plan_id', 'version']);
        });
        $schema->create('subscription_plan_prices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_plan_version_id')->constrained()->cascadeOnDelete();
            $table->string('billing_cycle', 16);
            $table->unsignedInteger('amount_paise');
            $table->char('currency', 3)->default('INR');
            $table->string('tax_mode', 16)->default('exclusive');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(
                ['subscription_plan_version_id', 'billing_cycle'],
                'plan_price_version_cycle_unique',
            );
        });
        $schema->create('subscription_plan_entitlements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_plan_price_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('subscription_feature_id');
            $table->json('value_json');
            $table->timestamps();
        });
        $schema->create('tenant_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subscription_plan_price_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount_paise_snapshot');
        });

        $planId = $database->table('subscription_plans')->insertGetId(['code' => 'economy']);
        $currentVersionId = $database->table('subscription_plan_versions')->insertGetId([
            'subscription_plan_id' => $planId,
            'version' => 1,
            'is_current' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $historicalVersionId = $database->table('subscription_plan_versions')->insertGetId([
            'subscription_plan_id' => $planId,
            'version' => 2,
            'is_current' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $database->table('subscription_plan_prices')->insert([
            [
                'subscription_plan_version_id' => $currentVersionId,
                'billing_cycle' => 'monthly',
                'amount_paise' => 99900,
                'currency' => 'INR',
                'tax_mode' => 'exclusive',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'subscription_plan_version_id' => $historicalVersionId,
                'billing_cycle' => 'monthly',
                'amount_paise' => 79900,
                'currency' => 'INR',
                'tax_mode' => 'exclusive',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        $prices = $database->table('subscription_plan_prices')->orderBy('id')->get();
        $currentPriceId = $prices[0]->id;
        $historicalPriceId = $prices[1]->id;
        $database->table('subscription_plan_entitlements')->insert([
            'subscription_plan_price_id' => $historicalPriceId,
            'subscription_feature_id' => 1,
            'value_json' => json_encode(true, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $subscriptionId = $database->table('tenant_subscriptions')->insertGetId([
            'subscription_plan_price_id' => $historicalPriceId,
            'amount_paise_snapshot' => 79900,
        ]);

        $migration = require database_path('migrations/2026_12_07_120000_remove_subscription_plan_versions.php');
        $migration->up();

        expect($schema->hasTable('subscription_plan_versions'))->toBeFalse()
            ->and($database->table('subscription_plan_prices')->where('id', $currentPriceId)->value('subscription_plan_id'))->toBe($planId)
            ->and($database->table('subscription_plan_prices')->where('id', $currentPriceId)->value('is_active'))->toBe(1)
            ->and($database->table('subscription_plan_prices')->where('id', $historicalPriceId)->value('subscription_plan_id'))->toBe($planId)
            ->and($database->table('subscription_plan_prices')->where('id', $historicalPriceId)->value('is_active'))->toBe(0)
            ->and($database->table('tenant_subscriptions')->where('id', $subscriptionId)->value('subscription_plan_price_id'))->toBe($historicalPriceId)
            ->and($database->table('tenant_subscriptions')->where('id', $subscriptionId)->value('amount_paise_snapshot'))->toBe(79900)
            ->and(json_decode(
                (string) $database->table('subscription_plan_entitlements')
                    ->where('subscription_plan_price_id', $historicalPriceId)
                    ->value('value_json'),
                true,
                flags: JSON_THROW_ON_ERROR,
            ))->toBeTrue();
    } finally {
        DB::disconnect($connectionName);
        DB::purge($connectionName);
        config(['tenancy.database.central_connection' => $previousCentralConnection]);
    }
});
