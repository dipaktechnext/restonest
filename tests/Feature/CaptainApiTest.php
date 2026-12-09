<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('allows restaurant owners to manage captain accounts in both databases', function () {
    $tenant = null;

    try {
        $this->getJson('/api/captains')->assertUnauthorized();

        $tenant = Tenant::create(['name' => 'Captain API Restaurant']);
        attachDefaultTestSubscriptionToTenant($tenant);

        $owner = User::factory()->create([
            'tenant_id' => $tenant->id,
            'user_type' => 'main_account',
        ]);
        $tenant->users()->attach($owner);
        $token = $owner->createToken('Captain API', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        $captainResponse = $this->withToken($token)
            ->postJson('/api/captains', [
                'name' => 'Casey Captain',
                'email' => 'casey.captain@example.test',
                'phone' => '+1 555 123 4567',
                'password' => 'CaptainPassword123',
                'password_confirmation' => 'CaptainPassword123',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Casey Captain')
            ->assertJsonPath('data.email', 'casey.captain@example.test')
            ->assertJsonPath('data.phone', '+1 555 123 4567')
            ->assertJsonPath('data.user_type', 'captain_account')
            ->assertJsonMissingPath('data.password');

        $captainId = (string) $captainResponse->json('data.id');
        $centralCaptain = User::query()->findOrFail($captainId);
        expect($centralCaptain->tenant_id)->toBe($tenant->id)
            ->and($centralCaptain->user_type)->toBe('captain_account')
            ->and(Hash::check('CaptainPassword123', $centralCaptain->password))->toBeTrue();

        $tenantCaptain = $tenant->run(fn () => (array) DB::connection('tenant')
            ->table('users')
            ->where('id', $captainId)
            ->first());
        expect($tenantCaptain['name'])->toBe('Casey Captain')
            ->and($tenantCaptain['phone'])->toBe('+1 555 123 4567')
            ->and($tenantCaptain['user_type'])->toBe('captain_account')
            ->and(Hash::check('CaptainPassword123', $tenantCaptain['password']))->toBeTrue();
        expect(array_key_exists('tenant_id', $tenantCaptain))->toBeFalse();

        $this->withToken($token)
            ->getJson('/api/captains')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', (int) $captainId);

        $this->withToken($token)
            ->getJson('/api/captains/'.$captainId)
            ->assertOk()
            ->assertJsonPath('data.id', (int) $captainId);

        $this->withToken($token)
            ->patchJson('/api/captains/'.$captainId, [
                'name' => 'Casey Updated',
                'email' => 'casey.updated@example.test',
                'password' => 'UpdatedCaptainPassword123',
                'password_confirmation' => 'UpdatedCaptainPassword123',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Casey Updated')
            ->assertJsonPath('data.email', 'casey.updated@example.test');

        $centralCaptain->refresh();
        expect(Hash::check('UpdatedCaptainPassword123', $centralCaptain->password))->toBeTrue();

        $tenantCaptain = $tenant->run(fn () => (array) DB::connection('tenant')
            ->table('users')
            ->where('id', $captainId)
            ->first());
        expect($tenantCaptain['name'])->toBe('Casey Updated')
            ->and($tenantCaptain['email'])->toBe('casey.updated@example.test')
            ->and(Hash::check('UpdatedCaptainPassword123', $tenantCaptain['password']))->toBeTrue();

        $this->withToken($token)
            ->deleteJson('/api/captains/'.$captainId)
            ->assertOk()
            ->assertJsonPath('message', 'Captain deleted successfully.');

        expect(User::query()->whereKey($captainId)->exists())->toBeFalse();
        $tenantCaptainExists = $tenant->run(fn () => DB::connection('tenant')
            ->table('users')
            ->where('id', $captainId)
            ->exists());
        expect($tenantCaptainExists)->toBeFalse();
    } finally {
        if ($tenant) {
            $tenant->delete();
        }
    }
});

it('prevents non-owners and other restaurants from accessing captains', function () {
    $firstTenant = null;
    $secondTenant = null;

    try {
        $firstTenant = Tenant::create(['name' => 'First Captain Restaurant']);
        $secondTenant = Tenant::create(['name' => 'Second Captain Restaurant']);
        attachDefaultTestSubscriptionToTenant($firstTenant);
        attachDefaultTestSubscriptionToTenant($secondTenant);

        $firstOwner = User::factory()->create([
            'tenant_id' => $firstTenant->id,
            'user_type' => 'main_account',
        ]);
        $firstTenant->users()->attach($firstOwner);
        $firstToken = $firstOwner->createToken('First Captain API', ['*', 'tenant:'.$firstTenant->id])->plainTextToken;

        $captainId = (string) $this->withToken($firstToken)
            ->postJson('/api/captains', [
                'name' => 'Private Captain',
                'email' => 'private.captain@example.test',
                'phone' => '5551234567',
                'password' => 'CaptainPassword123',
                'password_confirmation' => 'CaptainPassword123',
            ])
            ->assertCreated()
            ->json('data.id');

        $secondOwner = User::factory()->create([
            'tenant_id' => $secondTenant->id,
            'user_type' => 'main_account',
        ]);
        $secondTenant->users()->attach($secondOwner);
        $secondToken = $secondOwner->createToken('Second Captain API', ['*', 'tenant:'.$secondTenant->id])->plainTextToken;

        auth()->forgetGuards();
        $this->withToken($secondToken)
            ->getJson('/api/captains')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withToken($secondToken)
            ->getJson('/api/captains/'.$captainId)
            ->assertNotFound();

        $captain = User::query()->findOrFail($captainId);
        $captainToken = $captain->createToken('Captain API', ['*', 'tenant:'.$firstTenant->id])->plainTextToken;
        auth()->forgetGuards();
        $this->withToken($captainToken)
            ->getJson('/api/captains')
            ->assertForbidden();
    } finally {
        if ($secondTenant) {
            $secondTenant->delete();
        }

        if ($firstTenant) {
            $firstTenant->delete();
        }
    }
});
