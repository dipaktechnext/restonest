<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('creates reads updates and deletes variants under their menu item', function () {
    $tenant = null;

    try {
        $this->getJson('/api/menu-items/1/variants')
            ->assertUnauthorized();

        $tenant = Tenant::create(['name' => 'Menu Variant API Restaurant']);
        attachDefaultTestSubscriptionToTenant($tenant);
        $user = User::factory()->create();
        $tenant->users()->attach($user);
        $token = $user->createToken('POS tablet', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        [$menuItemId, $otherMenuItemId] = $tenant->run(function (): array {
            $categoryId = DB::connection('tenant')
                ->table('categories')
                ->insertGetId(['name' => 'Main Courses', 'type' => 'BOTH']);
            $menuItemIds = [];

            foreach (['Paneer Bowl', 'Chicken Bowl'] as $name) {
                $menuItemIds[] = DB::connection('tenant')
                    ->table('menus')
                    ->insertGetId([
                        'category_id' => $categoryId,
                        'name' => $name,
                        'price' => '12.50',
                        'type' => 'VEG',
                        'is_available' => true,
                    ]);
            }

            return $menuItemIds;
        });

        $this->withToken($token)
            ->postJson("/api/menu-items/{$menuItemId}/variants", [
                'name' => 'Invalid price',
                'price' => '-1.00',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('price');

        $created = $this->withToken($token)
            ->postJson("/api/menu-items/{$menuItemId}/variants", [
                'name' => 'Half Plate',
                'price' => '8.00',
                'is_active' => false,
            ]);

        $created->assertCreated()
            ->assertJsonPath('data.name', 'Half Plate')
            ->assertJsonPath('data.price', '8.00')
            ->assertJsonPath('data.is_active', false);
        $variantId = $created->json('data.id');

        $this->withToken($token)
            ->getJson("/api/menu-items/{$menuItemId}/variants")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $variantId);

        $this->withToken($token)
            ->getJson("/api/menu-items/{$menuItemId}/variants/{$variantId}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Half Plate');

        $this->withToken($token)
            ->getJson("/api/menu-items/{$otherMenuItemId}/variants/{$variantId}")
            ->assertNotFound();

        $this->withToken($token)
            ->patchJson("/api/menu-items/{$menuItemId}/variants/{$variantId}", [
                'name' => 'Full Plate',
                'price' => '15.00',
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Full Plate')
            ->assertJsonPath('data.price', '15.00')
            ->assertJsonPath('data.is_active', true);

        $this->withToken($token)
            ->deleteJson("/api/menu-items/{$menuItemId}/variants/{$variantId}")
            ->assertNoContent();

        $tenant->run(function () use ($variantId): void {
            expect(DB::connection('tenant')
                ->table('menu_variants')
                ->where('id', $variantId)
                ->exists())->toBeFalse();
        });
    } finally {
        if ($tenant) {
            $tenant->delete();
        }
    }
});
