<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('returns the top selling items from orders in the authenticated restaurant', function () {
    $this->getJson('/api/dashboard-most-selling-order-items')
        ->assertUnauthorized();

    $tenant = Tenant::create(['name' => 'Top Selling Items Restaurant']);

    try {
        attachDefaultTestSubscriptionToTenant($tenant);

        $user = User::factory()->create();
        $tenant->users()->attach($user);
        $token = $user->createToken('Dashboard', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        $itemIds = $tenant->run(function (): array {
            $database = DB::connection('tenant');
            $categoryId = $database->table('categories')->insertGetId([
                'name' => 'Main Courses',
                'type' => 'BOTH',
            ]);

            $itemIds = [];
            foreach (['Popular Dish', 'Second Dish', 'Unordered Dish'] as $name) {
                $itemIds[$name] = $database->table('menus')->insertGetId([
                    'category_id' => $categoryId,
                    'name' => $name,
                    'price' => 10,
                    'type' => 'VEG',
                    'is_available' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            foreach ([
                ['Popular Dish', 3],
                ['Second Dish', 1],
                ['Popular Dish', 5],
            ] as $index => [$name, $quantity]) {
                $cartId = $database->table('carts')->insertGetId([
                    'status' => 'ordered',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $database->table('cart_items')->insert([
                    'cart_id' => $cartId,
                    'menu_id' => $itemIds[$name],
                    'menu_name' => $name,
                    'unit_price' => 10,
                    'quantity' => $quantity,
                    'line_total' => 10 * $quantity,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $database->table('orders')->insert([
                    'cart_id' => $cartId,
                    'InvoiceNumber' => 'TOP-SELLING-'.$index,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $unorderedCartId = $database->table('carts')->insertGetId([
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $database->table('cart_items')->insert([
                'cart_id' => $unorderedCartId,
                'menu_id' => $itemIds['Unordered Dish'],
                'menu_name' => 'Unordered Dish',
                'unit_price' => 10,
                'quantity' => 99,
                'line_total' => 990,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $itemIds;
        });

        $this->withToken($token)
            ->getJson('/api/dashboard-most-selling-order-items')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.menu_id', $itemIds['Popular Dish'])
            ->assertJsonPath('data.0.menu_name', 'Popular Dish')
            ->assertJsonPath('data.0.quantity_sold', 8)
            ->assertJsonPath('data.1.menu_id', $itemIds['Second Dish'])
            ->assertJsonPath('data.1.quantity_sold', 1);
    } finally {
        $tenant->delete();
    }
});
