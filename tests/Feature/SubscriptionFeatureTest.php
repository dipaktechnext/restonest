<?php

use App\Models\Settings;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('denies restaurant login and existing tokens when the subscription is missing', function () {
    $tenant = Tenant::create(['name' => 'Unsubscribed Restaurant']);

    try {
        $user = User::factory()->create([
            'email' => 'unsubscribed@example.test',
            'password' => 'correct-password',
        ]);
        $tenant->users()->attach($user);
        $token = $user->createToken('POS tablet', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertForbidden()
            ->assertJsonPath('message', 'This restaurant does not have an active subscription.');

        $this->withToken($token)
            ->getJson('/api/restaurant')
            ->assertForbidden()
            ->assertJsonPath('message', 'This restaurant does not have an active subscription.');
    } finally {
        $tenant->delete();
    }
});

it('returns active package entitlements and forbids unavailable WhatsApp billing', function () {
    $priceId = subscriptionPriceId('economy', 'monthly');
    $tenant = Tenant::create(['name' => 'Economy Restaurant']);

    try {
        app(SubscriptionService::class)->assignInitialPlan($tenant, $priceId, null);
        $user = User::factory()->create();
        $tenant->users()->attach($user);
        $token = $user->createToken('POS tablet', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        $subscription = $this->withToken($token)
            ->getJson('/api/subscription')
            ->assertOk()
            ->json('data');

        expect($subscription['plan'])->toBe('Economy')
            ->and($subscription['billing_cycle'])->toBe('monthly')
            ->and($subscription['features']['orders.tracking'])->toBeTrue()
            ->and($subscription['features']['billing.whatsapp'])->toBeFalse();

        $this->withToken($token)
            ->postJson('/api/whatsapp-billing/test', [])
            ->assertForbidden()
            ->assertJsonPath('errors.feature.0', 'billing.whatsapp');

        $this->withToken($token)
            ->getJson('/api/categories')
            ->assertOk();

        $this->withToken($token)
            ->putJson('/api/cart/1/tax', ['tax_percent' => 5])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tax_percent');

        $settingsId = $tenant->run(fn (): int => (int) Settings::query()->create([
            'business_name' => 'Economy Restaurant',
            'business_email' => 'economy@example.test',
        ])->getKey());

        $this->withToken($token)
            ->putJson('/api/settings/'.$settingsId, ['business_gst' => 'GSTIN-123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('business_gst');
    } finally {
        $tenant->delete();
    }
});

it('limits economy restaurants to one dining table and captain', function () {
    $priceId = subscriptionPriceId('economy', 'monthly');
    $tenant = Tenant::create(['name' => 'Single Table Restaurant']);

    try {
        app(SubscriptionService::class)->assignInitialPlan($tenant, $priceId, null);
        $user = User::factory()->create();
        $tenant->users()->attach($user);
        $token = $user->createToken('POS tablet', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/tables', [
                'table_number' => 'T-01',
                'name' => 'Table 01',
                'seating_capacity' => 4,
            ])
            ->assertCreated();

        $this->withToken($token)
            ->postJson('/api/tables', [
                'table_number' => 'T-02',
                'name' => 'Table 02',
                'seating_capacity' => 4,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('table_number');

        $this->withToken($token)
            ->postJson('/api/waiter', [
                'name' => 'First Captain',
                'phone' => '5550001001',
            ])
            ->assertCreated();

        $this->withToken($token)
            ->postJson('/api/waiter', [
                'name' => 'Second Captain',
                'phone' => '5550001002',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    } finally {
        $tenant->delete();
    }
});

it('blocks new and existing API tokens after a subscription expires', function () {
    $priceId = subscriptionPriceId('economy', 'yearly');
    $tenant = Tenant::create(['name' => 'Expired Restaurant']);

    try {
        app(SubscriptionService::class)->assignInitialPlan($tenant, $priceId, null);
        $user = User::factory()->create([
            'email' => 'expired@example.test',
            'password' => 'correct-password',
        ]);
        $tenant->users()->attach($user);
        $token = $user->createToken('POS tablet', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        DB::connection(config('tenancy.database.central_connection'))
            ->table('tenant_subscriptions')
            ->where('tenant_id', $tenant->id)
            ->update(['ends_at' => now()->subSecond()]);

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertForbidden()
            ->assertJsonPath('message', 'This restaurant does not have an active subscription.');

        $this->withToken($token)
            ->getJson('/api/restaurant')
            ->assertForbidden()
            ->assertJsonPath('message', 'This restaurant does not have an active subscription.');
    } finally {
        $tenant->delete();
    }
});

it('denies additional users on a plan without multiple user login', function () {
    $priceId = subscriptionPriceId('economy', 'monthly');
    $tenant = Tenant::create(['name' => 'Single User Restaurant']);

    try {
        app(SubscriptionService::class)->assignInitialPlan($tenant, $priceId, null);
        $owner = User::factory()->create(['tenant_id' => $tenant->id]);
        $additionalUser = User::factory()->create();
        $tenant->users()->attach([$owner->id, $additionalUser->id]);
        $additionalUserToken = $additionalUser
            ->createToken('POS tablet', ['*', 'tenant:'.$tenant->id])
            ->plainTextToken;

        $this->postJson('/api/login', [
            'email' => $additionalUser->email,
            'password' => 'password',
        ])->assertForbidden()
            ->assertJsonPath('message', 'The active subscription does not include multiple user logins.');

        $this->withToken($additionalUserToken)
            ->getJson('/api/restaurant')
            ->assertForbidden()
            ->assertJsonPath('message', 'The active subscription does not include multiple user logins.');
    } finally {
        $tenant->delete();
    }
});

it('enforces configured numeric table and captain limits', function () {
    $priceId = subscriptionPriceId('economy', 'monthly');
    $database = DB::connection(config('tenancy.database.central_connection'));

    foreach (['tables.multiple', 'staff.multiple_captains'] as $featureCode) {
        $featureId = (int) $database->table('subscription_features')->where('code', $featureCode)->value('id');
        $database->table('subscription_plan_entitlements')
            ->where('subscription_plan_price_id', $priceId)
            ->where('subscription_feature_id', $featureId)
            ->update(['value_json' => json_encode(2, JSON_THROW_ON_ERROR)]);
    }

    $tenant = Tenant::create(['name' => 'Limited Capacity Restaurant']);

    try {
        app(SubscriptionService::class)->assignInitialPlan($tenant, $priceId, null);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);
        $tenant->users()->attach($user);
        $token = $user->createToken('POS tablet', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        foreach (['T-01', 'T-02'] as $number) {
            $this->withToken($token)
                ->postJson('/api/tables', [
                    'table_number' => $number,
                    'name' => 'Table '.$number,
                    'seating_capacity' => 4,
                ])
                ->assertCreated();
        }

        $this->withToken($token)
            ->postJson('/api/tables', [
                'table_number' => 'T-03',
                'name' => 'Table 03',
                'seating_capacity' => 4,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('table_number');

        foreach (['Captain One', 'Captain Two'] as $index => $name) {
            $this->withToken($token)
                ->postJson('/api/waiter', [
                    'name' => $name,
                    'phone' => '555000200'.($index + 1),
                ])
                ->assertCreated();
        }

        $this->withToken($token)
            ->postJson('/api/waiter', [
                'name' => 'Captain Three',
                'phone' => '5550002003',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    } finally {
        $tenant->delete();
    }
});

it('enforces configured numeric linked-user limits for login and existing tokens', function () {
    $priceId = subscriptionPriceId('economy', 'monthly');
    $database = DB::connection(config('tenancy.database.central_connection'));
    $featureId = (int) $database->table('subscription_features')
        ->where('code', 'users.multiple_login')
        ->value('id');
    $database->table('subscription_plan_entitlements')
        ->where('subscription_plan_price_id', $priceId)
        ->where('subscription_feature_id', $featureId)
        ->update(['value_json' => json_encode(2, JSON_THROW_ON_ERROR)]);

    $tenant = Tenant::create(['name' => 'Two User Restaurant']);

    try {
        app(SubscriptionService::class)->assignInitialPlan($tenant, $priceId, null);
        $owner = User::factory()->create(['tenant_id' => $tenant->id]);
        $secondUser = User::factory()->create();
        $tenant->users()->attach([$owner->id, $secondUser->id]);

        $this->postJson('/api/login', [
            'email' => $secondUser->email,
            'password' => 'password',
        ])->assertCreated();
        $secondUserToken = $secondUser->createToken('POS tablet', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        $thirdUser = User::factory()->create();
        $tenant->users()->attach($thirdUser);
        $thirdUserToken = $thirdUser->createToken('POS tablet', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        $this->postJson('/api/login', [
            'email' => $thirdUser->email,
            'password' => 'password',
        ])->assertForbidden()
            ->assertJsonPath('message', 'The active subscription does not include multiple user logins.');

        $this->withToken($thirdUserToken)
            ->getJson('/api/restaurant')
            ->assertForbidden()
            ->assertJsonPath('message', 'The active subscription does not include multiple user logins.');

        $this->withToken($secondUserToken)
            ->getJson('/api/restaurant')
            ->assertForbidden()
            ->assertJsonPath('message', 'The active subscription does not include multiple user logins.');
    } finally {
        $tenant->delete();
    }
});
