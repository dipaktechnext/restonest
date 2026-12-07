<?php

use App\Jobs\CreateRestaurant;
use App\Mail\RestaurantCreationOtp;
use App\Mail\RestaurantOwnerDetails;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Restaurant\RestaurantCreationVerificationService;
use App\Services\Restaurant\RestaurantOtpVerificationResult;
use App\Services\Restaurant\RestaurantService;
use App\Services\Subscription\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('lists every restaurant with its owner and safe tenant metadata', function () {
    $admin = User::factory()->create(['is_master_admin' => true]);
    $restaurants = collect([
        ['name' => 'Harbor Bistro', 'database' => 'restonest_harbor_bistro'],
        ['name' => 'Garden Cafe', 'database' => 'restonest_garden_cafe'],
    ])->map(function (array $details): array {
        $tenant = Tenant::withoutEvents(function () use ($details): Tenant {
            $tenant = new Tenant(['name' => $details['name']]);
            $tenant->id = (string) Str::uuid();
            $tenant->tenancy_db_name = $details['database'];
            $tenant->tenant_api_secret = 'private-test-secret';
            $tenant->save();

            return $tenant;
        });
        $owner = User::factory()->create(['tenant_id' => $tenant->id]);
        $tenant->users()->attach($owner);

        return [$tenant, $owner];
    });

    $response = $this->actingAs($admin)->get(route('admin.restaurants.index'));

    $response->assertOk()
        ->assertSee(route('admin.restaurants.create'))
        ->assertSee('Harbor Bistro')
        ->assertSee('Garden Cafe')
        ->assertSee($restaurants[0][0]->id)
        ->assertSee($restaurants[0][1]->name)
        ->assertSee($restaurants[0][1]->email)
        ->assertSee($admin->name)
        ->assertSee($admin->email)
        ->assertSee('aria-label="Edit Harbor Bistro"', false)
        ->assertSee('aria-label="Deactivate Harbor Bistro"', false)
        ->assertSee('restaurant-action-icon', false)
        ->assertSee('restonest_harbor_bistro')
        ->assertSee('Active')
        ->assertSee('Edit')
        ->assertDontSee('private-test-secret')
        ->assertDontSee('Temporary password');
});

it('shows restaurant creation on a separate admin page', function () {
    $admin = User::factory()->create(['is_master_admin' => true]);
    $economyMonthlyPriceId = subscriptionPriceId('economy', 'monthly');

    $this->actingAs($admin)
        ->get(route('admin.restaurants.create'))
        ->assertOk()
        ->assertSee('Owner account')
        ->assertSee('Economy · Monthly')
        ->assertSee('₹ 999.00')
        ->assertSee(route('admin.restaurants.store'))
        ->assertSee(route('admin.restaurants.index'));
});

it('requires master admin access to restaurant management pages and actions', function () {
    $this->get(route('admin.restaurants.create'))
        ->assertRedirect(route('login'));

    $tenant = Tenant::withoutEvents(function (): Tenant {
        $tenant = new Tenant(['name' => 'Protected Restaurant']);
        $tenant->id = (string) Str::uuid();
        $tenant->save();

        return $tenant;
    });
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.restaurants.create'))
        ->assertForbidden();

    $this->get(route('admin.restaurants.edit', $tenant))
        ->assertForbidden();

    $this->patch(route('admin.restaurants.status', $tenant), ['is_active' => false])
        ->assertForbidden();
});

it('renders the restaurant edit form with the owner email read-only', function () {
    $admin = User::factory()->create(['is_master_admin' => true]);
    $tenant = Tenant::withoutEvents(function (): Tenant {
        $tenant = new Tenant(['name' => 'Original Restaurant']);
        $tenant->id = (string) Str::uuid();
        $tenant->save();

        return $tenant;
    });
    $owner = User::factory()->create([
        'name' => 'Original Owner',
        'email' => 'unchanged-owner@example.test',
        'tenant_id' => $tenant->id,
    ]);
    $tenant->users()->attach($owner);

    $this->actingAs($admin)
        ->get(route('admin.restaurants.edit', $tenant))
        ->assertOk()
        ->assertSee('Original Restaurant')
        ->assertSee('Original Owner')
        ->assertSee('unchanged-owner@example.test')
        ->assertSee('readonly')
        ->assertDontSee('name="owner_email"');
});

