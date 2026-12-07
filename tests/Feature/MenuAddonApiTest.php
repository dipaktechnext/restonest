<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('creates reads updates and deletes add-ons under their menu item', function () {
    $tenant = null;

    try {
        $this->getJson('/api/menu-items/1/addons')
            ->assertUnauthorized();

        $tenant = Tenant::create(['name' => 'Menu Add-on API Restaurant']);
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
            ->postJson("/api/menu-items/{$menuItemId}/addons", [
                'name' => 'Invalid price',
                'price' => '-1.00',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('price');

        $created = $this->withToken($token)
            ->postJson("/api/menu-items/{$menuItemId}/addons", [
                'name' => 'Extra cheese',
                'price' => '2.00',
                'is_active' => false,
            ]);

        $created->assertCreated()
            ->assertJsonPath('data.name', 'Extra cheese')
            ->assertJsonPath('data.price', '2.00')
            ->assertJsonPath('data.is_active', false);
        $addonId = $created->json('data.id');

        $this->withToken($token)
            ->getJson("/api/menu-items/{$menuItemId}/addons")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $addonId);

        $this->withToken($token)
            ->getJson("/api/menu-items/{$menuItemId}/addons/{$addonId}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Extra cheese');

        $this->withToken($token)
            ->getJson("/api/menu-items/{$otherMenuItemId}/addons/{$addonId}")
            ->assertNotFound();

        $this->withToken($token)
            ->patchJson("/api/menu-items/{$menuItemId}/addons/{$addonId}", [
                'name' => 'Extra cheddar',
                'price' => '3.00',
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Extra cheddar')
            ->assertJsonPath('data.price', '3.00')
            ->assertJsonPath('data.is_active', true);

        $this->withToken($token)
            ->deleteJson("/api/menu-items/{$menuItemId}/addons/{$addonId}")
            ->assertNoContent();

        $tenant->run(function () use ($addonId): void {
            expect(DB::connection('tenant')
                ->table('menu_addons')
                ->where('id', $addonId)
                ->exists())->toBeFalse();
        });
    } finally {
        if ($tenant) {
            $tenant->delete();
        }
    }
});
