<?php

namespace App\Services\Api\CustomerReward;

use App\Exceptions\CustomerRewardRedemptionException;
use App\Models\Customer;
use App\Models\CustomerReward;
use App\Models\Settings;
use Illuminate\Support\Facades\DB;

class CustomerRewardService
{
    /**
     * @return array{customer: Customer, discount_amount: string, noop?: bool}|null
     */
    public function balanceByPhone(string $phone): ?array
    {
        $customer = Customer::on('tenant')
            ->where('phone', $phone)
            ->first();

        if (! $customer) {
            return null;
        }

        $settings = Settings::on('tenant')->first();

        if ($this->hasZeroRewardSettings($settings)) {
            return [
                'customer' => $customer,
                'discount_amount' => '0.00',
                'noop' => true,
            ];
        }

        if (! $this->hasConfiguredRewardSettings($settings)) {
            throw new CustomerRewardCalculationException('Customer reward system is not configured.');
        }

        $rupeesPerPoint = $settings->clp_reward_per_points_value;

        if (! is_numeric($rupeesPerPoint) || (float) $rupeesPerPoint <= 0) {
            throw new CustomerRewardCalculationException('Customer reward settings are missing or invalid.');
        }

        $rupeesPerPointInCents = $this->toMinorUnits($rupeesPerPoint);

        if ($rupeesPerPointInCents < 1) {
            throw new CustomerRewardCalculationException('Customer reward settings are missing or invalid.');
        }

        $discountInCents = $this->redemptionDiscountInCents(
            $this->toMinorUnits($customer->points),
            $rupeesPerPointInCents,
        );

        return [
            'customer' => $customer,
            'discount_amount' => $this->formatMinorUnits($discountInCents),
        ];
    }

    /**
     * @param  array{customer_id: int|string, amount: int|float|string, reference: string}  $attributes
     * @return array{reward: CustomerReward, balance: string, replayed: bool, noop?: bool}
     */
    public function calculate(array $attributes): array
    {
        return DB::connection('tenant')->transaction(function () use ($attributes): array {
            $customerId = (int) $attributes['customer_id'];

            $customer = Customer::on('tenant')
                ->lockForUpdate()
                ->findOrFail($customerId);

            $settings = Settings::on('tenant')->first();
            $minimumSpend = $settings?->clp_minimum_spend;
            $pointsPerMinimumSpend = $settings?->clp_points_per_minimum_spend;

            if ($this->hasZeroRewardSettings($settings)) {
                return [
                    'reward' => $this->makeNoOpReward(
                        $customerId,
                        '0.00',
                        CustomerReward::ENTRY_TYPE_CREDIT,
                        $attributes['reference'],
                    ),
                    'balance' => $customer->points,
                    'replayed' => false,
                    'noop' => true,
                ];
            }

            if (! $this->hasConfiguredRewardSettings($settings)) {
                throw new CustomerRewardCalculationException('Customer reward system is not configured.');
            }

            if (
                ! is_numeric($minimumSpend)
                || ! is_numeric($pointsPerMinimumSpend)
                || (float) $minimumSpend <= 0
                || (int) $pointsPerMinimumSpend < 1
            ) {
                throw new CustomerRewardCalculationException('Customer reward settings are missing or invalid.');
            }

            $minimumSpendInCents = $this->toMinorUnits($minimumSpend);
            $pointsPerMinimumSpend = (int) $pointsPerMinimumSpend;

            if ($minimumSpendInCents < 1) {
                throw new CustomerRewardCalculationException('The minimum spend must be at least 0.01.');
            }

            $amountInCents = $this->toMinorUnits($attributes['amount']);
            $pointsInHundredths = $this->pointsForSpend(
                $amountInCents,
                $minimumSpendInCents,
                $pointsPerMinimumSpend,
            );

            $reward = CustomerReward::query()->create([
                'customer_id' => $customerId,
                'points' => $this->formatMinorUnits($pointsInHundredths),
                'entry_type' => CustomerReward::ENTRY_TYPE_CREDIT,
                'reference' => $attributes['reference'],
            ]);

            if ($pointsInHundredths !== 0) {
                $customer->increment('points', $this->formatMinorUnits($pointsInHundredths));
            }

            $customer->refresh();

            return [
                'reward' => $reward,
                'balance' => $customer->points,
                'replayed' => false,
            ];
        });
    }

