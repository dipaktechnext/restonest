<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('manages materials and their stock transaction history for the authenticated restaurant', function () {
    $this->getJson('/api/materials')->assertUnauthorized();

    $tenant = Tenant::create(['name' => 'Kitchen Materials Restaurant']);

    try {
        attachDefaultTestSubscriptionToTenant($tenant);

        $user = User::factory()->create();
        $tenant->users()->attach($user);
        $token = $user->createToken('Kitchen Materials', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/materials', [
                'item_name' => 'Flour',
                'unit_type' => 'kg',
                'initial_stock' => 10,
            ])
            ->assertCreated()
            ->assertJsonPath('data.item_name', 'Flour')
            ->assertJsonPath('data.unit_type', 'kg')
            ->assertJsonPath('data.initial_stock', 10)
            ->assertJsonPath('data.current_stock', 10)
            ->assertJsonPath('data.status', 'in_stock');

        $materialId = $this->getJson('/api/materials?search=Flour')->assertOk()->json('data.0.id');
        $today = now()->toDateString();

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'stock in',
            'quantity' => 2,
            'transaction_date' => $today,
            'note' => 'Supplier delivery',
        ])
            ->assertCreated()
            ->assertJsonPath('data.transaction_mode', 'manual')
            ->assertJsonPath('data.item_name', 'Flour')
            ->assertJsonPath('data.unit_type', 'kg');

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'stock out',
            'quantity' => 3,
            'transaction_date' => $today,
        ])->assertCreated();

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'return',
            'quantity' => 1,
            'transaction_date' => $today,
        ])->assertCreated();

        $this->getJson('/api/materials/'.$materialId.'/transactions?from_date='.$today.'&to_date='.$today)
            ->assertOk()
            ->assertJsonPath('data.summary.total_stock_in', 2)
            ->assertJsonPath('data.summary.total_stock_out', 3)
            ->assertJsonPath('data.summary.total_returns', 1)
            ->assertJsonPath('data.summary.current_balance', 10)
            ->assertJsonPath('data.summary.total_transactions', 3)
            ->assertJsonCount(3, 'data.transactions');

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'stock out',
            'quantity' => 11,
        ])->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $this->getJson('/api/materials/'.$materialId)
            ->assertOk()
            ->assertJsonPath('data.current_stock', 10);

        $this->patchJson('/api/materials/'.$materialId, [
            'item_name' => 'Premium Flour',
        ])->assertOk()->assertJsonPath('data.item_name', 'Premium Flour');

        $this->getJson('/api/materials/'.$materialId.'/transactions')
            ->assertOk()
            ->assertJsonPath('data.transactions.0.item_name', 'Flour');

        $this->getJson('/api/materials/'.$materialId.'/transactions?transaction_type=stock%20in')
            ->assertOk()
            ->assertJsonCount(1, 'data.transactions')
            ->assertJsonPath('data.transactions.0.transaction_type', 'stock in')
            ->assertJsonPath('data.summary.total_transactions', 1);

        $this->deleteJson('/api/materials/'.$materialId)
            ->assertOk()
            ->assertJsonPath('message', 'Material deleted successfully.');

        $this->getJson('/api/materials/'.$materialId)->assertNotFound();
    } finally {
        $tenant->delete();
    }
});
