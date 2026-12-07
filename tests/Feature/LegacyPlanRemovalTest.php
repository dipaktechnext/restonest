<?php

use App\Models\Tenant;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('does not seed or automatically assign a legacy plan', function () {
    $tenant = legacyPlanRemovalTestTenant('New Restaurant');

    seedSubscriptionCatalogForTests();

    $database = DB::connection(config('tenancy.database.central_connection'));

    expect($database->table('subscription_plans')->where('code', 'legacy')->exists())->toBeFalse()
        ->and($database->table('tenant_subscriptions')->where('tenant_id', $tenant->id)->exists())->toBeFalse();
});

it('removes legacy tenant access and catalog data while preserving paid subscriptions', function () {
    seedSubscriptionCatalogForTests();

    $database = DB::connection(config('tenancy.database.central_connection'));
    $legacyTenant = legacyPlanRemovalTestTenant('Legacy Restaurant');
    $paidTenant = legacyPlanRemovalTestTenant('Paid Restaurant');

    $legacyPlanId = $database->table('subscription_plans')->insertGetId([
        'code' => 'legacy',
        'name' => 'Grandfathered',
        'is_selectable' => false,
        'is_active' => true,
        'display_order' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $legacyVersionId = $database->table('subscription_plan_versions')->insertGetId([
        'subscription_plan_id' => $legacyPlanId,
        'version' => 1,
        'is_current' => true,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $legacyPriceId = $database->table('subscription_plan_prices')->insertGetId([
        'subscription_plan_version_id' => $legacyVersionId,
        'billing_cycle' => 'legacy',
        'amount_paise' => 0,
        'currency' => 'INR',
        'tax_mode' => 'exclusive',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $legacySubscriptionId = $database->table('tenant_subscriptions')->insertGetId([
        'tenant_id' => $legacyTenant->id,
        'subscription_plan_price_id' => $legacyPriceId,
        'status' => 'active',
        'starts_at' => now(),
        'ends_at' => null,
        'plan_name_snapshot' => 'Grandfathered',
        'billing_cycle_snapshot' => 'legacy',
        'amount_paise_snapshot' => 0,
        'currency' => 'INR',
        'tax_mode_snapshot' => 'exclusive',
        'assigned_by' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $database->table('subscription_events')->insert([
        'tenant_subscription_id' => $legacySubscriptionId,
        'event_type' => 'activated',
        'actor_id' => null,
        'previous_state' => null,
        'new_state' => json_encode(['status' => 'active'], JSON_THROW_ON_ERROR),
        'created_at' => now(),
    ]);

    $paidPriceId = subscriptionPriceId('economy', 'monthly');
    app(SubscriptionService::class)->assignInitialPlan($paidTenant, $paidPriceId, null);

    $migration = require database_path('migrations/2026_12_07_000001_remove_legacy_subscription_plan.php');
    $migration->up();

    expect($database->table('subscription_plans')->where('code', 'legacy')->exists())->toBeFalse()
        ->and($database->table('tenant_subscriptions')->where('tenant_id', $legacyTenant->id)->exists())->toBeFalse()
        ->and($database->table('subscription_events')->where('tenant_subscription_id', $legacySubscriptionId)->exists())->toBeFalse()
        ->and($database->table('tenant_subscriptions')->where('tenant_id', $paidTenant->id)->exists())->toBeTrue();
});

function legacyPlanRemovalTestTenant(string $name): Tenant
{
    return Tenant::withoutEvents(function () use ($name): Tenant {
        $tenant = new Tenant(['name' => $name]);
        $tenant->id = (string) Str::uuid();
        $tenant->save();

        return $tenant;
    });
}