    /**
     * @param  array{customer_id: int|string, amount: int|float|string}  $attributes
     * @return array{customer_id: int, amount: string, points_awarded: string, current_balance: string, projected_balance: string, noop?: bool}
     */
    public function preview(array $attributes): array
    {
        $customer = Customer::on('tenant')->findOrFail((int) $attributes['customer_id']);
        $settings = Settings::on('tenant')->first();
        $minimumSpend = $settings?->clp_minimum_spend;
        $pointsPerMinimumSpend = $settings?->clp_points_per_minimum_spend;

        if ($this->hasZeroRewardSettings($settings)) {
            $currentBalanceInHundredths = $this->toMinorUnits($customer->points);

            return [
                'customer_id' => (int) $customer->getKey(),
                'amount' => $this->formatMinorUnits($this->toMinorUnits($attributes['amount'])),
                'points_awarded' => '0.00',
                'current_balance' => $this->formatMinorUnits($currentBalanceInHundredths),
                'projected_balance' => $this->formatMinorUnits($currentBalanceInHundredths),
                'noop' => true,
            ];
        }

        if (! $this->hasConfiguredRewardSettings($settings)) {
            throw new CustomerRewardCalculationException('Customer reward system is not configured.');
        }

        if (
            ! is_numeric($minimumSpend)
            || ! is_numeric($pointsPerMinimumSpend)
            || (float) $minimumSpend <= 0
            || (int) $pointsPerMinimumSpend < 1
        ) {
            throw new CustomerRewardCalculationException('Customer reward settings are missing or invalid.');
        }

        $minimumSpendInCents = $this->toMinorUnits($minimumSpend);

        if ($minimumSpendInCents < 1) {
            throw new CustomerRewardCalculationException('The minimum spend must be at least 0.01.');
        }

        $amountInCents = $this->toMinorUnits($attributes['amount']);
        $points = $this->pointsForSpend(
            $amountInCents,
            $minimumSpendInCents,
            (int) $pointsPerMinimumSpend,
        );
        $currentBalanceInHundredths = $this->toMinorUnits($customer->points);
        $projectedBalanceInHundredths = $currentBalanceInHundredths + $points;

        return [
            'customer_id' => (int) $customer->getKey(),
            'amount' => $this->formatMinorUnits($amountInCents),
            'points_awarded' => $this->formatMinorUnits($points),
            'current_balance' => $this->formatMinorUnits($currentBalanceInHundredths),
            'projected_balance' => $this->formatMinorUnits($projectedBalanceInHundredths),
        ];
    }

