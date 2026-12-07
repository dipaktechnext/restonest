<?php

use App\Jobs\CreateRestaurant;
use App\Mail\RestaurantCreationOtp;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Restaurant\RestaurantService;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('creates a central master admin from secret console prompts', function () {
    $this->artisan('app:create-master-admin')
        ->expectsQuestion('Email address', 'admin@example.test')
        ->expectsQuestion('Name', 'Master Admin')
        ->expectsQuestion('Password', 'a-long-test-password')
        ->expectsQuestion('Confirm password', 'a-long-test-password')
        ->assertSuccessful();

    $user = User::query()->where('email', 'admin@example.test')->firstOrFail();

    expect($user->is_master_admin)->toBeTrue()
        ->and(Hash::check('a-long-test-password', $user->password))->toBeTrue();
});

it('authenticates API tokens against the central user database', function () {
    $tenant = createTenantRecord();
    $user = User::factory()->create([
        'email' => 'owner@example.test',
        'password' => 'correct-password',
    ]);
    $tenant->users()->attach($user);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonPath('data.user.email', $user->email)
        ->assertJsonPath('data.tenant_id', $tenant->id)
        ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'email']]]);

    $this->assertDatabaseCount('personal_access_tokens', 1);
});

it('revokes previous API tokens after a successful login', function () {
    $tenant = createTenantRecord();
    $user = User::factory()->create([
        'email' => 'owner@example.test',
        'password' => 'correct-password',
    ]);
    $tenant->users()->attach($user);

    $previousToken = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ])->assertCreated()->json('data.token');

    $newToken = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ])->assertCreated()->json('data.token');

    Auth::forgetGuards();

    $this->withToken($previousToken)
        ->getJson('/api/restaurant')
        ->assertUnauthorized();

    Auth::forgetGuards();

    $this->withToken($newToken)
        ->getJson('/api/restaurant')
        ->assertOk();

    $this->assertDatabaseCount('personal_access_tokens', 1);
});

it('revokes the authenticated API token on logout', function () {
    $user = User::factory()->create();
    $token = $user->createToken('POS tablet')->plainTextToken;

    $this->withToken($token)
        ->deleteJson('/api/auth/token')
        ->assertOk()
        ->assertJsonPath('message', 'Token revoked successfully.')
        ->assertJsonPath('data', null);

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('rejects invalid API credentials without issuing a token', function () {
    $user = User::factory()->create([
        'email' => 'owner@example.test',
        'password' => 'correct-password',
    ]);

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'incorrect-password',
    ])->assertUnauthorized();

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('keeps existing API tokens when a login attempt fails', function () {
    $tenant = createTenantRecord();
    $user = User::factory()->create([
        'email' => 'owner@example.test',
        'password' => 'correct-password',
    ]);
    $tenant->users()->attach($user);

    $existingToken = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ])->assertCreated()->json('data.token');

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'incorrect-password',
    ])->assertUnauthorized();

    Auth::forgetGuards();

    $this->withToken($existingToken)
        ->getJson('/api/restaurant')
        ->assertOk();

    $this->assertDatabaseCount('personal_access_tokens', 1);
});

it('requires a tenant-scoped bearer token for restaurant API access', function () {
    $this->getJson('/api/restaurant')->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/restaurant')->assertForbidden();
});

it('does not issue a token when the user has no restaurant', function () {
    $user = User::factory()->create([
        'password' => 'correct-password',
    ]);

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ])
        ->assertNotFound();

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('does not issue a token when the user has multiple restaurants', function () {
    $firstTenant = createTenantRecord();
    $secondTenant = createTenantRecord();
    $user = User::factory()->create([
        'email' => 'owner@example.test',
        'password' => 'correct-password',
    ]);
    $firstTenant->users()->attach($user);
    $secondTenant->users()->attach($user);

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ])->assertConflict()
        ->assertJsonPath('message', 'Multiple restaurants are associated with this account.');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('initializes the selected restaurant from the bearer token and restores central context', function () {
    $tenant = createTenantRecord();
    $user = User::factory()->create();
    $tenant->users()->attach($user);

    $tokenResponse = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $tokenResponse->assertCreated()
        ->assertJsonPath('data.tenant_id', $tenant->id);

    $this->withToken($tokenResponse->json('data.token'))
        ->getJson('/api/restaurant')
        ->assertOk()
        ->assertJsonPath('data.id', $tenant->id)
        ->assertJsonPath('data.name', $tenant->name);

    expect(tenancy()->initialized)->toBeFalse();
});

