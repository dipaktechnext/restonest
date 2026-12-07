<?php

use App\Models\RestaurantTable;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('creates reads updates and deletes tables in the selected restaurant database', function () {
    $tenant = null;

    try {
        $this->getJson('/api/tables')->assertUnauthorized();

        $tenant = Tenant::create(['name' => 'Table API Restaurant']);
        attachDefaultTestSubscriptionToTenant($tenant);
        $user = User::factory()->create();
        $tenant->users()->attach($user);
        $token = $user->createToken('POS tablet', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/tables', [
                'table_number' => '',
                'seating_capacity' => 0,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['table_number', 'seating_capacity']);

        $created = $this->withToken($token)
            ->postJson('/api/tables', [
                'table_number' => 'T-01',
                'name' => 'Table 01',
                'seating_capacity' => 4,
            ])
            ->assertCreated()
            ->assertJsonPath('data.table_number', 'T-01')
            ->assertJsonPath('data.name', 'Table 01')
            ->assertJsonPath('data.seating_capacity', 4)
            ->assertJsonPath('data.status', 'available');
        $tableId = $created->json('data.id');

        $this->withToken($token)
            ->postJson('/api/tables', [
                'table_number' => 'T-01',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('table_number');

        $this->withToken($token)
            ->getJson('/api/tables')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $tableId);

        $this->withToken($token)
            ->getJson("/api/tables/{$tableId}")
            ->assertOk()
            ->assertJsonPath('data.table_number', 'T-01');

        $this->withToken($token)
            ->patchJson("/api/tables/{$tableId}", [
                'name' => 'Window Table',
                'seating_capacity' => 6,
                'status' => 'reserved',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Window Table')
            ->assertJsonPath('data.seating_capacity', 6)
            ->assertJsonPath('data.status', 'reserved');

        $this->withToken($token)
            ->deleteJson("/api/tables/{$tableId}")
            ->assertNoContent();

        $this->withToken($token)
            ->getJson("/api/tables/{$tableId}")
            ->assertNotFound();

        $tenant->run(function () use ($tableId): void {
            expect(DB::connection('tenant')
                ->table('tables')
                ->where('id', $tableId)
                ->value('deleted_at'))->not->toBeNull();
        });
    } finally {
        if ($tenant) {
            $tenant->delete();
        }
    }
});

it('isolates table lookups to the tenant selected by the token', function () {
    $firstTenant = null;
    $secondTenant = null;

    try {
        $firstTenant = Tenant::create(['name' => 'First Table Restaurant']);
        $secondTenant = Tenant::create(['name' => 'Second Table Restaurant']);
        attachDefaultTestSubscriptionToTenant($firstTenant);
        attachDefaultTestSubscriptionToTenant($secondTenant);
        $user = User::factory()->create();
        $firstTenant->users()->attach($user);
        $secondTenant->users()->attach($user);
        $table = $firstTenant->run(fn () => RestaurantTable::query()->create([
            'table_number' => 'T-01',
            'name' => 'Private Table',
        ]));
        $token = $user->createToken('POS tablet', ['*', 'tenant:'.$secondTenant->id])->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/tables/'.$table->id)
            ->assertNotFound();
    } finally {
        if ($secondTenant) {
            $secondTenant->delete();
        }

        if ($firstTenant) {
            $firstTenant->delete();
        }
    }
});
