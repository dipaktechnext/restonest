<?php

use App\Models\User;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('allows master admins to create and revise plans without changing earlier price versions', function () {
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
    $firstVersionId = (int) $database->table('subscription_plan_versions')
        ->where('subscription_plan_id', $planId)
        ->where('is_current', true)
        ->value('id');
    $firstMonthlyPriceId = (int) $database->table('subscription_plan_prices')
        ->where('subscription_plan_version_id', $firstVersionId)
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

    $currentVersionId = (int) $database->table('subscription_plan_versions')
        ->where('subscription_plan_id', $planId)
        ->where('is_current', true)
        ->value('id');
    $currentMonthlyPriceId = (int) $database->table('subscription_plan_prices')
        ->where('subscription_plan_version_id', $currentVersionId)
        ->where('billing_cycle', 'monthly')
        ->value('id');

    expect($database->table('subscription_plan_versions')->where('subscription_plan_id', $planId)->count())
        ->toBe(2)
        ->and($database->table('subscription_plan_versions')->where('id', $firstVersionId)->value('is_current'))
        ->toBe(0)
        ->and($database->table('subscription_plan_prices')->where('id', $firstMonthlyPriceId)->value('amount_paise'))
        ->toBe(125000)
        ->and(json_decode(
            (string) $database->table('subscription_plan_entitlements')
                ->where('subscription_plan_price_id', $currentMonthlyPriceId)
                ->where('subscription_feature_id', $whatsappFeatureId)
                ->value('value_json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        ))->toBeTrue();

    expect(app(SubscriptionService::class)->selectablePrice($firstMonthlyPriceId))
        ->toBeNull()
        ->and(app(SubscriptionService::class)->selectablePrice($currentMonthlyPriceId)?->amount_paise)
        ->toBe(150000)
        ->and(app(SubscriptionService::class)->hasFeature(
            (object) [
                'tenant_id' => 'catalog-feature-test',
                'subscription_plan_price_id' => $currentMonthlyPriceId,
            ],
            'inventory.forecast',
        ))->toBeTrue();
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
        ->join('subscription_plan_versions as versions', 'versions.id', '=', 'prices.subscription_plan_version_id')
        ->where('versions.subscription_plan_id', $planId)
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
        ->assertSee('Up to 5');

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

it('protects catalog changes from non-admin users', function () {
    seedSubscriptionCatalogForTests();

    $user = User::factory()->create(['is_master_admin' => false]);

    $this->actingAs($user)
        ->post(route('admin.plans.store'), [])
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('admin.features.store'), [])
        ->assertForbidden();
});
