<?php

use App\Models\Customer;
use App\Models\CustomerReward;
use App\Models\Settings;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('keeps customer points and records each calculate request using proportional spend', function () {
    $context = createCustomerRewardTenantContext();
    $tenant = $context['tenant'];

    try {
        $settingsId = $tenant->run(function (): int {
            return (int) Settings::query()->create([
                'business_name' => 'Reward Test Restaurant',
                'business_email' => 'rewards@example.test',
            ])->getKey();
        });

        $customerId = $tenant->run(function (): int {
            return (int) Customer::query()->create([
                'name' => 'Legacy Reward Customer',
                'phone' => '5550001001',
            ])->getKey();
        });

        $this->postJson('/api/customer-rewards/calculate', [
            'customer_id' => $customerId,
            'amount' => '150.00',
            'reference' => 'receipt-1001',
        ])->assertUnauthorized();

        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/calculate', [
                'customer_id' => $customerId,
                'amount' => '0.00',
                'reference' => 'receipt-1001',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount');

        $this->withToken($context['token'])
            ->putJson('/api/settings/'.$settingsId, [
                'clp_minimum_spend' => '1000.00',
                'clp_reward_per_points_value' => '30.00',
                'clp_points_per_minimum_spend' => 10,
            ])
            ->assertOk()
            ->assertJsonPath('data.clp_minimum_spend', '1000.00')
            ->assertJsonPath('data.clp_reward_per_points_value', '30.00')
            ->assertJsonPath('data.clp_points_per_minimum_spend', 10);

        $payload = [
            'customer_id' => $customerId,
            'amount' => '1500.00',
            'reference' => 'receipt-1001',
        ];

        $createdResponse = $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/calculate', $payload)
            ->assertCreated()
            ->assertJsonPath('data.customer_id', $customerId)
            ->assertJsonPath('data.points_awarded', '15.00')
            ->assertJsonPath('data.entry_type', CustomerReward::ENTRY_TYPE_CREDIT)
            ->assertJsonPath('data.reference', 'receipt-1001')
            ->assertJsonPath('data.balance', '15.00')
            ->assertJsonPath('data.replayed', false);

        $rewardId = $createdResponse->json('data.id');

        $secondRewardResponse = $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/calculate', [
                'customer_id' => $customerId,
                'amount' => '1000.00',
                'reference' => 'receipt-1002',
            ])
            ->assertCreated()
            ->assertJsonPath('data.points_awarded', '10.00')
            ->assertJsonPath('data.balance', '25.00');
        $secondRewardId = $secondRewardResponse->json('data.id');

        expect($secondRewardId)->not->toBe($rewardId);

        $duplicateReferenceResponse = $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/calculate', [
                'customer_id' => $customerId,
                'amount' => '1000.00',
                'reference' => 'receipt-1002',
            ])
            ->assertCreated()
            ->assertJsonPath('data.points_awarded', '10.00')
            ->assertJsonPath('data.balance', '35.00')
            ->assertJsonPath('data.replayed', false);
        expect($duplicateReferenceResponse->json('data.id'))->not->toBe($secondRewardId);

        $customerPoints = $tenant->run(fn (): string => Customer::query()
            ->findOrFail($customerId)
            ->points);
        expect($customerPoints)->toBe('35.00');

        $rewardEntryCount = $tenant->run(fn (): int => CustomerReward::query()
            ->where('customer_id', $customerId)
            ->count());
        expect($rewardEntryCount)->toBe(3);

        $secondCustomerId = $tenant->run(function (): int {
            return (int) Customer::query()->create([
                'name' => 'Second Reward Customer',
                'phone' => '5550001003',
            ])->getKey();
        });

        $zeroPointResponse = $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/calculate', [
                'customer_id' => $secondCustomerId,
                'amount' => '750.00',
                'reference' => 'receipt-1003',
            ])
            ->assertCreated()
            ->assertJsonPath('data.points_awarded', '0.00')
            ->assertJsonPath('data.balance', '0.00');

        $this->withToken($context['token'])
            ->putJson('/api/settings/'.$settingsId, [
                'clp_minimum_spend' => '500.00',
            ])
            ->assertOk();

        $updatedRewardResponse = $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/calculate', [
                'customer_id' => $secondCustomerId,
                'amount' => '750.00',
                'reference' => 'receipt-1003',
            ])
            ->assertCreated()
            ->assertJsonPath('data.points_awarded', '15.00')
            ->assertJsonPath('data.balance', '15.00')
            ->assertJsonPath('data.replayed', false);
        expect($updatedRewardResponse->json('data.id'))->not->toBe($zeroPointResponse->json('data.id'));

        $secondCustomerPoints = $tenant->run(fn (): string => Customer::query()
            ->findOrFail($secondCustomerId)
            ->points);
        expect($secondCustomerPoints)->toBe('15.00');

        $rewardCount = $tenant->run(fn (): int => CustomerReward::query()->count());

        expect($rewardCount)->toBe(5);
    } finally {
        $tenant->delete();
    }
});

