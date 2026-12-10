<?php

use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\TokenController;
use App\Http\Controllers\Api\Captain\CaptainController;
use App\Http\Controllers\Api\Cart\CartController;
use App\Http\Controllers\Api\Category\CategoryController;
use App\Http\Controllers\Api\Customer\CustomerController;
use App\Http\Controllers\Api\CustomerReward\CustomerRewardController;
use App\Http\Controllers\Api\Dashboard\DashboardController;
use App\Http\Controllers\Api\Material\MaterialController;
use App\Http\Controllers\Api\Material\MaterialTransactionController;
use App\Http\Controllers\Api\MenuItem\MenuAddonController;
use App\Http\Controllers\Api\MenuItem\MenuItemController;
use App\Http\Controllers\Api\MenuItem\MenuVariantController;
use App\Http\Controllers\Api\Order\OrderController;
use App\Http\Controllers\Api\Purchase\PurchaseController;
use App\Http\Controllers\Api\Restaurant\RestaurantController;
use App\Http\Controllers\Api\Settings\SettingsController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\Table\ReservationController;
use App\Http\Controllers\Api\Table\TableController;
use App\Http\Controllers\Api\Waiter\WaiterController;
use App\Http\Controllers\Api\WhatsappBillingController;
use App\Http\Middleware\EnsureRestaurantOwner;
use App\Http\Middleware\InitializeTenantFromToken;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::post('/login', [TokenController::class, 'store'])->middleware('throttle:6,1')->name('api.auth.token.store');
Route::post('/forgot-password', [PasswordResetController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('api.auth.password.email');
Route::post('/reset-password', [PasswordResetController::class, 'update'])
    ->middleware('throttle:6,1')
    ->name('api.auth.password.update');

Route::middleware('auth:sanctum')->group(function () {
    Route::delete('/auth/token', [TokenController::class, 'destroy'])->name('api.auth.token.destroy');
    Route::get('/restaurants', [RestaurantController::class, 'index'])->name('api.restaurants.index');
    Route::middleware(InitializeTenantFromToken::class)->group(function () {
        Route::get('/restaurant', [RestaurantController::class, 'show'])->name('api.restaurant.show');
        Route::get('/subscription', [SubscriptionController::class, 'show'])->name('api.subscription.show');
        Route::post('whatsapp-billing/test', [WhatsappBillingController::class, 'sendTestMessage'])
            ->name('api.whatsapp-billing.test');
        Route::post('whatsapp-billing/invoice-test', [WhatsappBillingController::class, 'dispatchInvoiceTest'])
            ->name('api.whatsapp-billing.invoice-test');
        Route::middleware(EnsureRestaurantOwner::class)->group(function () {
            Route::apiResource('captains', CaptainController::class)
                ->names([
                    'index' => 'api.captains.index',
                    'store' => 'api.captains.store',
                    'show' => 'api.captains.show',
                    'update' => 'api.captains.update',
                    'destroy' => 'api.captains.destroy',
                ]);
        });
        Route::apiResource('categories', CategoryController::class)->names(['index' => 'api.categories.index', 'store' => 'api.categories.store', 'show' => 'api.categories.show', 'update' => 'api.categories.update', 'destroy' => 'api.categories.destroy']);
        Route::get('materials/master-list', [MaterialController::class, 'masterList'])
            ->name('api.materials.master-list');
        Route::post('materials/import-master-list', [MaterialController::class, 'importMasterList'])
            ->name('api.materials.import-master-list');
        Route::apiResource('materials', MaterialController::class)
            ->names(['index' => 'api.materials.index', 'store' => 'api.materials.store', 'show' => 'api.materials.show', 'update' => 'api.materials.update', 'destroy' => 'api.materials.destroy']);
        Route::get('materials/{material}/transactions', [MaterialTransactionController::class, 'index'])
            ->name('api.materials.transactions.index');
        Route::post('materials/{material}/transactions', [MaterialTransactionController::class, 'store'])
            ->name('api.materials.transactions.store');
        Route::get('purchases', [PurchaseController::class, 'index'])->name('api.purchases.index');
        Route::post('purchases', [PurchaseController::class, 'store'])->name('api.purchases.store');
        Route::get('purchases/{purchase}', [PurchaseController::class, 'show'])->name('api.purchases.show');
        Route::apiResource('menu-items', MenuItemController::class)->names(['index' => 'api.menu-items.index', 'store' => 'api.menu-items.store', 'show' => 'api.menu-items.show', 'update' => 'api.menu-items.update', 'destroy' => 'api.menu-items.destroy']);
        Route::apiResource('menu-items.variants', MenuVariantController::class)->names(['index' => 'api.menu-items.variants.index', 'store' => 'api.menu-items.variants.store', 'show' => 'api.menu-items.variants.show', 'update' => 'api.menu-items.variants.update', 'destroy' => 'api.menu-items.variants.destroy']);
        Route::apiResource('menu-items.addons', MenuAddonController::class)->names(['index' => 'api.menu-items.addons.index', 'store' => 'api.menu-items.addons.store', 'show' => 'api.menu-items.addons.show', 'update' => 'api.menu-items.addons.update', 'destroy' => 'api.menu-items.addons.destroy']);
        Route::apiResource('tables', TableController::class)
            ->names(['index' => 'api.tables.index', 'store' => 'api.tables.store', 'show' => 'api.tables.show', 'update' => 'api.tables.update', 'destroy' => 'api.tables.destroy']);
        Route::apiResource('waiter', WaiterController::class)
            ->names(['index' => 'api.waiter.index', 'store' => 'api.waiter.store', 'show' => 'api.waiter.show', 'update' => 'api.waiter.update', 'destroy' => 'api.waiter.destroy']);
        Route::apiResource('customer', CustomerController::class)
            ->names(['index' => 'api.customer.index', 'store' => 'api.customer.store', 'show' => 'api.customer.show', 'update' => 'api.customer.update', 'destroy' => 'api.customer.destroy']);
        Route::apiResource('settings', SettingsController::class)
            ->names(['index' => 'api.settings.index', 'store' => 'api.settings.store', 'show' => 'api.settings.show', 'update' => 'api.settings.update', 'destroy' => 'api.settings.destroy']);

        Route::get('customer-rewards/points', [CustomerRewardController::class, 'balance'])
            ->name('api.customer-rewards.balance');
        Route::post('customer-rewards/preview', [CustomerRewardController::class, 'preview'])
            ->name('api.customer-rewards.preview');
        Route::post('customer-rewards/calculate', [CustomerRewardController::class, 'calculate'])
            ->name('api.customer-rewards.calculate');
        Route::post('customer-rewards/redeem', [CustomerRewardController::class, 'redeem'])
            ->name('api.customer-rewards.redeem');

        Route::get('dashboard-statistics', [DashboardController::class, 'statistics'])
            ->name('api.dashboard.statistics');

        Route::prefix('cart/{tableId}')
            ->group(function () {
                Route::get('/', [CartController::class, 'show']);
                Route::post('/', [CartController::class, 'store']);
                Route::delete('/', [CartController::class, 'clear']);
                Route::post('items', [CartController::class, 'addItem']);
                Route::put('items/{itemId}', [CartController::class, 'updateItem']);
                Route::delete('items/{itemId}', [CartController::class, 'removeItem']);
                Route::put('discount', [CartController::class, 'setDiscount']);
                Route::put('tax', [CartController::class, 'setTax']);
                Route::post('checkout', [CartController::class, 'checkout']);
            });

        Route::apiResource('tablereservation', ReservationController::class)
            ->parameters(['tablereservation' => 'reservation'])->names([
                'index' => 'api.tablereservations.index',
                'store' => 'api.tablereservations.store',
                'show' => 'api.tablereservations.show',
                'update' => 'api.tablereservations.update',
                'destroy' => 'api.tablereservations.destroy',
            ]);

        Route::prefix('orders')->group(function () {
            Route::get('/', [OrderController::class, 'index']);
            Route::get('table/{tableId}', [OrderController::class, 'byTable']);
            Route::get('invoice/{invoiceNumber}', [OrderController::class, 'showByInvoice']);
            Route::get('{id}', [OrderController::class, 'show']);
            Route::post('/', [OrderController::class, 'store']);
            Route::put('{id}', [OrderController::class, 'update']);
            Route::delete('{id}', [OrderController::class, 'destroy']);
        });

    });

});

Route::apiresource('restaurants', RestaurantController::class)->only(['index', 'show'])->names(['index' => 'api.restaurants.index', 'show' => 'api.restaurants.show']);

Route::get('/run-queues', function () {
    Artisan::call('queue:work', [
        '--stop-when-empty' => true,
        '--tries' => 3,
        '--timeout' => 120,
    ]);

    return response()->json([
        'status' => true,
        'message' => 'All pending queue jobs have been processed successfully.',
        'output' => Artisan::output(),
    ]);
});