    /**
     * @param  array{customer_id: int|string, points_to_redeem: int|float|string, order_amount: int|float|string, reference: string}  $attributes
     * @return array{reward: CustomerReward, balance: string, discount_amount: string, replayed: bool, noop?: bool}
     */
    public function redeem(array $attributes): array
    {
        return DB::connection('tenant')->transaction(function () use ($attributes): array {
            $customerId = (int) $attributes['customer_id'];
            $requestedPointsInHundredths = $this->toMinorUnits($attributes['points_to_redeem']);
            $orderAmountInCents = $this->toMinorUnits($attributes['order_amount']);

            $customer = Customer::on('tenant')
                ->lockForUpdate()
                ->findOrFail($customerId);

            $settings = Settings::on('tenant')->first();
            $rupeesPerPoint = $settings?->clp_reward_per_points_value;

            if ($this->hasZeroRewardSettings($settings)) {
                return [
                    'reward' => $this->makeNoOpReward(
                        $customerId,
                        '0.00',
                        CustomerReward::ENTRY_TYPE_DEBIT,
                        $attributes['reference'],
                    ),
                    'balance' => $customer->points,
                    'discount_amount' => '0.00',
                    'replayed' => false,
                    'noop' => true,
                ];
            }

            if (! $this->hasConfiguredRewardSettings($settings)) {
                throw new CustomerRewardRedemptionException('Customer reward system is not configured.');
            }

            if (! is_numeric($rupeesPerPoint) || (float) $rupeesPerPoint <= 0) {
                throw new CustomerRewardRedemptionException('Customer reward redemption settings are missing or invalid.');
            }

            $rupeesPerPointInCents = $this->toMinorUnits($rupeesPerPoint);

            if ($rupeesPerPointInCents < 1) {
                throw new CustomerRewardRedemptionException('Customer reward redemption settings are missing or invalid.');
            }

            $customerBalanceInHundredths = $this->toMinorUnits($customer->points);

            $existingRedemption = CustomerReward::query()
                ->where('customer_id', $customerId)
                ->where('entry_type', CustomerReward::ENTRY_TYPE_DEBIT)
                ->where('reference', $attributes['reference'])
                ->orderByDesc('id')
                ->first();

            if ($existingRedemption) {
                $discountInCents = min(
                    $orderAmountInCents,
                    $this->redemptionDiscountInCents(
                        $this->toMinorUnits($existingRedemption->points),
                        $rupeesPerPointInCents,
                    ),
                );

                return [
                    'reward' => $existingRedemption,
                    'balance' => $customer->points,
                    'discount_amount' => $this->formatMinorUnits($discountInCents),
                    'replayed' => true,
                ];
            }

            if ($requestedPointsInHundredths > $customerBalanceInHundredths) {
                throw new CustomerRewardRedemptionException('Customer does not have enough reward points.');
            }

            $requestedDiscountInCents = $this->redemptionDiscountInCents(
                $requestedPointsInHundredths,
                $rupeesPerPointInCents,
            );
            $discountInCents = min($orderAmountInCents, $requestedDiscountInCents);
            $pointsToRedeemInHundredths = $requestedPointsInHundredths;

            if ($discountInCents < $requestedDiscountInCents) {
                $pointsToRedeemInHundredths = $this->pointsForDiscountInHundredths(
                    $discountInCents,
                    $rupeesPerPointInCents,
                );
                $discountInCents = min(
                    $orderAmountInCents,
                    $this->redemptionDiscountInCents(
                        $pointsToRedeemInHundredths,
                        $rupeesPerPointInCents,
                    ),
                );
            }

            $reward = CustomerReward::query()->create([
                'customer_id' => $customerId,
                'points' => $this->formatMinorUnits($pointsToRedeemInHundredths),
                'entry_type' => CustomerReward::ENTRY_TYPE_DEBIT,
                'reference' => $attributes['reference'],
            ]);

            $customer->decrement('points', $this->formatMinorUnits($pointsToRedeemInHundredths));
            $customer->refresh();

            return [
                'reward' => $reward,
                'balance' => $customer->points,
                'discount_amount' => $this->formatMinorUnits($discountInCents),
                'replayed' => false,
            ];
        });
    }

    private function pointsForDiscountInHundredths(int $discountInCents, int $rupeesPerPointInCents): int
    {
        if ($discountInCents > intdiv(PHP_INT_MAX, 100)) {
            throw new CustomerRewardRedemptionException('The redemption points exceed the supported limit.');
        }

        $pointsProduct = $discountInCents * 100;
        $pointsInHundredths = intdiv($pointsProduct, $rupeesPerPointInCents);

        $remainder = $pointsProduct % $rupeesPerPointInCents;
        $roundingThreshold = intdiv($rupeesPerPointInCents, 2) + ($rupeesPerPointInCents % 2);

        if ($remainder >= $roundingThreshold) {
            $pointsInHundredths++;
        }

        return $pointsInHundredths;
    }