it('hides a restaurant when a token holder is no longer a member', function () {
    $tenant = createTenantRecord();
    $user = User::factory()->create();
    $token = $user->createToken('POS tablet', ['*', 'tenant:'.$tenant->id])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/restaurant')
        ->assertNotFound();

    expect(tenancy()->initialized)->toBeFalse();
});

it('lists only restaurants assigned to the authenticated user', function () {
    $assignedTenant = createTenantRecord();
    createTenantRecord();
    $user = User::factory()->create();
    $assignedTenant->users()->attach($user);

    Sanctum::actingAs($user);

    $this->getJson('/api/restaurants')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $assignedTenant->id)
        ->assertJsonPath('data.0.name', $assignedTenant->name);
});

it('allows only master admins into the restaurant administration page', function () {
    $this->get('/admin/restaurants')->assertRedirect(route('login'));

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin/restaurants')
        ->assertForbidden();
});

it('authenticates master admins through the central web guard', function () {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => 'a-long-test-password',
    ]);
    $admin->forceFill(['is_master_admin' => true])->save();

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'a-long-test-password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
});

it('rejects non-master accounts through the web login', function () {
    $user = User::factory()->create([
        'email' => 'user@example.test',
        'password' => 'a-long-test-password',
    ]);

    $this->from('/login')
        ->post('/login', [
            'email' => $user->email,
            'password' => 'a-long-test-password',
        ])
        ->assertRedirectBackWithErrors([
            'email' => 'This account does not have master admin access.',
        ]);

    $this->assertGuest();
});

it('provisions every POS table in a new restaurant database and assigns its owner', function () {
    Mail::fake();
    Queue::fake([CreateRestaurant::class]);
    config()->set('services.platform_owner.email', 'dipak.technext@gmail.com');
    $admin = User::factory()->create();
    $admin->forceFill(['is_master_admin' => true])->save();
    $economyMonthlyPriceId = subscriptionPriceId('economy', 'monthly');

    try {
        $this->actingAs($admin)->post('/admin/restaurants', [
            'name' => 'Harbor Restaurant',
            'owner_name' => 'Restaurant Owner',
            'owner_email' => 'restaurant-owner@example.test',
            'owner_password' => 'a-long-owner-password',
            'owner_password_confirmation' => 'a-long-owner-password',
            'plan_price_id' => $economyMonthlyPriceId,
        ])->assertRedirect(route('admin.restaurants.verify'));

        $otp = null;
        Mail::assertSent(RestaurantCreationOtp::class, function (RestaurantCreationOtp $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return $mail->hasTo('dipak.technext@gmail.com');
        });

        $this->from(route('admin.restaurants.verify'))
            ->post(route('admin.restaurants.verify.store'), ['otp' => $otp])
            ->assertRedirect(route('admin.restaurants.index'))
            ->assertSessionHas('status', 'Restaurant setup has been queued. The owner will receive account details when setup is complete.');

        $queuedJob = null;
        Queue::assertPushed(CreateRestaurant::class, function (CreateRestaurant $job) use (&$queuedJob): bool {
            $queuedJob = $job;

            return true;
        });
        $queuedJob->handle(
            app(RestaurantService::class),
            app(SubscriptionService::class),
        );

        $tenant = Tenant::query()->where('name', 'Harbor Restaurant')->firstOrFail();
        $owner = User::query()->where('email', 'restaurant-owner@example.test')->firstOrFail();

        $this->assertDatabaseHas('tenant_subscriptions', [
            'tenant_id' => $tenant->id,
            'plan_name_snapshot' => 'Economy',
            'billing_cycle_snapshot' => 'monthly',
        ]);

        $this->assertDatabaseHas('tenant_user', [
            'tenant_id' => $tenant->id,
            'user_id' => $owner->id,
        ]);

        expect($owner->is_master_admin)->toBeFalse()
            ->and(Hash::check('a-long-owner-password', $owner->password))->toBeTrue();

        $tenant->run(function (): void {
            $schema = Schema::connection('tenant');

            $expectedColumns = [
                'floors' => ['id', 'name'],
                'dining_tables' => ['id', 'table_number', 'table_name', 'capacity', 'table_type', 'floor_id', 'status'],
                'categories' => ['id', 'name', 'image_url'],
                'menu_items' => ['id', 'category_id', 'name', 'image_url', 'food_type', 'price'],
                'option_groups' => ['id', 'menu_item_id', 'name'],
                'options' => ['id', 'option_group_id', 'name', 'serves', 'price'],
                'orders' => [
                    'id',
                    'order_type',
                    'table_id',
                    'customer_name',
                    'subtotal',
                    'tax_rate',
                    'tax_amount',
                    'donation_amount',
                    'discount_type',
                    'discount_value',
                    'total_payable',
                ],
                'order_items' => [
                    'id',
                    'order_id',
                    'menu_item_id',
                    'quantity',
                    'base_price',
                    'addon_price',
                    'line_total',
                ],
                'order_item_options' => ['id', 'order_item_id', 'option_id', 'price'],
                'bills' => ['id', 'order_id', 'bill_type', 'mobile_no', 'customer_name', 'payable_amount'],
                'payments' => ['id', 'bill_id', 'method', 'amount', 'is_split'],
            ];

            foreach ($expectedColumns as $table => $columns) {
                expect($schema->hasTable($table))->toBeTrue();

                foreach ($columns as $column) {
                    expect($schema->hasColumn($table, $column))->toBeTrue();
                }
            }

        });
    } finally {
        $tenant = Tenant::query()->where('name', 'Harbor Restaurant')->first();

        if ($tenant) {
            $tenant->delete();
        }
    }
});

