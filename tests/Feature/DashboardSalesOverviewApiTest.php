<?php

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('returns daily completed revenue and net material costs for the current month', function () {
    $this->getJson('/api/dashboard-statistics')
        ->assertUnauthorized();

    $tenant = Tenant::create(['name' => 'Sales Overview Restaurant']);

    try {
        attachDefaultTestSubscriptionToTenant($tenant);

        $user = User::factory()->create();
        $tenant->users()->attach($user);
        $token = $user->createToken('Dashboard', ['*', 'tenant:'.$tenant->id])->plainTextToken;
        $year = now()->year;
        $currentMonthStart = now()->copy()->startOfMonth();
        $salesDate = $currentMonthStart->copy()->addDays(14);

        $tenant->run(function () use ($currentMonthStart, $salesDate): void {
            $database = DB::connection('tenant');
            foreach ([
                ['CURRENT-MONTH-PAID', $salesDate, '120.00', '20.00', '90.00', 'completed', 'ordered'],
                ['CURRENT-MONTH-ACTIVE', $salesDate->copy()->addDay(), '200.00', '0.00', '200.00', 'completed', 'active'],
                ['CURRENT-MONTH-CANCELLED', $salesDate->copy()->addDays(2), '300.00', '0.00', '300.00', 'completed', 'cancelled'],
                ['CURRENT-MONTH-FAILED', $salesDate->copy()->addDays(3), '80.00', '0.00', '80.00', 'failed', 'ordered'],
                ['PREVIOUS-YEAR', $currentMonthStart->copy()->subYear()->addDays(14), '50.00', '0.00', '50.00', 'completed', 'ordered'],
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
                    'created_at' => $createdAt->copy()->addDay(),
                    'updated_at' => $createdAt->copy()->addDay(),
                ]);
            }

            $materialId = $database->table('materials')->insertGetId([
                'item_name' => 'Cooking Oil',
                'unit_type' => 'litere',
                'initial_stock' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ([
                ['stock out', 40],
                ['return', 5],
                ['stock in', 1000],
            ] as [$transactionType, $amount]) {
                $database->table('material_transactions')->insert([
                    'material_id' => $materialId,
                    'transaction_type' => $transactionType,
                    'item_name' => 'Cooking Oil',
                    'unit_type' => 'litere',
                    'quantity' => 1,
                    'amount' => $amount,
                    'transaction_date' => $salesDate->toDateString(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        $response = $this->withToken($token)
            ->getJson('/api/dashboard-statistics')
            ->assertOk()
            ->assertJsonPath('data.sales_overview.period', 'this_month')
            ->assertJsonPath('data.sales_overview.year', $year)
            ->assertJsonCount($currentMonthStart->daysInMonth, 'data.sales_overview.days')
            ->assertJsonPath('data.sales_overview.days.0.date', $currentMonthStart->toDateString())
            ->assertJsonPath('data.sales_overview.days.14.date', $salesDate->toDateString())
            ->assertJsonPath('data.sales_overview.days.14.revenue', 90)
            ->assertJsonPath('data.sales_overview.days.14.total_cost', 35)
            ->assertJsonPath('data.sales_overview.days.14.profit', 55)
            ->assertJsonPath('data.sales_overview.days.15.date', $salesDate->copy()->addDay()->toDateString())
            ->assertJsonPath('data.sales_overview.days.15.revenue', 0)
            ->assertJsonPath('data.sales_overview.days.15.total_cost', 0)
            ->assertJsonPath('data.sales_overview.days.15.profit', 0);

        expect(array_key_exists('months', $response->json('data.sales_overview')))->toBeFalse()
            ->and(array_key_exists('net_sales', $response->json('data.sales_overview.days.14')))->toBeFalse();
    } finally {
        $tenant->delete();
    }
});
