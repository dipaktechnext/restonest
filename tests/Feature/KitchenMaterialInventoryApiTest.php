<?php

use App\Jobs\ImportKitchenMaterials;
use App\Models\Material;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Api\Material\MaterialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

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

        $tenant->run(function (): void {
            Material::factory()->count(20)->create();
        });

        $this->getJson('/api/materials')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 21);

        $this->getJson('/api/materials?page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2);

        $materialId = $this->getJson('/api/materials?search=Flour')->assertOk()->json('data.0.id');
        $today = now()->toDateString();

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'stock in',
            'quantity' => 2,
            'amount' => '17.50',
            'transaction_date' => $today,
        ])->assertUnprocessable()->assertJsonValidationErrors(['purchase_amount', 'amount']);

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'stock in',
            'quantity' => 2,
            'purchase_amount' => '17.50',
            'transaction_date' => $today,
            'note' => 'Supplier delivery',
        ])
            ->assertCreated()
            ->assertJsonPath('data.transaction_mode', 'manual')
            ->assertJsonPath('data.item_name', 'Flour')
            ->assertJsonPath('data.unit_type', 'kg')
            ->assertJsonPath('data.amount', 17.5)
            ->assertJsonPath('data.rate', 8.75);

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'stock out',
            'quantity' => 3,
            'amount' => '30.00',
            'transaction_date' => $today,
        ])->assertUnprocessable()->assertJsonValidationErrors('amount');

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'stock out',
            'quantity' => 3,
            'transaction_date' => $today,
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 4.38)
            ->assertJsonPath('data.rate', 1.4583333333);

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'return',
            'quantity' => 1,
            'rate' => '10.00',
            'transaction_date' => $today,
        ])->assertUnprocessable()->assertJsonValidationErrors('rate');

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'return',
            'quantity' => 1,
            'transaction_date' => $today,
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 1.46)
            ->assertJsonPath('data.rate', 1.4583333333);

        $this->getJson('/api/materials/'.$materialId.'/transactions?from_date='.$today.'&to_date='.$today)
            ->assertOk()
            ->assertJsonPath('data.summary.total_stock_in', 2)
            ->assertJsonPath('data.summary.total_stock_out', 3)
            ->assertJsonPath('data.summary.total_returns', 1)
            ->assertJsonPath('data.summary.current_balance', 10)
            ->assertJsonPath('data.summary.total_transactions', 3)
            ->assertJsonCount(3, 'data.transactions')
            ->assertJsonPath('data.transactions.0.amount', 1.46)
            ->assertJsonPath('data.transactions.1.amount', 4.38)
            ->assertJsonPath('data.transactions.2.amount', 17.5);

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

test('values stock movements at the moving weighted-average rate', function () {
    $tenant = Tenant::create(['name' => 'Weighted Average Inventory Restaurant']);

    try {
        attachDefaultTestSubscriptionToTenant($tenant);

        $user = User::factory()->create();
        $tenant->users()->attach($user);
        $token = $user->createToken('Weighted Average Inventory', ['*', 'tenant:'.$tenant->id])->plainTextToken;
        $materialId = $this->withToken($token)
            ->postJson('/api/materials', [
                'item_name' => 'Rice',
                'unit_type' => 'kg',
                'initial_stock' => 0,
            ])
            ->assertCreated()
            ->json('data.id');

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'stock in',
            'quantity' => 1,
            'purchase_amount' => 500,
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 500)
            ->assertJsonPath('data.rate', 500);

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'stock out',
            'quantity' => 0.5,
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 250)
            ->assertJsonPath('data.rate', 500);

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'stock in',
            'quantity' => 1,
            'purchase_amount' => 700,
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 700)
            ->assertJsonPath('data.rate', 700);

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'stock out',
            'quantity' => 0.25,
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 158.33)
            ->assertJsonPath('data.rate', 633.3333333333);

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'return',
            'quantity' => 0.25,
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 158.33)
            ->assertJsonPath('data.rate', 633.3333333333);

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'stock out',
            'quantity' => 1.5,
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 950)
            ->assertJsonPath('data.rate', 633.3333333333);

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'return',
            'quantity' => 0.25,
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 0)
            ->assertJsonPath('data.rate', 0);

        $this->postJson('/api/materials/'.$materialId.'/transactions', [
            'transaction_type' => 'stock in',
            'quantity' => 0.25,
            'purchase_amount' => 100,
        ])
            ->assertCreated()
            ->assertJsonPath('data.amount', 100)
            ->assertJsonPath('data.rate', 400);
    } finally {
        $tenant->delete();
    }
});

test('returns the master list and queues an import for the authenticated tenant', function () {
    $this->getJson('/api/materials/master-list')->assertUnauthorized();

    $tenant = Tenant::create(['name' => 'Kitchen Master List Restaurant']);

    try {
        attachDefaultTestSubscriptionToTenant($tenant);

        $user = User::factory()->create();
        $tenant->users()->attach($user);
        $token = $user->createToken('Kitchen Master List', ['*', 'tenant:'.$tenant->id])->plainTextToken;
        Queue::fake([ImportKitchenMaterials::class]);

        $this->withToken($token)
            ->getJson('/api/materials/master-list')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 4169)
            ->assertJsonPath('data.0.item_name', 'A2 Ghee')
            ->assertJsonPath('data.1.unit_type', 'litre');

        $this->withToken($token)
            ->getJson('/api/materials/master-list?page=2')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.current_page', 2);

        $this->withToken($token)
            ->postJson('/api/materials/import-master-list')
            ->assertAccepted()
            ->assertJsonPath('data.status', 'queued');

        Queue::assertPushed(
            ImportKitchenMaterials::class,
            fn (ImportKitchenMaterials $job): bool => $job->tenantId === (string) $tenant->getTenantKey(),
        );
    } finally {
        $tenant->delete();
    }
});

test('imports the master list idempotently into its tenant database', function () {
    $tenant = Tenant::create(['name' => 'Kitchen Materials Import Restaurant']);

    try {
        $tenant->run(function (): void {
            $database = DB::connection('tenant');
            $now = now();
            $database->table('materials')->insert([
                'item_name' => 'A2 Ghee',
                'unit_type' => 'kg',
                'initial_stock' => 5,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });

        $job = new ImportKitchenMaterials((string) $tenant->getTenantKey());
        $job->handle(app(MaterialService::class));
        expect(tenant())->toBeNull();

        $tenant->run(function (): void {
            $database = DB::connection('tenant');
            expect($database->table('materials')->count())->toBe(4169);
            expect((float) $database->table('materials')->where('item_name', 'A2 Ghee')->value('initial_stock'))->toBe(5.0);
            expect($database->table('materials')->where('unit_type', 'litere')->count())->toBe(383);
        });

        $job->handle(app(MaterialService::class));
        expect(tenant())->toBeNull();

        $tenant->run(function (): void {
            $database = DB::connection('tenant');
            expect($database->table('materials')->count())->toBe(4169);
        });
    } finally {
        $tenant->delete();
    }
});