it('stores a UUIDv4 API token in settings when provisioning a restaurant', function () {
    $tenant = null;

    try {
        $tenant = app(RestaurantService::class)->create([
            'name' => 'Token Test Restaurant',
            'owner_name' => 'Token Test Owner',
            'owner_email' => 'token-owner@example.test',
            'owner_password' => 'a-long-owner-password',
        ]);

        $settings = $tenant->run(fn (): array => [
            'api_token' => DB::connection('tenant')->table('settings')->value('api_token'),
            'bearer_token_exists' => Schema::connection('tenant')->hasColumn('settings', 'bearer_token'),
            'bearer_token' => DB::connection('tenant')->table('settings')->value('bearer_token'),
        ]);

        expect($settings['api_token'])->toMatch(
            '/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i'
        )
            ->and($settings['bearer_token_exists'])->toBeTrue()
            ->and($settings['bearer_token'])->toBeNull();
    } finally {
        if ($tenant) {
            $tenant->delete();
        }
    }
});

it('keeps records in separate restaurant databases', function () {
    $firstTenant = null;
    $secondTenant = null;

    try {
        $firstTenant = Tenant::create(['name' => 'First Restaurant']);
        $secondTenant = Tenant::create(['name' => 'Second Restaurant']);

        $firstTenant->run(function (): void {
            DB::connection('tenant')->table('categories')->insert(['name' => 'First category']);
        });

        $secondTenant->run(function (): void {
            expect(DB::connection('tenant')->table('categories')->count())->toBe(0);
        });

        $firstTenant->run(function (): void {
            expect(DB::connection('tenant')->table('categories')->count())->toBe(1);
        });
    } finally {
        if ($secondTenant) {
            $secondTenant->delete();
        }

        if ($firstTenant) {
            $firstTenant->delete();
        }
    }
});

it('names new restaurant databases from the restaurant name and ID', function () {
    $tenant = null;

    try {
        $tenant = Tenant::create([
            'name' => str_repeat('Long Restaurant ', 10),
        ]);

        $databaseName = $tenant->fresh()->database()->getName();

        expect($databaseName)
            ->toBe('restonest_longrestaurantlong_'.str_replace('-', '', $tenant->id))
            ->and(strlen($databaseName))->toBeLessThanOrEqual(63)
            ->and(preg_match('/\A[a-zA-Z0-9_]+\z/', $databaseName))->toBe(1);
    } finally {
        if ($tenant) {
            $tenant->delete();
        }
    }
});

it('denies restaurant creation to non-admin accounts', function () {
    $this->actingAs(User::factory()->create())
        ->post('/admin/restaurants', [])
        ->assertForbidden();

    $this->assertDatabaseCount('tenants', 0);
});

function createTenantRecord(): Tenant
{
    return Tenant::withoutEvents(function (): Tenant {
        $tenant = new Tenant(['name' => 'Test Restaurant']);
        $tenant->id = (string) Str::uuid();
        $tenant->save();
        attachDefaultTestSubscriptionToTenant($tenant);

        return $tenant;
    });
}
