<?php

use App\Models\Tenant;
use App\Models\User;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('shows platform metrics, subscription catalog data, and every linked restaurant user', function () {
    $admin = User::factory()->create(['is_master_admin' => true]);
    $priceId = subscriptionPriceId('economy', 'monthly');
    $restaurant = Tenant::withoutEvents(function (): Tenant {
        $tenant = new Tenant(['name' => 'Central Cafe']);
        $tenant->id = (string) Str::uuid();
        $tenant->save();

        return $tenant;
    });
    $owner = User::factory()->create([
        'name' => 'Central Owner',
        'email' => 'central-owner@example.test',
    ]);
    $staff = User::factory()->create([
        'name' => 'Central Staff',
        'email' => 'central-staff@example.test',
    ]);
    $restaurant->users()->attach([$owner->id, $staff->id]);

    $unassignedRestaurant = Tenant::withoutEvents(function (): Tenant {
        $tenant = new Tenant(['name' => 'Unassigned Cafe']);
        $tenant->id = (string) Str::uuid();
        $tenant->save();

        return $tenant;
    });
    $unassignedOwner = User::factory()->create([
        'name' => 'Unassigned Owner',
        'email' => 'unassigned-owner@example.test',
    ]);
    $unassignedRestaurant->users()->attach($unassignedOwner);

    app(SubscriptionService::class)->assignInitialPlan($restaurant, $priceId, $admin->id);

    $database = DB::connection(config('tenancy.database.central_connection'));
    $featureId = $database->table('subscription_features')->where('code', 'billing.whatsapp')->value('id');
    $database->table('tenant_feature_overrides')->insert([
        'tenant_id' => $restaurant->id,
        'subscription_feature_id' => $featureId,
        'value_json' => json_encode(true, JSON_THROW_ON_ERROR),
        'starts_at' => null,
        'ends_at' => null,
        'reason' => 'Temporary WhatsApp access',
        'granted_by' => $admin->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Overview')
        ->assertSee('Central Cafe')
        ->assertSee('Economy');

    $this->get(route('admin.restaurants.index'))
        ->assertOk()
        ->assertSee('Central Owner')
        ->assertSee('central-owner@example.test')
        ->assertSee('Central Staff')
        ->assertSee('central-staff@example.test');

    $this->get(route('admin.plans.index'))
        ->assertOk()
        ->assertSee('Plans & features')
        ->assertSee('Economy')
        ->assertSee('999.00')
        ->assertSee('Dashboard Access')
        ->assertSee('pos.dashboard')
        ->assertSee('Feature catalog');

    $this->get(route('admin.subscriptions.index'))
        ->assertOk()
        ->assertSee('All assignments')
        ->assertSee('Central Cafe')
        ->assertSee('central-owner@example.test')
        ->assertSee('central-staff@example.test')
        ->assertSee('Temporary WhatsApp access')
        ->assertSee('WhatsApp Billing')
        ->assertSee('1 event')
        ->assertSee('Unassigned Cafe')
        ->assertSee('unassigned-owner@example.test')
        ->assertDontSee($owner->password);
});

it('protects dashboard, plan, and subscription pages from non-admin accounts', function () {
    $adminRoutes = [
        route('admin.dashboard'),
        route('admin.plans.index'),
        route('admin.subscriptions.index'),
    ];

    foreach ($adminRoutes as $route) {
        $this->get($route)->assertRedirect(route('login'));
    }

    $user = User::factory()->create(['is_master_admin' => false]);

    foreach ($adminRoutes as $route) {
        $this->actingAs($user)->get($route)->assertForbidden();
    }
});
