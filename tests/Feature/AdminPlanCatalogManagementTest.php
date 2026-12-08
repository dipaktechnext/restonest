<?php

use App\Models\Tenant;
use App\Models\User;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('allows master admins to update a plan in place and applies feature changes to current subscribers', function () {
    seedSubscriptionCatalogForTests();

    $admin = User::factory()->create(['is_master_admin' => true]);
    $database = DB::connection(config('tenancy.database.central_connection'));
    $this->actingAs($admin)
        ->post(route('admin.features.store'), [
            'code' => 'inventory.forecast',
            'name' => 'Inventory Forecast',
            'category' => 'Inventory',
            'entitlement_type' => 'boolean',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.plans.index'));

    $forecastFeatureId = (int) $database->table('subscription_features')
        ->where('code', 'inventory.forecast')
        ->value('id');
    $whatsappFeatureId = (int) $database->table('subscription_features')
        ->where('code', 'billing.whatsapp')
        ->value('id');

    $this->actingAs($admin)
        ->post(route('admin.plans.store'), [
            'code' => 'starter_plus',
            'name' => 'Starter Plus',
            'display_order' => 4,
            'is_active' => '1',
            'is_selectable' => '1',
            'prices' => [
                'monthly' => ['amount' => '1250.00', 'currency' => 'INR', 'tax_mode' => 'exclusive'],
                'yearly' => ['amount' => '12000.00', 'currency' => 'INR', 'tax_mode' => 'inclusive'],
            ],
            'entitlements' => [
                'monthly' => [$forecastFeatureId => ['enabled' => '1']],
            ],
        ])
        ->assertRedirect(route('admin.plans.index'));

    $planId = (int) $database->table('subscription_plans')->where('code', 'starter_plus')->value('id');
    $firstMonthlyPriceId = (int) $database->table('subscription_plan_prices')
        ->where('subscription_plan_id', $planId)
        ->where('billing_cycle', 'monthly')
        ->value('id');

    expect($database->table('subscription_plan_prices')->where('id', $firstMonthlyPriceId)->value('amount_paise'))
        ->toBe(125000)
        ->and(json_decode(
            (string) $database->table('subscription_plan_entitlements')
                ->where('subscription_plan_price_id', $firstMonthlyPriceId)
                ->where('subscription_feature_id', $whatsappFeatureId)
                ->value('value_json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        ))->toBeFalse()
        ->and(json_decode(
            (string) $database->table('subscription_plan_entitlements')
                ->where('subscription_plan_price_id', $firstMonthlyPriceId)
                ->where('subscription_feature_id', $forecastFeatureId)
                ->value('value_json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        ))->toBeTrue();

    $tenant = Tenant::create(['name' => 'Plan Update Restaurant']);
    app(SubscriptionService::class)->assignInitialPlan($tenant, $firstMonthlyPriceId, null);
    $subscription = app(SubscriptionService::class)->activeSubscriptionFor($tenant->id);

    expect(app(SubscriptionService::class)->hasFeature($subscription, 'billing.whatsapp'))->toBeFalse();

    $this->actingAs($admin)
        ->put(route('admin.plans.update', $planId), [
            'name' => 'Starter Plus',
            'display_order' => 4,
            'is_active' => '1',
            'is_selectable' => '1',
            'prices' => [
                'monthly' => ['amount' => '1500.00', 'currency' => 'INR', 'tax_mode' => 'exclusive'],
                'yearly' => ['amount' => '14000.00', 'currency' => 'INR', 'tax_mode' => 'exclusive'],
            ],
            'entitlements' => [
                'monthly' => [
                    $whatsappFeatureId => ['enabled' => '1'],
                    $forecastFeatureId => ['enabled' => '1'],
                ],
                'yearly' => [
                    $whatsappFeatureId => ['enabled' => '1'],
                    $forecastFeatureId => ['enabled' => '1'],
                ],
            ],
        ])
        ->assertRedirect(route('admin.plans.index'));

    expect($database->table('subscription_plan_prices')->where('subscription_plan_id', $planId)->count())
        ->toBe(2)
        ->and($database->table('subscription_plan_prices')->where('id', $firstMonthlyPriceId)->value('amount_paise'))
        ->toBe(150000)
        ->and(json_decode(
            (string) $database->table('subscription_plan_entitlements')
                ->where('subscription_plan_price_id', $firstMonthlyPriceId)
                ->where('subscription_feature_id', $whatsappFeatureId)
                ->value('value_json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        ))->toBeTrue();

    $subscription = app(SubscriptionService::class)->activeSubscriptionFor($tenant->id);

    expect(app(SubscriptionService::class)->selectablePrice($firstMonthlyPriceId)?->amount_paise)
        ->toBe(150000)
        ->and($subscription->subscription_plan_price_id)->toBe($firstMonthlyPriceId)
        ->and($subscription->amount_paise_snapshot)->toBe(125000)
        ->and(app(SubscriptionService::class)->hasFeature($subscription, 'inventory.forecast'))->toBeTrue()
        ->and(app(SubscriptionService::class)->hasFeature($subscription, 'billing.whatsapp'))->toBeTrue();
});

it('allows master admins to add and deactivate catalog features', function () {
    seedSubscriptionCatalogForTests();

    $admin = User::factory()->create(['is_master_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.features.store'), [
            'code' => 'inventory.forecast',
            'name' => 'Inventory Forecast',
            'category' => 'Inventory',
            'entitlement_type' => 'limit',
            'description' => 'Forecast stock requirements.',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.plans.index'));

    $featureId = (int) DB::connection(config('tenancy.database.central_connection'))
        ->table('subscription_features')
        ->where('code', 'inventory.forecast')
        ->value('id');

    $this->actingAs($admin)
        ->put(route('admin.features.update', $featureId), [
            'name' => 'Stock Forecast',
            'category' => 'Inventory',
            'description' => 'Updated description.',
        ])
        ->assertRedirect(route('admin.plans.index'));

    $feature = DB::connection(config('tenancy.database.central_connection'))
        ->table('subscription_features')
        ->where('id', $featureId)
        ->first();

    expect($feature->code)->toBe('inventory.forecast')
        ->and($feature->name)->toBe('Stock Forecast')
        ->and($feature->entitlement_type)->toBe('limit')
        ->and($feature->is_active)->toBe(0);
});

it('allows master admins to delete catalog features and their access records', function () {
    seedSubscriptionCatalogForTests();

    $admin = User::factory()->create(['is_master_admin' => true]);
    $database = DB::connection(config('tenancy.database.central_connection'));
    $featureId = (int) $database->table('subscription_features')
        ->where('code', 'pos.dashboard')
        ->value('id');
    $tenant = Tenant::create(['name' => 'Feature Deletion Restaurant']);

    $database->table('tenant_feature_overrides')->insert([
        'tenant_id' => $tenant->id,
        'subscription_feature_id' => $featureId,
        'value_json' => json_encode(true, JSON_THROW_ON_ERROR),
        'starts_at' => null,
        'ends_at' => null,
        'reason' => 'Feature deletion test',
        'granted_by' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.plans.index'))
        ->assertOk()
        ->assertSee('Delete', false);

    $this->delete(route('admin.features.destroy', $featureId))
        ->assertRedirect(route('admin.plans.index'))
        ->assertSessionHas('status', 'Feature deleted from the catalog.');

    expect($database->table('subscription_features')->where('id', $featureId)->exists())->toBeFalse()
        ->and($database->table('subscription_plan_entitlements')->where('subscription_feature_id', $featureId)->exists())->toBeFalse()
        ->and($database->table('tenant_feature_overrides')->where('subscription_feature_id', $featureId)->exists())->toBeFalse();
});

it('stores numeric feature limits and validates their modes', function () {
    seedSubscriptionCatalogForTests();

    $admin = User::factory()->create(['is_master_admin' => true]);
    $database = DB::connection(config('tenancy.database.central_connection'));
    $featureId = (int) $database->table('subscription_features')
        ->where('code', 'tables.multiple')
        ->value('id');

    $this->actingAs($admin)
        ->post(route('admin.plans.store'), [
            'code' => 'table_limits',
            'name' => 'Table Limits',
            'display_order' => 5,
            'is_active' => '1',
            'is_selectable' => '1',
            'prices' => [
                'monthly' => ['amount' => '900.00', 'currency' => 'INR', 'tax_mode' => 'exclusive'],
            ],
            'entitlements' => [
                'monthly' => [
                    $featureId => ['mode' => 'limited', 'limit' => '5'],
                ],
            ],
        ])
        ->assertRedirect(route('admin.plans.index'));

    $planId = (int) $database->table('subscription_plans')->where('code', 'table_limits')->value('id');
    $priceId = (int) $database->table('subscription_plan_prices as prices')
        ->where('prices.subscription_plan_id', $planId)
        ->value('prices.id');

    expect(json_decode(
        (string) $database->table('subscription_plan_entitlements')
            ->where('subscription_plan_price_id', $priceId)
            ->where('subscription_feature_id', $featureId)
            ->value('value_json'),
        true,
        flags: JSON_THROW_ON_ERROR,
    ))->toBe(5);

    $this->actingAs($admin)
        ->get(route('admin.plans.index'))
        ->assertOk()
        ->assertSee('Up to 5')
        ->assertSee('Delete this plan')
        ->assertDontSee('Version ');

    expect(Schema::hasTable('subscription_plan_versions'))->toBeFalse()
        ->and(Schema::hasColumn('subscription_plan_prices', 'subscription_plan_id'))->toBeTrue();

    $this->actingAs($admin)
        ->post(route('admin.plans.store'), [
            'code' => 'invalid_table_limit',
            'name' => 'Invalid Table Limit',
            'display_order' => 6,
            'is_active' => '1',
            'is_selectable' => '1',
            'prices' => [
                'monthly' => ['amount' => '900.00', 'currency' => 'INR', 'tax_mode' => 'exclusive'],
            ],
            'entitlements' => [
                'monthly' => [
                    $featureId => ['mode' => 'limited', 'limit' => '0'],
                ],
            ],
        ])
        ->assertSessionHasErrors('entitlements.monthly.'.$featureId.'.limit');
});

it('updates feature access for subscriptions using retained inactive prices', function () {
    seedSubscriptionCatalogForTests();

    $admin = User::factory()->create(['is_master_admin' => true]);
    $database = DB::connection(config('tenancy.database.central_connection'));
    $planId = (int) $database->table('subscription_plans')->where('code', 'economy')->value('id');
    $monthlyPrice = $database->table('subscription_plan_prices')
        ->where('subscription_plan_id', $planId)
        ->where('billing_cycle', 'monthly')
        ->where('is_active', true)
        ->first();
    $yearlyPrice = $database->table('subscription_plan_prices')
        ->where('subscription_plan_id', $planId)
        ->where('billing_cycle', 'yearly')
        ->where('is_active', true)
        ->first();
    $historicalPriceId = $database->table('subscription_plan_prices')->insertGetId([
        'subscription_plan_id' => $planId,
        'billing_cycle' => 'monthly',
        'amount_paise' => 79900,
        'currency' => 'INR',
        'tax_mode' => 'exclusive',
        'is_active' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $whatsappFeatureId = (int) $database->table('subscription_features')
        ->where('code', 'billing.whatsapp')
        ->value('id');

    $database->table('subscription_plan_entitlements')->insert([
        'subscription_plan_price_id' => $historicalPriceId,
        'subscription_feature_id' => $whatsappFeatureId,
        'value_json' => json_encode(false, JSON_THROW_ON_ERROR),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $tenant = Tenant::create(['name' => 'Archived Price Restaurant']);
    $database->table('tenant_subscriptions')->insert([
        'tenant_id' => $tenant->id,
        'subscription_plan_price_id' => $historicalPriceId,
        'status' => 'active',
        'starts_at' => now(),
        'ends_at' => now()->addMonth(),
        'plan_name_snapshot' => 'Economy',
        'billing_cycle_snapshot' => 'monthly',
        'amount_paise_snapshot' => 79900,
        'currency' => 'INR',
        'tax_mode_snapshot' => 'exclusive',
        'assigned_by' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($admin)
        ->put(route('admin.plans.update', $planId), [
            'name' => 'Economy',
            'display_order' => 1,
            'is_active' => '1',
            'is_selectable' => '1',
            'prices' => [
                'monthly' => [
                    'amount' => number_format($monthlyPrice->amount_paise / 100, 2, '.', ''),
                    'currency' => $monthlyPrice->currency,
                    'tax_mode' => $monthlyPrice->tax_mode,
                ],
                'yearly' => [
                    'amount' => number_format($yearlyPrice->amount_paise / 100, 2, '.', ''),
                    'currency' => $yearlyPrice->currency,
                    'tax_mode' => $yearlyPrice->tax_mode,
                ],
            ],
            'entitlements' => [
                'monthly' => [$whatsappFeatureId => ['enabled' => '1']],
            ],
        ])
        ->assertRedirect(route('admin.plans.index'));

    $subscription = app(SubscriptionService::class)->activeSubscriptionFor($tenant->id);

    expect(app(SubscriptionService::class)->hasFeature($subscription, 'billing.whatsapp'))->toBeTrue()
        ->and($subscription->amount_paise_snapshot)->toBe(79900)
        ->and($database->table('subscription_plan_prices')->where('id', $historicalPriceId)->value('is_active'))->toBe(0);
});

it('deletes an unassigned plan and its catalog data', function () {
    seedSubscriptionCatalogForTests();

    $admin = User::factory()->create(['is_master_admin' => true]);
    $database = DB::connection(config('tenancy.database.central_connection'));
    $planId = (int) $database->table('subscription_plans')->where('code', 'economy')->value('id');
    $priceIds = $database->table('subscription_plan_prices')
        ->where('subscription_plan_id', $planId)
        ->pluck('id');

    expect($priceIds)->not->toBeEmpty();

    $this->actingAs($admin)
        ->delete(route('admin.plans.destroy', $planId))
        ->assertRedirect(route('admin.plans.index'))
        ->assertSessionHas('status', 'Subscription plan deleted.');

    expect($database->table('subscription_plans')->where('id', $planId)->exists())->toBeFalse()
        ->and($database->table('subscription_plan_prices')->whereIn('id', $priceIds)->exists())->toBeFalse()
        ->and($database->table('subscription_plan_entitlements')->whereIn('subscription_plan_price_id', $priceIds)->exists())->toBeFalse();
});

it('prevents deleting a plan with subscription history', function () {
    $priceId = subscriptionPriceId('economy', 'monthly');
    $database = DB::connection(config('tenancy.database.central_connection'));
    $planId = (int) $database->table('subscription_plans')->where('code', 'economy')->value('id');
    $admin = User::factory()->create(['is_master_admin' => true]);
    $tenant = Tenant::create(['name' => 'Plan History Restaurant']);

    try {
        app(SubscriptionService::class)->assignInitialPlan($tenant, $priceId, null);

        $this->actingAs($admin)
            ->delete(route('admin.plans.destroy', $planId))
            ->assertSessionHasErrors('plan');

        expect($database->table('subscription_plans')->where('id', $planId)->exists())->toBeTrue()
            ->and($database->table('tenant_subscriptions')->where('tenant_id', $tenant->id)->exists())->toBeTrue();
    } finally {
        $tenant->delete();
    }
});

it('protects catalog changes from non-admin users', function () {
    seedSubscriptionCatalogForTests();

    $user = User::factory()->create(['is_master_admin' => false]);

    $this->actingAs($user)
        ->post(route('admin.plans.store'), [])
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('admin.features.store'), [])
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('admin.features.destroy', 1))
        ->assertForbidden();
});