it('allows zero clp minimum spend when creating and updating settings', function () {
    $context = createCustomerRewardTenantContext();
    $tenant = $context['tenant'];

    try {
        $createdSettings = $this->withToken($context['token'])
            ->postJson('/api/settings', [
                'business_name' => 'Zero Spend Restaurant',
                'business_email' => 'zero-spend@example.test',
                'clp_minimum_spend' => '0.00',
            ])
            ->assertCreated()
            ->assertJsonPath('data.clp_minimum_spend', '0.00');

        $settingsId = $createdSettings->json('data.id');
        $tenant->run(fn () => expect(
            Settings::query()->whereKey($settingsId)->value('metrial_manage_type'),
        )->toBe('manual'));

        $this->withToken($context['token'])
            ->putJson('/api/settings/'.$settingsId, [
                'clp_minimum_spend' => '0.00',
            ])
            ->assertOk()
            ->assertJsonPath('data.clp_minimum_spend', '0.00');
    } finally {
        $tenant->delete();
    }
});

it('rejects automatic material management until the service is available', function () {
    $context = createCustomerRewardTenantContext();
    $tenant = $context['tenant'];

    try {
        $settingsId = $tenant->run(fn (): int => (int) Settings::query()->create([
            'business_name' => 'Material Management Restaurant',
            'business_email' => 'material-management@example.test',
        ])->getKey());

        $this->withToken($context['token'])
            ->postJson('/api/settings', [
                'business_name' => 'Material Management Restaurant',
                'business_email' => 'material-management@example.test',
                'metrial_manage_type' => 'auto',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.metrial_manage_type.0', 'This service is under process');

        $this->withToken($context['token'])
            ->putJson('/api/settings/'.$settingsId, [
                'metrial_manage_type' => 'auto',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.metrial_manage_type.0', 'This service is under process');

        $tenant->run(fn () => expect(
            Settings::query()->whereKey($settingsId)->value('metrial_manage_type'),
        )->toBe('manual'));

        $this->withToken($context['token'])
            ->putJson('/api/settings/'.$settingsId, [
                'metrial_manage_type' => 'manual',
            ])
            ->assertOk()
            ->assertJsonPath('data.metrial_manage_type', 'manual');
    } finally {
        $tenant->delete();
    }
});

it('rejects reward operations when any loyalty setting is zero', function () {
    $context = createCustomerRewardTenantContext();
    $tenant = $context['tenant'];

    try {
        $records = $tenant->run(function (): array {
            $settings = Settings::query()->create([
                'business_name' => 'Reward Test Restaurant',
                'business_email' => 'rewards@example.test',
                'clp_minimum_spend' => '1000.00',
                'clp_points_per_minimum_spend' => 10,
                'clp_reward_per_points_value' => '30.00',
            ]);

            $customer = Customer::query()->create([
                'name' => 'Reward Customer',
                'phone' => '5550001002',
            ]);
            $customer->forceFill(['points' => '20.00'])->save();

            return [
                'settings_id' => (int) $settings->getKey(),
                'customer_id' => (int) $customer->getKey(),
            ];
        });

        $setSetting = function (string $column, string $value) use ($tenant, $records): void {
            $tenant->run(function () use ($column, $value, $records): void {
                Settings::query()
                    ->findOrFail($records['settings_id'])
                    ->forceFill([$column => $value])
                    ->save();
            });
        };

        $setSetting('clp_minimum_spend', '0');
        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/calculate', [
                'customer_id' => $records['customer_id'],
                'amount' => '1500.00',
                'reference' => 'receipt-2001',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Customer reward system is not configured.');

        $setSetting('clp_minimum_spend', '1000.00');
        $setSetting('clp_points_per_minimum_spend', '0');
        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/preview', [
                'customer_id' => $records['customer_id'],
                'amount' => '1500.00',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Customer reward system is not configured.');

        $setSetting('clp_points_per_minimum_spend', '10');
        $setSetting('clp_reward_per_points_value', '0');
        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/redeem', [
                'customer_id' => $records['customer_id'],
                'points_to_redeem' => '1.00',
                'order_amount' => '100.00',
                'reference' => 'redemption-2001',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Customer reward system is not configured.');

        $setSetting('clp_minimum_spend', '0.00');
        $setSetting('clp_points_per_minimum_spend', '0');
        $setSetting('clp_reward_per_points_value', '0.00');

        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/calculate', [
                'customer_id' => $records['customer_id'],
                'amount' => '1500.00',
                'reference' => 'receipt-2002',
            ])
            ->assertOk()
            ->assertJsonPath('data.points_awarded', '0.00')
            ->assertJsonPath('data.balance', '20.00')
            ->assertJsonPath('data.noop', true);

        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/preview', [
                'customer_id' => $records['customer_id'],
                'amount' => '1500.00',
            ])
            ->assertOk()
            ->assertJsonPath('data.points_awarded', '0.00')
            ->assertJsonPath('data.current_balance', '20.00')
            ->assertJsonPath('data.projected_balance', '20.00')
            ->assertJsonPath('data.noop', true);

        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/redeem', [
                'customer_id' => $records['customer_id'],
                'points_to_redeem' => '1.00',
                'order_amount' => '100.00',
                'reference' => 'redemption-2002',
            ])
            ->assertOk()
            ->assertJsonPath('data.points_redeemed', '0.00')
            ->assertJsonPath('data.discount_amount', '0.00')
            ->assertJsonPath('data.balance', '20.00')
            ->assertJsonPath('data.noop', true);

        $this->withToken($context['token'])
            ->getJson('/api/customer-rewards/points?phone=5550001002')
            ->assertOk()
            ->assertJsonPath('data.points', '20.00')
            ->assertJsonPath('data.discount_amount', '0.00')
            ->assertJsonPath('data.noop', true);

        $storedState = $tenant->run(fn (): array => [
            Customer::query()->findOrFail($records['customer_id'])->points,
            CustomerReward::query()->count(),
        ]);

        expect($storedState)->toBe(['20.00', 0]);
    } finally {
        $tenant->delete();
    }
});

