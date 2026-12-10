<?php

use App\Models\Material;
use App\Models\MaterialTransaction;
use App\Models\Purchase;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('creates purchases with stock-in transactions and supports listing and viewing them', function () {
    $this->getJson('/api/purchases')->assertUnauthorized();

    $tenant = Tenant::create(['name' => 'Purchase API Restaurant']);

    try {
        attachDefaultTestSubscriptionToTenant($tenant);

        $user = User::factory()->create();
        $tenant->users()->attach($user);
        $token = $user->createToken('Purchase API', ['*', 'tenant:'.$tenant->id])->plainTextToken;
        $materials = $tenant->run(fn () => Material::factory()->count(2)->create());
        $purchaseDate = now()->toDateString();

        $response = $this->withToken($token)
            ->postJson('/api/purchases', [
                'items' => [
                    [
                        'material_id' => $materials[0]->id,
                        'quantity' => 2,
                        'purchase_amount' => 25,
                    ],
                    [
                        'material_id' => $materials[1]->id,
                        'quantity' => 1.25,
                        'purchase_amount' => 6,
                    ],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.purchase_date', $purchaseDate)
            ->assertJsonPath('data.purchase_id', 'PUR-'.str_replace('-', '', $purchaseDate).'-001')
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.purchase_rate', 12.5)
            ->assertJsonPath('data.items.0.purchase_amount', 25)
            ->assertJsonPath('data.items.0.line_amount', 25)
            ->assertJsonPath('data.items.1.purchase_rate', 4.8)
            ->assertJsonPath('data.items.1.purchase_amount', 6)
            ->assertJsonPath('data.items.1.line_amount', 6)
            ->assertJsonPath('data.total_amount', 31);

        $purchaseId = $response->json('data.id');
        $response->assertJsonPath('data.items.0.purchase_id', $purchaseId);

        $tenant->run(function () use ($materials, $purchaseDate, $purchaseId): void {
            expect(DB::connection('tenant')->getSchemaBuilder()->hasColumn('material_transactions', 'rate'))->toBeFalse()
                ->and(DB::connection('tenant')->getSchemaBuilder()->hasColumn('purchase_items', 'purchase_amount'))->toBeFalse()
                ->and(DB::connection('tenant')->getSchemaBuilder()->hasColumn('purchase_items', 'purchase_rate'))->toBeTrue();

            $transactions = MaterialTransaction::query()
                ->orderBy('id')
                ->get();

            expect($transactions)->toHaveCount(2)
                ->and($transactions[0]->material_id)->toBe($materials[0]->id)
                ->and($transactions[0]->purchase_id)->toBe($purchaseId)
                ->and($transactions[0]->transaction_type)->toBe(MaterialTransaction::TYPE_STOCK_IN)
                ->and($transactions[0]->transaction_mode)->toBe(MaterialTransaction::MODE_AUTO)
                ->and((float) $transactions[0]->quantity)->toBe(2.0)
                ->and((float) $transactions[0]->amount)->toBe(25.0)
                ->and($transactions[0]->transaction_date->format('Y-m-d'))->toBe($purchaseDate)
                ->and($transactions[1]->material_id)->toBe($materials[1]->id)
                ->and((float) $transactions[1]->quantity)->toBe(1.25)
                ->and((float) $transactions[1]->amount)->toBe(6.0);
        });

        $secondPurchase = $this->withToken($token)
            ->postJson('/api/purchases', [
                'purchase_date' => $purchaseDate,
                'items' => [
                    [
                        'material_id' => $materials[0]->id,
                        'quantity' => 1,
                        'purchase_amount' => 3,
                    ],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.purchase_id', 'PUR-'.str_replace('-', '', $purchaseDate).'-002');
        $secondPurchaseId = $secondPurchase->json('data.id');
        $secondPurchase->assertJsonPath('data.items.0.purchase_id', $secondPurchaseId);

        $tenant->run(function () use ($secondPurchaseId): void {
            expect(MaterialTransaction::query()->where('purchase_id', $secondPurchaseId)->count())->toBe(1);
        });

        $this->withToken($token)
            ->getJson('/api/materials/'.$materials[0]->id.'/transactions')
            ->assertOk()
            ->assertJsonPath('data.transactions.0.purchase_id', $secondPurchaseId);

        $historicalDate = now()->subDay()->toDateString();
        $historicalPurchase = $this->withToken($token)
            ->postJson('/api/purchases', [
                'purchase_date' => $historicalDate,
                'items' => [
                    [
                        'material_id' => $materials[0]->id,
                        'quantity' => 1,
                        'purchase_amount' => 8,
                    ],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.purchase_date', $historicalDate)
            ->assertJsonPath('data.purchase_id', 'PUR-'.str_replace('-', '', $historicalDate).'-001');
        $historicalPurchaseId = $historicalPurchase->json('data.id');

        $this->withToken($token)
            ->getJson('/api/purchases')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $secondPurchaseId)
            ->assertJsonPath('data.1.id', $purchaseId)
            ->assertJsonPath('meta.total', 2);

        $this->withToken($token)
            ->getJson('/api/purchases?from_date='.$historicalDate.'&to_date='.$purchaseDate)
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.2.id', $historicalPurchaseId)
            ->assertJsonPath('meta.total', 3);

        $this->withToken($token)
            ->getJson('/api/purchases?from_date='.$purchaseDate)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);

        $this->withToken($token)
            ->getJson('/api/purchases?to_date='.$historicalDate)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $historicalPurchaseId)
            ->assertJsonPath('meta.total', 1);

        $this->withToken($token)
            ->getJson('/api/purchases?from_date='.$purchaseDate.'&to_date='.$historicalDate)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('to_date');

        $this->withToken($token)
            ->getJson('/api/purchases/'.$purchaseId)
            ->assertOk()
            ->assertJsonPath('data.id', $purchaseId)
            ->assertJsonPath('data.items.1.material.id', $materials[1]->id);

        $this->withToken($token)
            ->postJson('/api/purchases', [
                'items' => [
                    [
                        'material_id' => 999999,
                        'quantity' => 1,
                        'purchase_amount' => 1,
                    ],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.material_id');

        $this->withToken($token)
            ->postJson('/api/purchases', [
                'items' => [
                    [
                        'material_id' => $materials[0]->id,
                        'quantity' => 1,
                        'purchase_rate' => 1,
                    ],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.purchase_amount', 'items.0.purchase_rate']);

        $tenant->run(fn () => expect(Purchase::query()->count())->toBe(3));
    } finally {
        $tenant->delete();
    }
});
