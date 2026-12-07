<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $database = DB::connection(config('tenancy.database.central_connection'));

        $database->transaction(function () use ($database): void {
            $planIds = $database->table('subscription_plans')
                ->where('code', 'legacy')
                ->pluck('id');

            if ($planIds->isEmpty()) {
                return;
            }

            $schema = $database->getSchemaBuilder();
            if ($schema->hasTable('subscription_plan_versions')) {
                $versionIds = $database->table('subscription_plan_versions')
                    ->whereIn('subscription_plan_id', $planIds)
                    ->pluck('id');
                $priceIds = $database->table('subscription_plan_prices')
                    ->whereIn('subscription_plan_version_id', $versionIds)
                    ->pluck('id');
            } else {
                $versionIds = collect();
                $priceIds = $database->table('subscription_plan_prices')
                    ->whereIn('subscription_plan_id', $planIds)
                    ->pluck('id');
            }

            if ($priceIds->isNotEmpty()) {
                $subscriptionIds = $database->table('tenant_subscriptions')
                    ->whereIn('subscription_plan_price_id', $priceIds)
                    ->pluck('id');

                if ($subscriptionIds->isNotEmpty()) {
                    $database->table('subscription_events')
                        ->whereIn('tenant_subscription_id', $subscriptionIds)
                        ->delete();
                    $database->table('tenant_subscriptions')
                        ->whereIn('id', $subscriptionIds)
                        ->delete();
                }

                $database->table('subscription_plan_entitlements')
                    ->whereIn('subscription_plan_price_id', $priceIds)
                    ->delete();
                $database->table('subscription_plan_prices')
                    ->whereIn('id', $priceIds)
                    ->delete();
            }

            if ($schema->hasTable('subscription_plan_versions')) {
                $database->table('subscription_plan_versions')
                    ->whereIn('id', $versionIds)
                    ->delete();
            }
            $database->table('subscription_plans')
                ->whereIn('id', $planIds)
                ->delete();
        });
    }

    public function down(): void
    {
        // Revoked historical subscriptions cannot be safely restored.
    }
};