it('backfills customer point balances from existing reward records', function () {
    $context = createCustomerRewardTenantContext();
    $tenant = $context['tenant'];

    try {
        $customerId = $tenant->run(function (): int {
            $customer = Customer::query()->create([
                'name' => 'Reward Customer',
                'phone' => '5550001004',
            ]);

            CustomerReward::query()->create([
                'customer_id' => $customer->id,
                'points' => 20,
                'entry_type' => CustomerReward::ENTRY_TYPE_CREDIT,
                'reference' => 'legacy-credit',
            ]);

            CustomerReward::query()->create([
                'customer_id' => $customer->id,
                'points' => 5,
                'entry_type' => CustomerReward::ENTRY_TYPE_DEBIT,
                'reference' => 'legacy-debit',
            ]);

            Schema::table('customers', function (Blueprint $table): void {
                $table->dropColumn('points');
            });

            $migration = require database_path('migrations/tenant/2026_11_30_100011_add_points_to_customers_table.php');
            $migration->up();

            return (int) $customer->getKey();
        });

        $customerPoints = $tenant->run(fn (): string => Customer::query()
            ->findOrFail($customerId)
            ->points);

        expect($customerPoints)->toBe('15.00');
    } finally {
        $tenant->delete();
    }
});

it('replays a redemption reference without deducting points again', function () {
    $context = createCustomerRewardTenantContext();
    $tenant = $context['tenant'];

    try {
        $customerId = $tenant->run(function (): int {
            Settings::query()->create([
                'business_name' => 'Reward Test Restaurant',
                'business_email' => 'rewards@example.test',
                'clp_minimum_spend' => '1000.00',
                'clp_points_per_minimum_spend' => 10,
                'clp_reward_per_points_value' => '30.00',
            ]);

            return (int) Customer::query()->create([
                'name' => 'Reward Customer',
                'phone' => '5550001005',
            ])->getKey();
        });

        $payload = [
            'customer_id' => $customerId,
            'points_to_redeem' => 15,
            'order_amount' => '450.00',
            'reference' => 'redemption-3001',
        ];

        Auth::forgetGuards();
        $this->postJson('/api/customer-rewards/redeem', $payload)
            ->assertUnauthorized();

        Auth::forgetGuards();
        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/calculate', [
                'customer_id' => $customerId,
                'amount' => '3000.00',
                'reference' => 'receipt-3001',
            ])
            ->assertCreated()
            ->assertJsonPath('data.points_awarded', '30.00');
        $redemptionResponse = $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/redeem', $payload)
            ->assertCreated()
            ->assertJsonPath('data.points_redeemed', '15.00')
            ->assertJsonPath('data.discount_amount', '450.00')
            ->assertJsonPath('data.balance', '15.00')
            ->assertJsonPath('data.entry_type', CustomerReward::ENTRY_TYPE_DEBIT)
            ->assertJsonPath('data.replayed', false);

        $secondRedemptionResponse = $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/redeem', $payload)
            ->assertOk()
            ->assertJsonPath('data.points_redeemed', '15.00')
            ->assertJsonPath('data.discount_amount', '450.00')
            ->assertJsonPath('data.balance', '15.00')
            ->assertJsonPath('data.replayed', true);

        expect($secondRedemptionResponse->json('data.id'))->toBe($redemptionResponse->json('data.id'));

        $customerPoints = $tenant->run(fn (): string => Customer::query()
            ->findOrFail($customerId)
            ->points);
        expect($customerPoints)->toBe('15.00');

        $debitCount = $tenant->run(fn (): int => CustomerReward::query()
            ->where('customer_id', $customerId)
            ->where('entry_type', CustomerReward::ENTRY_TYPE_DEBIT)
            ->count());
        expect($debitCount)->toBe(1);
    } finally {
        $tenant->delete();
    }
});