it('lets master admins activate and deactivate restaurants', function () {
    $admin = User::factory()->create(['is_master_admin' => true]);
    $tenant = Tenant::withoutEvents(function (): Tenant {
        $tenant = new Tenant(['name' => 'Status Restaurant']);
        $tenant->id = (string) Str::uuid();
        $tenant->save();

        return $tenant;
    });

    $this->actingAs($admin)
        ->patch(route('admin.restaurants.status', $tenant), ['is_active' => false])
        ->assertRedirect(route('admin.restaurants.index'));

    $this->assertDatabaseHas('tenants', [
        'id' => $tenant->id,
        'is_active' => false,
    ]);

    $this->patch(route('admin.restaurants.status', $tenant), ['is_active' => true])
        ->assertRedirect(route('admin.restaurants.index'));

    $this->assertDatabaseHas('tenants', [
        'id' => $tenant->id,
        'is_active' => true,
    ]);
});

it('blocks login and existing API tokens for inactive restaurants', function () {
    $tenant = Tenant::withoutEvents(function (): Tenant {
        $tenant = new Tenant([
            'name' => 'Inactive Restaurant',
            'is_active' => false,
        ]);
        $tenant->id = (string) Str::uuid();
        $tenant->save();

        return $tenant;
    });
    $owner = User::factory()->create([
        'email' => 'inactive-owner@example.test',
        'password' => Hash::make('restaurant-password'),
        'tenant_id' => $tenant->id,
    ]);
    $tenant->users()->attach($owner);
    $accessToken = $owner->createToken('test-token', ['*', 'tenant:'.$tenant->id]);

    $this->postJson('/api/login', [
        'email' => $owner->email,
        'password' => 'restaurant-password',
    ])->assertForbidden()
        ->assertJsonPath('message', 'This restaurant is inactive.');

    $this->withToken($accessToken->plainTextToken)
        ->getJson('/api/restaurant')
        ->assertForbidden()
        ->assertJsonPath('message', 'This restaurant is inactive.');

    $this->getJson('/api/restaurants')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('copies the owner account into the tenant users table when a restaurant is created', function () {
    Mail::fake();
    Queue::fake([CreateRestaurant::class]);
    config()->set('services.platform_owner.email', 'dipak.technext@gmail.com');
    $economyMonthlyPriceId = subscriptionPriceId('economy', 'monthly');

    $admin = User::factory()->create();
    $admin->forceFill(['is_master_admin' => true])->save();

    try {
        $this->actingAs($admin)->post('/admin/restaurants', [
            'name' => 'Tenant Copy Restaurant',
            'owner_name' => 'Restaurant Owner',
            'owner_email' => 'tenant-owner@example.test',
            'owner_password' => 'a-long-owner-password',
            'owner_password_confirmation' => 'a-long-owner-password',
            'plan_price_id' => $economyMonthlyPriceId,
        ])->assertRedirect(route('admin.restaurants.verify'));

        $verification = DB::table('restaurant_creation_verifications')
            ->where('admin_user_id', $admin->id)
            ->first();

        expect($verification)->not->toBeNull()
            ->and($verification->encrypted_payload)->not->toContain('a-long-owner-password')
            ->and(Crypt::decrypt($verification->encrypted_payload)['owner_password'])->toBe('a-long-owner-password');

        $otp = null;
        Mail::assertSent(RestaurantCreationOtp::class, function (RestaurantCreationOtp $mail) use (&$otp): bool {
            $otp = $mail->otp;

            return $mail->hasTo('dipak.technext@gmail.com')
                && $mail->planName === 'Economy'
                && $mail->billingCycle === 'monthly'
                && $mail->amountPaise === 99900
                && preg_match('/\A[0-9]{6}\z/', $mail->otp) === 1;
        });

        $this->from(route('admin.restaurants.verify'))
            ->post(route('admin.restaurants.verify.store'), ['otp' => $otp])
            ->assertRedirect(route('admin.restaurants.index'))
            ->assertSessionHas('status', 'Restaurant setup has been queued. The owner will receive account details when setup is complete.');

        expect(Tenant::query()->where('name', 'Tenant Copy Restaurant')->exists())->toBeFalse();
        Mail::assertNotSent(RestaurantOwnerDetails::class);

        $queuedJob = null;
        Queue::assertPushed(CreateRestaurant::class, function (CreateRestaurant $job) use (&$queuedJob, $admin, $verification): bool {
            $queuedJob = $job;

            return $job->adminUserId === $admin->id
                && $job->verificationId === $verification->id
                && $job->encryptedPayload === $verification->encrypted_payload
                && ! str_contains($job->encryptedPayload, 'a-long-owner-password');
        });

        $queuedJob->handle(
            app(RestaurantService::class),
            app(SubscriptionService::class),
        );

        $tenant = Tenant::query()->where('name', 'Tenant Copy Restaurant')->firstOrFail();
        $this->assertDatabaseHas('tenant_subscriptions', [
            'tenant_id' => $tenant->id,
            'plan_name_snapshot' => 'Economy',
            'billing_cycle_snapshot' => 'monthly',
            'amount_paise_snapshot' => 99900,
            'status' => 'active',
        ]);
        $owner = User::query()->where('email', 'tenant-owner@example.test')->firstOrFail();
        $tenantUser = $tenant->run(fn () => DB::connection('tenant')
            ->table('users')
            ->where('id', $owner->id)
            ->first());
        $settings = $tenant->run(fn () => DB::connection('tenant')->table('settings')->first());
        $takeawayTable = $tenant->run(fn () => DB::connection('tenant')
            ->table('tables')
            ->where('name', 'Takeaway')
            ->first());

        expect($owner->tenant_id)->toBe($tenant->id)
            ->and($tenantUser)->not->toBeNull()
            ->and($tenantUser->id)->toBe($owner->id)
            ->and($tenantUser->business_name)->toBe($tenant->name)
            ->and($tenantUser->email)->toBe($owner->email)
            ->and(Hash::check('a-long-owner-password', $tenantUser->password))->toBeTrue()
            ->and($settings->business_name)->toBe($tenant->name)
            ->and($settings->business_email)->toBe($owner->email)
            ->and($takeawayTable->table_number)->toBe('0')
            ->and($takeawayTable->seating_capacity)->toBe(1);

        $this->postJson('/api/login', [
            'email' => $owner->email,
            'password' => 'a-long-owner-password',
        ])->assertCreated()
            ->assertJsonPath('data.tenant_id', $tenant->id);

        Mail::assertSent(RestaurantOwnerDetails::class, function (RestaurantOwnerDetails $mail): bool {
            $html = $mail->render();

            return $mail->hasTo('tenant-owner@example.test')
                && str_contains($mail->resetUrl, '/reset-password?')
                && str_contains($html, 'Set your password')
                && ! str_contains($html, 'a-long-owner-password');
        });

        $this->actingAs($admin)
            ->put(route('admin.restaurants.update', $tenant), [
                'name' => 'Updated Tenant Copy Restaurant',
                'owner_name' => 'Updated Restaurant Owner',
                'owner_email' => 'ignored-owner-email@example.test',
            ])
            ->assertRedirect(route('admin.restaurants.index'));

        $tenant->refresh();
        $owner->refresh();
        $updatedTenantUserBusinessName = $tenant->run(fn () => DB::connection('tenant')
            ->table('users')
            ->where('id', $owner->id)
            ->value('business_name'));
        $updatedSettingsBusinessName = $tenant->run(fn () => DB::connection('tenant')
            ->table('settings')
            ->value('business_name'));

        expect($tenant->name)->toBe('Updated Tenant Copy Restaurant')
            ->and($owner->name)->toBe('Updated Restaurant Owner')
            ->and($owner->email)->toBe('tenant-owner@example.test')
            ->and($updatedTenantUserBusinessName)->toBe('Updated Tenant Copy Restaurant')
            ->and($updatedSettingsBusinessName)->toBe('Updated Tenant Copy Restaurant');
    } finally {
        Tenant::query()
            ->whereIn('name', ['Tenant Copy Restaurant', 'Updated Tenant Copy Restaurant'])
            ->first()
            ?->delete();
    }
});

it('expires restaurant creation after five incorrect OTP attempts', function () {
    Mail::fake();
    Queue::fake([CreateRestaurant::class]);
    config()->set('services.platform_owner.email', 'dipak.technext@gmail.com');
    $economyMonthlyPriceId = subscriptionPriceId('economy', 'monthly');

    $admin = User::factory()->create(['is_master_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.restaurants.store'), [
            'name' => 'Pending Restaurant',
            'owner_name' => 'Pending Owner',
            'owner_email' => 'pending-owner@example.test',
            'owner_password' => 'a-long-owner-password',
            'owner_password_confirmation' => 'a-long-owner-password',
            'plan_price_id' => $economyMonthlyPriceId,
        ])
        ->assertRedirect(route('admin.restaurants.verify'));

    $otp = null;
    Mail::assertSent(RestaurantCreationOtp::class, function (RestaurantCreationOtp $mail) use (&$otp): bool {
        $otp = $mail->otp;

        return true;
    });
    $incorrectOtp = $otp === '000000' ? '000001' : '000000';

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $response = $this->from(route('admin.restaurants.verify'))
            ->post(route('admin.restaurants.verify.store'), ['otp' => $incorrectOtp]);

        if ($attempt < 5) {
            $response->assertRedirect(route('admin.restaurants.verify'))
                ->assertSessionHasErrors('otp');
        } else {
            $response->assertRedirect(route('admin.restaurants.create'))
                ->assertSessionHasErrors('otp');
        }
    }

    $this->assertDatabaseCount('restaurant_creation_verifications', 0);
    $this->assertDatabaseCount('tenants', 0);
    Mail::assertNotSent(RestaurantOwnerDetails::class);
    Queue::assertNothingPushed();
});

it('queues restaurant setup after verifying the OTP', function () {
    Queue::fake([CreateRestaurant::class]);

    $admin = User::factory()->create(['is_master_admin' => true]);
    $otp = '123456';
    $attributes = [
        'name' => 'Verified Restaurant',
        'owner_name' => 'Verified Owner',
        'owner_email' => 'verified-owner@example.test',
        'owner_password' => 'a-long-owner-password',
        'plan_price_id' => subscriptionPriceId('economy', 'monthly'),
    ];
    $verificationId = (string) Str::uuid();
    $now = now();

    DB::table('restaurant_creation_verifications')->insert([
        'id' => $verificationId,
        'admin_user_id' => $admin->id,
        'encrypted_payload' => Crypt::encrypt($attributes),
        'otp_hash' => hash_hmac('sha256', $otp, (string) config('app.key')),
        'attempts' => 0,
        'expires_at' => $now->copy()->addMinutes(10),
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    $subscriptions = $this->mock(SubscriptionService::class);
    $subscriptions
        ->shouldReceive('isSelectablePrice')
        ->once()
        ->with($attributes['plan_price_id'])
        ->andReturnTrue();
    $result = app(RestaurantCreationVerificationService::class)
        ->verifyAndQueue($verificationId, $admin->id, $otp);

    expect($result)->toBe(RestaurantOtpVerificationResult::Queued);

    Queue::assertPushed(CreateRestaurant::class, function (CreateRestaurant $job) use ($verificationId, $admin, $attributes): bool {
        return $job->verificationId === $verificationId
            && $job->adminUserId === $admin->id
            && Crypt::decrypt($job->encryptedPayload)['owner_email'] === $attributes['owner_email'];
    });

    $this->assertDatabaseMissing('restaurant_creation_verifications', [
        'id' => $verificationId,
    ]);
});

it('expires a pending restaurant approval after ten minutes', function () {
    Mail::fake();
    config()->set('services.platform_owner.email', 'dipak.technext@gmail.com');
    $economyMonthlyPriceId = subscriptionPriceId('economy', 'monthly');

    $admin = User::factory()->create(['is_master_admin' => true]);
    $this->actingAs($admin)
        ->post(route('admin.restaurants.store'), [
            'name' => 'Expired Restaurant',
            'owner_name' => 'Expired Owner',
            'owner_email' => 'expired-owner@example.test',
            'owner_password' => 'a-long-owner-password',
            'owner_password_confirmation' => 'a-long-owner-password',
            'plan_price_id' => $economyMonthlyPriceId,
        ])
        ->assertRedirect(route('admin.restaurants.verify'));

    Carbon::setTestNow(now()->addMinutes(11));

    try {
        $this->get(route('admin.restaurants.verify'))
            ->assertRedirect(route('admin.restaurants.create'))
            ->assertSessionHasErrors('otp');
    } finally {
        Carbon::setTestNow();
    }

    $this->assertDatabaseCount('restaurant_creation_verifications', 0);
    $this->assertDatabaseCount('tenants', 0);
});
