<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('returns monthly completed revenue and net sales for the current year', function () {
    $this->getJson('/api/dashboard-sales-overview')
        ->assertUnauthorized();

    $tenant = Tenant::create(['name' => 'Sales Overview Restaurant']);

    try {
        attachDefaultTestSubscriptionToTenant($tenant);

        $user = User::factory()->create();
        $tenant->users()->attach($user);
        $token = $user->createToken('Dashboard', ['*', 'tenant:'.$tenant->id])->plainTextToken;
        $year = now()->year;

        $tenant->run(function () use ($year): void {
            $database = DB::connection('tenant');
            foreach ([
                ['JAN-PAID', Carbon::create($year, 1, 15), '120.00', '20.00', '90.00', 'completed', 'ordered'],
                ['JAN-ACTIVE', Carbon::create($year, 1, 16), '200.00', '0.00', '200.00', 'completed', 'active'],
                ['JAN-CANCELLED', Carbon::create($year, 1, 17), '300.00', '0.00', '300.00', 'completed', 'cancelled'],
                ['FEB-FAILED', Carbon::create($year, 2, 15), '80.00', '0.00', '80.00', 'failed', 'ordered'],
                ['LAST-YEAR', Carbon::create($year - 1, 12, 15), '50.00', '0.00', '50.00', 'completed', 'ordered'],
            ] as [$invoiceNumber, $createdAt, $subtotal, $discount, $paymentAmount, $paymentStatus, $cartStatus]) {
                $cartId = $database->table('carts')->insertGetId([
                    'status' => $cartStatus,
                    'subtotal' => $subtotal,
                    'discount_amount' => $discount,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
                $orderId = $database->table('orders')->insertGetId([
                    'cart_id' => $cartId,
                    'InvoiceNumber' => $invoiceNumber,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
                $database->table('payments')->insert([
                    'order_id' => $orderId,
                    'payment_method' => 'Cash',
                    'amount' => $paymentAmount,
                    'status' => $paymentStatus,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        });

        $this->withToken($token)
            ->getJson('/api/dashboard-sales-overview')
            ->assertOk()
            ->assertJsonPath('data.period', 'this_year')
            ->assertJsonPath('data.year', $year)
            ->assertJsonCount(12, 'data.months')
            ->assertJsonPath('data.months.0.month', 'Jan')
            ->assertJsonPath('data.months.0.revenue', 90)
            ->assertJsonPath('data.months.0.net_sales', 100)
            ->assertJsonPath('data.months.0.profit', -10)
            ->assertJsonPath('data.months.1.revenue', 0)
            ->assertJsonPath('data.months.1.net_sales', 0)
            ->assertJsonPath('data.months.1.profit', 0);
    } finally {
        $tenant->delete();
    }
});