it('deducts only the reward points used by the order and supports later orders', function () {
    $context = createCustomerRewardTenantContext();
    $tenant = $context['tenant'];

    try {
        $customerId = $tenant->run(function (): int {
            Settings::query()->create([
                'business_name' => 'Reward Test Restaurant',
                'business_email' => 'partial-rewards@example.test',
                'clp_minimum_spend' => '1000.00',
                'clp_points_per_minimum_spend' => 10,
                'clp_reward_per_points_value' => '1.00',
            ]);

            $customer = Customer::query()->create([
                'name' => 'Partial Reward Customer',
                'phone' => '5550001011',
            ]);
            $customer->forceFill(['points' => '100.00'])->save();

            return (int) $customer->getKey();
        });

        $firstPayload = [
            'customer_id' => $customerId,
            'points_to_redeem' => '100.00',
            'order_amount' => '80.00',
            'reference' => 'partial-redemption-order-1',
        ];

        $firstResponse = $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/redeem', $firstPayload)
            ->assertCreated()
            ->assertJsonPath('data.points_redeemed', '80.00')
            ->assertJsonPath('data.discount_amount', '80.00')
            ->assertJsonPath('data.balance', '20.00')
            ->assertJsonPath('data.replayed', false);

        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/redeem', $firstPayload)
            ->assertOk()
            ->assertJsonPath('data.id', $firstResponse->json('data.id'))
            ->assertJsonPath('data.balance', '20.00')
            ->assertJsonPath('data.replayed', true);

        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/redeem', [
                'customer_id' => $customerId,
                'points_to_redeem' => '20.00',
                'order_amount' => '180.00',
                'reference' => 'partial-redemption-order-2',
            ])
            ->assertCreated()
            ->assertJsonPath('data.points_redeemed', '20.00')
            ->assertJsonPath('data.discount_amount', '20.00')
            ->assertJsonPath('data.balance', '0.00')
            ->assertJsonPath('data.replayed', false);

        $customerState = $tenant->run(fn (): array => [
            Customer::query()->findOrFail($customerId)->points,
            CustomerReward::query()
                ->where('customer_id', $customerId)
                ->where('entry_type', CustomerReward::ENTRY_TYPE_DEBIT)
                ->count(),
        ]);

        expect($customerState)->toBe(['0.00', 2]);
    } finally {
        $tenant->delete();
    }
});

