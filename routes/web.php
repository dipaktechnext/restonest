<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PlanCatalogController;
use App\Http\Controllers\Admin\RestaurantController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Middleware\EnsureMasterAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/reset-password', function (Request $request): View {
    $validated = $request->validate([
        'email' => ['required', 'email'],
        'token' => ['required', 'string'],
    ]);

    return view('auth.reset-password', $validated);
})->name('password.reset');

Route::get('/login', [SessionController::class, 'create'])->name('login');
Route::post('/login', [SessionController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('login.store');
Route::post('/logout', [SessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', EnsureMasterAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])
            ->name('dashboard');
        Route::get('/plans', [DashboardController::class, 'plans'])
            ->name('plans.index');
        Route::post('/plans', [PlanCatalogController::class, 'storePlan'])
            ->name('plans.store');
        Route::put('/plans/{plan}', [PlanCatalogController::class, 'updatePlan'])
            ->whereNumber('plan')
            ->name('plans.update');
        Route::delete('/plans/{plan}', [PlanCatalogController::class, 'destroyPlan'])
            ->whereNumber('plan')
            ->name('plans.destroy');
        Route::post('/features', [PlanCatalogController::class, 'storeFeature'])
            ->name('features.store');
        Route::put('/features/{feature}', [PlanCatalogController::class, 'updateFeature'])
            ->whereNumber('feature')
            ->name('features.update');
        Route::delete('/features/{feature}', [PlanCatalogController::class, 'destroyFeature'])
            ->whereNumber('feature')
            ->name('features.destroy');
        Route::get('/subscriptions', [DashboardController::class, 'subscriptions'])
            ->name('subscriptions.index');
        Route::get('/restaurants', [RestaurantController::class, 'index'])
            ->name('restaurants.index');
        Route::get('/restaurants/create', [RestaurantController::class, 'create'])
            ->name('restaurants.create');
        Route::get('/restaurants/{tenant}/edit', [RestaurantController::class, 'edit'])
            ->name('restaurants.edit');
        Route::put('/restaurants/{tenant}', [RestaurantController::class, 'update'])
            ->name('restaurants.update');
        Route::patch('/restaurants/{tenant}/status', [RestaurantController::class, 'updateStatus'])
            ->name('restaurants.status');
        Route::get('/restaurants/verify', [RestaurantController::class, 'verify'])
            ->name('restaurants.verify');
        Route::post('/restaurants/verify', [RestaurantController::class, 'verifyCode'])
            ->middleware('throttle:10,1')
            ->name('restaurants.verify.store');
        Route::post('/restaurants', [RestaurantController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('restaurants.store');
    });
