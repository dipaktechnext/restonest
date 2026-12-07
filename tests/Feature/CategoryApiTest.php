<?php

use App\Models\Category;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('creates reads updates and soft deletes categories in the selected restaurant', function () {
    $tenant = null;

    try {
        Storage::fake('public');

        $this->getJson('/api/categories')->assertUnauthorized();

        $tenant = Tenant::create(['name' => 'Category API Restaurant']);
        attachDefaultTestSubscriptionToTenant($tenant);
        $user = User::factory()->create();
        $tenant->users()->attach($user);
        $token = $user->createToken('POS tablet', ['*', 'tenant:'.$tenant->id])->plainTextToken;

        $this->withToken($token)
            ->postJson('/api/categories', [
                'name' => '',
                'type' => 'INVALID',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'type']);

        $this->withToken($token)
            ->withHeader('Accept', 'application/json')
            ->post('/api/categories', [
                'name' => 'Large Image',
                'image' => UploadedFile::fake()->image('large.png')->size(5121),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $image = UploadedFile::fake()->image('main-courses.png');

        $this->withToken($token)
            ->post('/api/categories', [
                'name' => 'Main Courses',
                'type' => 'VEG',
                'image' => $image,
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Main Courses')
            ->assertJsonPath('data.type', 'VEG')
            ->assertJsonPath('data.is_active', true);

        $created = $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $categoryId = $created->json('data.0.id');
        $imagePath = $created->json('data.0.image');

        expect($imagePath)->toStartWith('category/')
            ->and($imagePath)->not->toContain(storage_path());

        $tenant->run(function () use ($categoryId, $imagePath): void {
            Storage::disk('public')->assertExists($imagePath);

            expect(DB::connection('tenant')
                ->table('categories')
                ->where('id', $categoryId)
                ->value('image'))->toBe($imagePath);
        });

        $this->getJson("/api/categories/{$categoryId}")
            ->assertOk()
            ->assertJsonPath('data.id', $categoryId)
            ->assertJsonPath('data.name', 'Main Courses');

        $updatedImage = UploadedFile::fake()->image('desserts.png');

        $updated = $this->patch("/api/categories/{$categoryId}", [
            'name' => 'Desserts',
            'is_active' => false,
            'image' => $updatedImage,
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Desserts')
            ->assertJsonPath('data.is_active', false);
        $updatedImagePath = $updated->json('data.image');

        expect($updatedImagePath)->toStartWith('category/')
            ->and($updatedImagePath)->not->toBe($imagePath);
        $tenant->run(function () use ($updatedImagePath): void {
            Storage::disk('public')->assertExists($updatedImagePath);
        });

        $this->deleteJson("/api/categories/{$categoryId}")
            ->assertOk()
            ->assertJsonPath('message', 'Category deleted successfully.')
            ->assertJsonPath('data', null);

        $this->getJson("/api/categories/{$categoryId}")
            ->assertNotFound();

        $tenant->run(function () use ($categoryId): void {
            expect(DB::connection('tenant')
                ->table('categories')
                ->where('id', $categoryId)
                ->value('deleted_at'))->not->toBeNull();
        });
    } finally {
        if ($tenant) {
            $tenant->delete();
        }
    }
});

it('isolates category lookups to the tenant selected by the token', function () {
    $firstTenant = null;
    $secondTenant = null;

    try {
        $firstTenant = Tenant::create(['name' => 'First Category Restaurant']);
        $secondTenant = Tenant::create(['name' => 'Second Category Restaurant']);
        attachDefaultTestSubscriptionToTenant($firstTenant);
        attachDefaultTestSubscriptionToTenant($secondTenant);
        $user = User::factory()->create();
        $firstTenant->users()->attach($user);
        $secondTenant->users()->attach($user);
        $category = $firstTenant->run(fn () => Category::query()->create([
            'name' => 'Private Category',
            'type' => 'BOTH',
        ]));
        $token = $user->createToken('POS tablet', ['*', 'tenant:'.$secondTenant->id])->plainTextToken;

        Auth::forgetGuards();

        $this->withToken($token)
            ->getJson('/api/categories/'.$category->id)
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
