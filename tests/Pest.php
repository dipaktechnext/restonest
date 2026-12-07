<?php

use App\Models\Tenant;
use App\Services\Subscription\SubscriptionService;
use Database\Seeders\SubscriptionCatalogSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

function seedSubscriptionCatalogForTests(): void
{
    app(SubscriptionCatalogSeeder::class)->run();
}

function attachDefaultTestSubscriptionToTenant(Tenant $tenant): void
{
    app(SubscriptionService::class)->assignInitialPlan(
        $tenant,
        subscriptionPriceId('business', 'yearly'),
        null,
    );
}

function subscriptionPriceId(string $planCode, string $billingCycle): int
{
    seedSubscriptionCatalogForTests();

    $priceId = DB::connection(config('tenancy.database.central_connection'))
        ->table('subscription_plan_prices as prices')
        ->join('subscription_plan_versions as versions', 'versions.id', '=', 'prices.subscription_plan_version_id')
        ->join('subscription_plans as plans', 'plans.id', '=', 'versions.subscription_plan_id')
        ->where('plans.code', $planCode)
        ->where('prices.billing_cycle', $billingCycle)
        ->value('prices.id');

    if (! is_numeric($priceId)) {
        throw new RuntimeException('The requested subscription price is not available in the test catalog.');
    }

    return (int) $priceId;
}