it('calculates, stores, reports, and redeems fractional points to two decimal places', function () {
    $context = createCustomerRewardTenantContext();
    $tenant = $context['tenant'];

    try {
        $customerId = $tenant->run(function (): int {
            Settings::query()->create([
                'business_name' => 'Reward Test Restaurant',
                'business_email' => 'fractional-rewards@example.test',
                'clp_minimum_spend' => '1000.00',
                'clp_points_per_minimum_spend' => 10,
                'clp_reward_per_points_value' => '30.00',
            ]);

            return (int) Customer::query()->create([
                'name' => 'Fractional Reward Customer',
                'phone' => '5550001010',
            ])->getKey();
        });

        $schemaDetails = $tenant->run(fn (): array => [
            DB::connection('tenant')->getDriverName(),
            Schema::getColumnType('customers', 'points'),
            Schema::getColumnType('customer_rewards', 'points'),
        ]);
        $expectedColumnType = $schemaDetails[0] === 'sqlite'
            ? 'numeric'
            : 'decimal';
        expect(array_slice($schemaDetails, 1))->toBe([$expectedColumnType, $expectedColumnType]);

        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/calculate', [
                'customer_id' => $customerId,
                'amount' => '1050.00',
                'reference' => 'fractional-receipt-1',
            ])
            ->assertCreated()
            ->assertJsonPath('data.points_awarded', '10.50')
            ->assertJsonPath('data.balance', '10.50');

        $storedPoints = $tenant->run(fn (): array => [
            Customer::query()->findOrFail($customerId)->points,
            CustomerReward::query()->where('customer_id', $customerId)->firstOrFail()->points,
        ]);
        expect($storedPoints)->toBe(['10.50', '10.50']);

        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/preview', [
                'customer_id' => $customerId,
                'amount' => '1250.00',
            ])
            ->assertOk()
            ->assertJsonPath('data.points_awarded', '12.50')
            ->assertJsonPath('data.current_balance', '10.50')
            ->assertJsonPath('data.projected_balance', '23.00');

        $this->withToken($context['token'])
            ->getJson('/api/customer-rewards/points?phone=5550001010')
            ->assertOk()
            ->assertJsonPath('data.points', '10.50')
            ->assertJsonPath('data.discount_amount', '315.00');

        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/redeem', [
                'customer_id' => $customerId,
                'points_to_redeem' => '0.001',
                'order_amount' => '15.00',
                'reference' => 'invalid-fractional-redemption',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('points_to_redeem');

        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/redeem', [
                'customer_id' => $customerId,
                'points_to_redeem' => '0.50',
                'order_amount' => '15.00',
                'reference' => 'fractional-redemption-1',
            ])
            ->assertCreated()
            ->assertJsonPath('data.points_redeemed', '0.50')
            ->assertJsonPath('data.discount_amount', '15.00')
            ->assertJsonPath('data.balance', '10.00');

        $finalPoints = $tenant->run(fn (): string => Customer::query()
            ->findOrFail($customerId)
            ->points);
        expect($finalPoints)->toBe('10.00');

        $redeemedPoints = $tenant->run(fn (): string => CustomerReward::query()
            ->where('customer_id', $customerId)
            ->where('entry_type', CustomerReward::ENTRY_TYPE_DEBIT)
            ->firstOrFail()
            ->points);
        expect($redeemedPoints)->toBe('0.50');
    } finally {
        $tenant->delete();
    }
});

it('rejects redemptions above the customer balance', function () {
    $context = createCustomerRewardTenantContext();
    $tenant = $context['tenant'];

    try {
        $customerId = $tenant->run(function (): int {
            Settings::query()->create([
                'business_name' => 'Reward Test Restaurant',
                'business_email' => 'rewards@example.test',
                'clp_minimum_spend' => '1000.00',
                'clp_points_per_minimum_spend' => 10,
                'clp_reward_per_points_value' => '30.00',
            ]);

            return (int) Customer::query()->create([
                'name' => 'Reward Customer',
                'phone' => '5550001006',
            ])->getKey();
        });

        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/calculate', [
                'customer_id' => $customerId,
                'amount' => '4000.00',
                'reference' => 'receipt-4001',
            ])
            ->assertCreated()
            ->assertJsonPath('data.points_awarded', '40.00');

        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/redeem', [
                'customer_id' => $customerId,
                'points_to_redeem' => 41,
                'order_amount' => '1200.00',
                'reference' => 'redemption-4001',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Customer does not have enough reward points.');

        $customerPoints = $tenant->run(fn (): string => Customer::query()
            ->findOrFail($customerId)
            ->points);

        expect($customerPoints)->toBe('40.00');

        $debitCount = $tenant->run(fn (): int => CustomerReward::query()
            ->where('customer_id', $customerId)
            ->where('entry_type', CustomerReward::ENTRY_TYPE_DEBIT)
            ->count());
        expect($debitCount)->toBe(0);
    } finally {
        $tenant->delete();
    }
});