    private function redemptionDiscountInCents(int $pointsInHundredths, int $rupeesPerPointInCents): int
    {
        if ($pointsInHundredths > intdiv(PHP_INT_MAX, $rupeesPerPointInCents)) {
            throw new CustomerRewardRedemptionException('The redemption discount exceeds the supported limit.');
        }

        $discountProduct = $pointsInHundredths * $rupeesPerPointInCents;
        $discountInCents = intdiv($discountProduct, 100);

        if ($discountProduct % 100 >= 50) {
            $discountInCents++;
        }

        return $discountInCents;
    }

    private function pointsForSpend(int $amountInCents, int $minimumSpendInCents, int $pointsPerMinimumSpend): int
    {
        if ($amountInCents < $minimumSpendInCents) {
            return 0;
        }

        $minimumSpendBlocks = intdiv($amountInCents, $minimumSpendInCents);
        $remainingSpendInCents = $amountInCents % $minimumSpendInCents;
        $scaledPointsPerMinimumSpend = $pointsPerMinimumSpend * 100;
        $maximumPointsInHundredths = 214_748_364_799;

        if ($minimumSpendBlocks > intdiv($maximumPointsInHundredths, $scaledPointsPerMinimumSpend)) {
            throw new CustomerRewardCalculationException('The calculated points exceed the supported limit.');
        }

        if ($remainingSpendInCents > intdiv(PHP_INT_MAX, $scaledPointsPerMinimumSpend)) {
            throw new CustomerRewardCalculationException('The calculated points exceed the supported limit.');
        }

        $pointsInHundredths = $minimumSpendBlocks * $scaledPointsPerMinimumSpend;
        $remainingPointsInHundredths = intdiv(
            $remainingSpendInCents * $scaledPointsPerMinimumSpend,
            $minimumSpendInCents,
        );

        if ($remainingPointsInHundredths > $maximumPointsInHundredths - $pointsInHundredths) {
            throw new CustomerRewardCalculationException('The calculated points exceed the supported limit.');
        }

        return $pointsInHundredths + $remainingPointsInHundredths;
    }

    private function formatMinorUnits(int $amountInCents): string
    {
        $sign = $amountInCents < 0 ? '-' : '';
        $absoluteAmount = abs($amountInCents);

        return $sign.intdiv($absoluteAmount, 100).'.'.str_pad((string) ($absoluteAmount % 100), 2, '0', STR_PAD_LEFT);
    }

    private function toMinorUnits(int|float|string $value): int
    {
        return (int) round((float) $value * 100);
    }

    private function hasConfiguredRewardSettings(?Settings $settings): bool
    {
        return $settings !== null
            && is_numeric($settings->clp_minimum_spend)
            && (float) $settings->clp_minimum_spend > 0
            && is_numeric($settings->clp_points_per_minimum_spend)
            && (int) $settings->clp_points_per_minimum_spend > 0
            && is_numeric($settings->clp_reward_per_points_value)
            && (float) $settings->clp_reward_per_points_value > 0;
    }

    private function hasZeroRewardSettings(?Settings $settings): bool
    {
        return $settings !== null
            && is_numeric($settings->clp_minimum_spend)
            && (float) $settings->clp_minimum_spend === 0.0
            && is_numeric($settings->clp_points_per_minimum_spend)
            && (int) $settings->clp_points_per_minimum_spend === 0
            && is_numeric($settings->clp_reward_per_points_value)
            && (float) $settings->clp_reward_per_points_value === 0.0;
    }

    private function makeNoOpReward(
        int $customerId,
        string $points,
        string $entryType,
        string $reference,
    ): CustomerReward {
        $reward = new CustomerReward;

        return $reward->forceFill([
            'customer_id' => $customerId,
            'points' => $points,
            'entry_type' => $entryType,
            'reference' => $reference,
        ]);
    }
}
