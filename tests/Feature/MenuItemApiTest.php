<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('creates reads updates and deletes menu items in the selected restaurant database', function () {
    $tenant = null;
    $otherTenant = null;

    try {
        Storage::fake('public');

        $this->getJson('/api/menu-items')
            ->assertUnauthorized();

        $tenant = Tenant::create(['name' => 'Menu API Restaurant']);
        attachDefaultTestSubscriptionToTenant($tenant);
        $user = User::factory()->create();
        $tenant->users()->attach($user);
        $tenantToken = $user->createToken('POS tablet', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        $categoryId = $tenant->run(fn () => DB::connection('tenant')
            ->table('categories')
            ->insertGetId(['name' => 'Main Courses', 'type' => 'BOTH']));

        $this->withToken($tenantToken)
            ->postJson('/api/menu-items', [
                'category_id' => 999999,
                'name' => 'Invalid item',
                'food_type' => 'veg',
                'price' => '12.50',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');

        $this->withToken($tenantToken)
            ->postJson('/api/menu-items', [
                'category_id' => $categoryId,
                'name' => 'Invalid variant',
                'price' => '12.50',
                'variants' => [
                    ['name' => 'Small', 'price' => '-1.00'],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('variants.0.price');

        $this->withToken($tenantToken)
            ->withHeader('Accept', 'application/json')
            ->post('/api/menu-items', [
                'category_id' => $categoryId,
                'name' => 'Oversized image',
                'price' => '12.50',
                'image' => UploadedFile::fake()->image('large.png')->size(5121),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $created = $this->withToken($tenantToken)
            ->withHeader('Accept', 'application/json')
            ->post('/api/menu-items', [
                'category_id' => $categoryId,
                'name' => 'Paneer Bowl',
                'image' => UploadedFile::fake()->image('paneer-bowl.png'),
                'food_type' => 'veg',
                'price' => '12.50',
                'variants' => [
                    ['name' => 'Small', 'price' => '8.00'],
                    ['name' => 'Large', 'price' => '12.00', 'is_active' => false],
                ],
                'addons' => [
                    ['name' => 'Extra cheese', 'price' => '2.00'],
                ],
            ]);

        $created->assertCreated()
            ->assertJsonPath('data.category_id', $categoryId)
            ->assertJsonPath('data.name', 'Paneer Bowl')
            ->assertJsonPath('data.food_type', 'veg')
            ->assertJsonPath('data.price', '12.50')
            ->assertJsonPath('data.variants.0.name', 'Small')
            ->assertJsonPath('data.variants.0.price', '8.00')
            ->assertJsonPath('data.variants.0.is_active', true)
            ->assertJsonPath('data.variants.1.is_active', false)
            ->assertJsonPath('data.addons.0.name', 'Extra cheese')
            ->assertJsonPath('data.addons.0.price', '2.00');

        $menuItemId = $created->json('data.id');
        $imagePath = $created->json('data.image');

        expect($imagePath)->toStartWith('menu-item/');
        $tenant->run(function () use ($imagePath, $menuItemId): void {
            Storage::disk('public')->assertExists($imagePath);

            expect(DB::connection('tenant')
                ->table('menus')
                ->where('id', $menuItemId)
                ->value('image'))->toBe($imagePath);

            expect(DB::connection('tenant')
                ->table('menu_variants')
                ->where('menu_id', $menuItemId)
                ->count())->toBe(2);

            expect(DB::connection('tenant')
                ->table('menu_addons')
                ->where('menu_id', $menuItemId)
                ->count())->toBe(1);
        });

        $this->withToken($tenantToken)
            ->getJson('/api/menu-items')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $menuItemId)
            ->assertJsonPath('data.0.variants.0.name', 'Small')
            ->assertJsonPath('data.0.addons.0.name', 'Extra cheese');

        $otherTenant = Tenant::create(['name' => 'Another Menu API Restaurant']);
        attachDefaultTestSubscriptionToTenant($otherTenant);
        $otherTenant->users()->attach($user);
        $otherTenantToken = $user->createToken('POS tablet', ['*', 'tenant:'.$otherTenant->id])->plainTextToken;

        Auth::forgetGuards();
        $this->withToken($otherTenantToken)
            ->getJson('/api/menu-items')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->withToken($otherTenantToken)
            ->getJson("/api/menu-items/{$menuItemId}")
            ->assertNotFound();

        Auth::forgetGuards();
        $this->withToken($tenantToken)
            ->getJson("/api/menu-items/{$menuItemId}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Paneer Bowl')
            ->assertJsonPath('data.variants.0.name', 'Small')
            ->assertJsonPath('data.addons.0.name', 'Extra cheese');

        $updated = $this->withToken($tenantToken)
            ->withHeader('Accept', 'application/json')
            ->patch("/api/menu-items/{$menuItemId}", [
                'name' => 'Paneer Bowl Large',
                'price' => '15.00',
                'is_available' => false,
                'image' => UploadedFile::fake()->image('paneer-bowl-large.png'),
                'variants' => [
                    ['name' => 'Family', 'price' => '30.00'],
                ],
                'addons' => [],
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Paneer Bowl Large')
            ->assertJsonPath('data.price', '15.00')
            ->assertJsonPath('data.is_available', false)
            ->assertJsonPath('data.variants.0.name', 'Family')
            ->assertJsonCount(1, 'data.variants')
            ->assertJsonCount(0, 'data.addons');
        $imagePath = $updated->json('data.image');

        expect($imagePath)->toStartWith('menu-item/');
        $tenant->run(function () use ($imagePath, $menuItemId): void {
            Storage::disk('public')->assertExists($imagePath);

            expect(DB::connection('tenant')
                ->table('menus')
                ->where('id', $menuItemId)
                ->value('image'))->toBe($imagePath);

            expect(DB::connection('tenant')
                ->table('menu_variants')
                ->where('menu_id', $menuItemId)
                ->count())->toBe(1);

            expect(DB::connection('tenant')
                ->table('menu_addons')
                ->where('menu_id', $menuItemId)
                ->count())->toBe(0);
        });

        $this->withToken($tenantToken)
            ->patchJson("/api/menu-items/{$menuItemId}", [
                'name' => 'Paneer Bowl Special',
            ])
            ->assertOk()
            ->assertJsonCount(1, 'data.variants')
            ->assertJsonCount(0, 'data.addons');

        $this->withToken($tenantToken)
            ->deleteJson("/api/menu-items/{$menuItemId}")
            ->assertNoContent();

        $tenant->run(function () use ($menuItemId): void {
            expect(DB::connection('tenant')
                ->table('menus')
                ->where('id', $menuItemId)
                ->value('deleted_at'))->not->toBeNull();
        });
    } finally {
        if ($otherTenant) {
            $otherTenant->delete();
        }

        if ($tenant) {
            $tenant->delete();
        }
    }
});