it('returns a customer point balance and its rupee discount by phone number', function () {
    $context = createCustomerRewardTenantContext();
    $tenant = $context['tenant'];

    try {
        $tenant->run(function (): void {
            Settings::query()->create([
                'business_name' => 'Reward Test Restaurant',
                'business_email' => 'rewards@example.test',
                'clp_minimum_spend' => '1000.00',
                'clp_points_per_minimum_spend' => 10,
                'clp_reward_per_points_value' => '30.00',
            ]);

            $customer = Customer::query()->create([
                'name' => 'Reward Customer',
                'phone' => '5550001007',
            ]);
            $customer->forceFill(['points' => 12])->save();
        });

        Auth::forgetGuards();
        $this->getJson('/api/customer-rewards/points?phone=5550001007')
            ->assertUnauthorized();

        Auth::forgetGuards();
        $this->withToken($context['token'])
            ->getJson('/api/customer-rewards/points?phone=5550001007')
            ->assertOk()
            ->assertJsonPath('data.name', 'Reward Customer')
            ->assertJsonPath('data.phone', '5550001007')
            ->assertJsonPath('data.points', '12.00')
            ->assertJsonPath('data.discount_amount', '360.00');

        $this->withToken($context['token'])
            ->getJson('/api/customer-rewards/points?phone=5550001999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Customer not found.');

        $this->withToken($context['token'])
            ->getJson('/api/customer-rewards/points')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
    } finally {
        $tenant->delete();
    }
});

it('previews points without creating a reward record or changing the customer balance', function () {
    $context = createCustomerRewardTenantContext();
    $tenant = $context['tenant'];

    try {
        $customerId = $tenant->run(function (): int {
            Settings::query()->create([
                'business_name' => 'Reward Test Restaurant',
                'business_email' => 'rewards@example.test',
                'clp_minimum_spend' => '1000.00',
                'clp_points_per_minimum_spend' => 10,
                'clp_reward_per_points_value' => '30.00',
            ]);

            $customer = Customer::query()->create([
                'name' => 'Preview Customer',
                'phone' => '5550001008',
            ]);
            $customer->forceFill(['points' => 20])->save();

            return (int) $customer->getKey();
        });

        Auth::forgetGuards();
        $this->postJson('/api/customer-rewards/preview', [
            'customer_id' => $customerId,
            'amount' => '1500.00',
        ])->assertUnauthorized();

        Auth::forgetGuards();
        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/preview', [
                'customer_id' => $customerId,
                'amount' => '1500.00',
            ])
            ->assertOk()
            ->assertJsonPath('data.customer_id', $customerId)
            ->assertJsonPath('data.amount', '1500.00')
            ->assertJsonPath('data.points_awarded', '15.00')
            ->assertJsonPath('data.current_balance', '20.00')
            ->assertJsonPath('data.projected_balance', '35.00');

        $this->withToken($context['token'])
            ->postJson('/api/customer-rewards/preview', [
                'customer_id' => $customerId,
                'amount' => '999.99',
            ])
            ->assertOk()
            ->assertJsonPath('data.points_awarded', '0.00')
            ->assertJsonPath('data.projected_balance', '20.00');

        $customerPoints = $tenant->run(fn (): string => Customer::query()
            ->findOrFail($customerId)
            ->points);
        expect($customerPoints)->toBe('20.00');

        $rewardCount = $tenant->run(fn (): int => CustomerReward::query()
            ->where('customer_id', $customerId)
            ->count());
        expect($rewardCount)->toBe(0);
    } finally {
        $tenant->delete();
    }
});

/**
 * @return array{tenant: Tenant, user: User, token: string}
 */
function createCustomerRewardTenantContext(): array
{
    $tenant = Tenant::create(['name' => 'Reward API Restaurant']);
    attachDefaultTestSubscriptionToTenant($tenant);
    $user = User::factory()->create();
    $tenant->users()->attach($user);
    $token = $user->createToken('reward-api-test', [
        '*',
        'tenant:'.$tenant->id,
    ])->plainTextToken;

    return compact('tenant', 'user', 'token');
}
